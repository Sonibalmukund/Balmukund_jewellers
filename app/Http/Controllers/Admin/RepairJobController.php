<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\RepairJob;
use App\Services\DocumentNumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RepairJobController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $status = trim((string) $request->query('status'));
        $repairs = RepairJob::query()->with('customer:id,name_en,name_gu,mobile')
            ->when($search !== '', fn ($query) => $query->where(fn ($nested) => $nested->where('repair_number', 'like', "%{$search}%")->orWhere('item_name', 'like', "%{$search}%")->orWhereHas('customer', fn ($customer) => $customer->search($search))))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest('received_date')->latest('id')->paginate(20)->withQueryString();

        return view('admin.repairs.index', compact('repairs', 'search', 'status'));
    }

    public function create(Request $request): View
    {
        $selectedId = (int) $request->old('customer_id', $request->integer('customer'));

        return view('admin.repairs.create', ['selectedCustomer' => Customer::query()->find($selectedId)]);
    }

    public function store(Request $request, DocumentNumberGenerator $numbers): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'], 'item_name' => ['required', 'string', 'max:255'],
            'metal_type' => ['nullable', Rule::in(['gold', 'silver', 'platinum', 'other'])], 'received_weight_grams' => ['nullable', 'numeric', 'min:0'], 'quantity' => ['required', 'integer', 'min:1'],
            'received_date' => ['required', 'date', 'before_or_equal:today'], 'promised_date' => ['nullable', 'date', 'after_or_equal:received_date'],
            'estimated_amount' => ['nullable', 'numeric', 'min:0'], 'advance_amount' => ['nullable', 'numeric', 'min:0'],
            'problem_description' => ['required', 'string', 'max:3000'], 'instructions' => ['nullable', 'string', 'max:3000'],
            'before_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'], 'after_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);
        if ((float) ($data['estimated_amount'] ?? 0) > 0 && (float) ($data['advance_amount'] ?? 0) > (float) $data['estimated_amount']) {
            return back()->withInput()->withErrors(['advance_amount' => 'Advance cannot exceed the repair estimate.']);
        }
        foreach (['before_photo', 'after_photo'] as $field) {
            if ($request->hasFile($field)) {
                $prefix = str_replace('_photo', '', $field);
                $data[$prefix.'_photo_disk'] = 'local';
                $data[$prefix.'_photo_path'] = $request->file($field)->store('repair-jobs/'.$prefix, 'local');
            }
            unset($data[$field]);
        }
        $repair = RepairJob::query()->create([...$data, 'repair_number' => $numbers->next('repair_job', 'REP'), 'created_by' => $request->user()->id]);

        return redirect()->route('admin.repairs.show', $repair)->with('success', 'Repair job received successfully.');
    }

    public function show(RepairJob $repair): View
    {
        $repair->load(['customer', 'jobs.karigar']);

        return view('admin.repairs.show', compact('repair'));
    }

    public function update(Request $request, RepairJob $repair): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['received', 'assigned', 'repairing', 'ready', 'delivered', 'cancelled'])],
            'after_photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);
        if ($request->hasFile('after_photo')) {
            if ($repair->after_photo_path) {
                Storage::disk($repair->after_photo_disk)->delete($repair->after_photo_path);
            }
            $data['after_photo_disk'] = 'local';
            $data['after_photo_path'] = $request->file('after_photo')->store('repair-jobs/after', 'local');
        }
        unset($data['after_photo']);
        $repair->update($data);

        return back()->with('success', 'Repair status updated.');
    }

    public function photo(RepairJob $repair, string $type): StreamedResponse
    {
        abort_unless(in_array($type, ['before', 'after'], true), 404);
        $disk = $repair->{$type.'_photo_disk'};
        $path = $repair->{$type.'_photo_path'};
        abort_unless($path && Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->response($path, basename($path), ['X-Content-Type-Options' => 'nosniff']);
    }
}
