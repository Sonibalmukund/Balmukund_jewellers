<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerOrder;
use App\Models\Karigar;
use App\Models\KarigarJob;
use App\Models\RepairJob;
use App\Services\DocumentNumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KarigarJobController extends Controller
{
    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status'));
        $jobs = KarigarJob::query()->with('karigar:id,name,mobile')->when($status !== '', fn ($query) => $query->where('status', $status))->latest('issued_date')->paginate(20)->withQueryString();

        return view('admin.karigar-jobs.index', compact('jobs', 'status'));
    }

    public function create(Request $request): View
    {
        $selectedKarigar = (int) $request->old('karigar_id', $request->integer('karigar'));
        $selectedOrder = (int) $request->old('customer_order_id', $request->integer('order'));
        $selectedRepair = (int) $request->old('repair_job_id', $request->integer('repair'));
        $orders = CustomerOrder::query()->whereNotIn('status', ['delivered', 'cancelled'])->with('customer')->latest()->get();
        $selectedOrderRecord = $orders->firstWhere('id', $selectedOrder);

        return view('admin.karigar-jobs.create', [
            'selectedKarigarRecord' => Karigar::query()->find($selectedKarigar),
            'orders' => $orders,
            'selectedOrderRecord' => $selectedOrderRecord,
            'selectedSourceCustomer' => $selectedOrderRecord?->customer,
            'orderSourceData' => $orders->map(fn (CustomerOrder $order) => [
                'id' => $order->id, 'customer_id' => $order->customer_id, 'order_number' => $order->order_number,
                'item_name' => $order->item_name, 'description' => $order->description, 'instructions' => $order->instructions,
                'metal_type' => $order->metal_type, 'purity' => $order->purity, 'promised_date' => $order->promised_date?->format('Y-m-d'),
            ])->values()->all(),
            'repairs' => RepairJob::query()->whereNotIn('status', ['delivered', 'cancelled'])->with('customer')->latest()->get(),
            'selectedOrder' => $selectedOrder, 'selectedRepair' => $selectedRepair, 'selectedKarigar' => $selectedKarigar,
        ]);
    }

    public function store(Request $request, DocumentNumberGenerator $numbers): RedirectResponse
    {
        $data = $request->validate([
            'karigar_id' => ['required', 'exists:karigars,id'],
            'customer_order_id' => ['nullable', Rule::exists('customer_orders', 'id')->where(fn ($query) => $query->whereNotIn('status', ['delivered', 'cancelled']))],
            'repair_job_id' => ['nullable', Rule::exists('repair_jobs', 'id')->where(fn ($query) => $query->whereNotIn('status', ['delivered', 'cancelled']))],
            'item_name' => ['required', 'string', 'max:255'], 'work_description' => ['required', 'string', 'max:3000'],
            'issued_date' => ['required', 'date', 'before_or_equal:today'], 'expected_return_date' => ['nullable', 'date', 'after_or_equal:issued_date'],
            'issue_mode' => ['required', Rule::in(['none', 'metal', 'cash', 'both'])], 'metal_type' => ['nullable', Rule::in(['gold', 'silver', 'platinum', 'other'])],
            'purity' => ['nullable', 'string', 'max:50'], 'metal_weight_grams' => ['nullable', 'numeric', 'min:0'], 'cash_issued' => ['nullable', 'numeric', 'min:0'],
            'karigar_charge' => ['nullable', 'numeric', 'min:0'], 'notes' => ['nullable', 'string', 'max:2000'], 'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);
        if (! empty($data['customer_order_id']) && ! empty($data['repair_job_id'])) {
            throw ValidationException::withMessages(['customer_order_id' => 'Link either a customer order or a repair, not both.']);
        }
        if (in_array($data['issue_mode'], ['metal', 'both'], true) && (empty($data['metal_type']) || (float) ($data['metal_weight_grams'] ?? 0) <= 0)) {
            throw ValidationException::withMessages(['metal_weight_grams' => 'Enter the metal and weight issued to the karigar.']);
        }
        if (in_array($data['issue_mode'], ['cash', 'both'], true) && (float) ($data['cash_issued'] ?? 0) <= 0) {
            throw ValidationException::withMessages(['cash_issued' => 'Enter the rupees issued to the karigar.']);
        }
        if (($data['metal_type'] ?? null) === 'silver') {
            $data['purity'] = null;
        }
        if (! in_array($data['issue_mode'], ['metal', 'both'], true)) {
            $data['metal_type'] = null;
            $data['purity'] = null;
            $data['metal_weight_grams'] = 0;
        }
        if (! in_array($data['issue_mode'], ['cash', 'both'], true)) {
            $data['cash_issued'] = 0;
        }
        if ($request->hasFile('photo')) {
            $data['photo_disk'] = 'local';
            $data['photo_path'] = $request->file('photo')->store('karigar-jobs', 'local');
        }
        unset($data['photo']);
        $job = KarigarJob::query()->create([...$data, 'job_number' => $numbers->next('karigar_job', 'JOB'), 'created_by' => $request->user()->id]);
        $job->customerOrder?->update(['status' => 'assigned']);
        $job->repairJob?->update(['status' => 'assigned']);

        return redirect()->route('admin.karigar-jobs.show', $job)->with('success', 'Job issued to karigar successfully.');
    }

    public function show(KarigarJob $karigarJob): View
    {
        $karigarJob->load(['karigar', 'customerOrder.customer', 'repairJob.customer']);

        return view('admin.karigar-jobs.show', compact('karigarJob'));
    }

    public function update(Request $request, KarigarJob $karigarJob): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['issued', 'in_progress', 'received', 'settled', 'cancelled'])],
            'metal_returned_grams' => ['nullable', 'numeric', 'min:0'], 'cash_settled' => ['nullable', 'numeric', 'min:0'],
            'karigar_charge' => ['nullable', 'numeric', 'min:0'], 'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        if ((float) ($data['metal_returned_grams'] ?? 0) > (float) $karigarJob->metal_weight_grams) {
            throw ValidationException::withMessages(['metal_returned_grams' => 'Returned metal cannot exceed the weight issued.']);
        }
        if ((float) ($data['cash_settled'] ?? 0) > (float) $karigarJob->cash_issued) {
            throw ValidationException::withMessages(['cash_settled' => 'Settled cash cannot exceed the rupees issued.']);
        }
        $karigarJob->update($data);
        if (in_array($data['status'], ['received', 'settled'], true)) {
            $karigarJob->customerOrder?->update(['status' => 'ready']);
            $karigarJob->repairJob?->update(['status' => 'ready']);
        }

        return back()->with('success', 'Karigar job ledger updated.');
    }

    public function photo(KarigarJob $karigarJob): StreamedResponse
    {
        abort_unless($karigarJob->photo_path && Storage::disk($karigarJob->photo_disk)->exists($karigarJob->photo_path), 404);

        return Storage::disk($karigarJob->photo_disk)->response($karigarJob->photo_path, basename($karigarJob->photo_path), ['X-Content-Type-Options' => 'nosniff']);
    }
}
