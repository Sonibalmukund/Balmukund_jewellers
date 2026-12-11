<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\Vendor;
use App\Models\VendorBill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VendorBillController extends Controller
{
    public function index(Request $request): View
    {
        $vendorId = $request->integer('vendor');
        $status = trim((string) $request->query('status'));
        $vendors = Vendor::query()->withCount('bills')->withCount(['bills as pending_bills_count' => fn ($query) => $query->where('review_status', 'pending')])->withCount(['bills as issue_bills_count' => fn ($query) => $query->where('review_status', 'issue')])->orderBy('name')->get();
        $selectedVendor = $vendorId ? $vendors->firstWhere('id', $vendorId) : null;
        $bills = $selectedVendor
            ? VendorBill::query()->with('vendor:id,name')->where('vendor_id', $selectedVendor->id)->when($status !== '', fn ($query) => $query->where('review_status', $status))->latest('bill_date')->paginate(20)->withQueryString()
            : null;

        return view('admin.vendor-bills.index', compact('vendors', 'selectedVendor', 'bills', 'status'));
    }

    public function create(Request $request): View
    {
        $vendors = Vendor::query()->where('is_active', true)->orderBy('name')->get();
        $selectedVendorId = (int) $request->old('vendor_id', $request->integer('vendor'));
        $selectedVendor = Vendor::query()->find($selectedVendorId);
        $purchases = $selectedVendor
            ? Purchase::query()->where('vendor_id', $selectedVendor->id)->latest('purchase_date')->limit(100)->get()
            : collect();

        return view('admin.vendor-bills.create', compact('vendors', 'selectedVendor', 'purchases'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'vendor_id' => ['required', 'exists:vendors,id'], 'purchase_id' => ['nullable', Rule::exists('purchases', 'id')->where(fn ($query) => $query->where('vendor_id', $request->integer('vendor_id')))],
            'bill_number' => ['required', 'string', 'max:100', Rule::unique('vendor_bills')->where(fn ($query) => $query->where('vendor_id', $request->integer('vendor_id')))],
            'bill_date' => ['required', 'date', 'before_or_equal:today'], 'bill_amount' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:2000'], 'bill_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);
        $file = $request->file('bill_file');
        $data['file_disk'] = 'local';
        $data['file_path'] = $file->store('vendor-bills/'.$data['vendor_id'], 'local');
        $data['original_name'] = $file->getClientOriginalName();
        $data['mime_type'] = $file->getMimeType() ?: 'application/octet-stream';
        unset($data['bill_file']);
        $bill = VendorBill::query()->create([...$data, 'created_by' => $request->user()->id]);

        return redirect()->route('admin.vendor-bills.show', $bill)->with('success', 'Vendor bill uploaded for review.');
    }

    public function show(VendorBill $vendorBill): View
    {
        $vendorBill->load(['vendor', 'purchase']);

        return view('admin.vendor-bills.show', compact('vendorBill'));
    }

    public function review(Request $request, VendorBill $vendorBill): RedirectResponse
    {
        $data = $request->validate(['review_status' => ['required', Rule::in(['pending', 'verified', 'issue'])], 'issue_notes' => ['nullable', 'string', 'max:2000']]);
        if ($data['review_status'] === 'issue' && blank($data['issue_notes'] ?? null)) {
            return back()->withErrors(['issue_notes' => 'Write what is incorrect in this vendor bill.']);
        }
        $data['verified_by'] = $data['review_status'] === 'pending' ? null : $request->user()->id;
        $data['verified_at'] = $data['review_status'] === 'pending' ? null : now();
        $vendorBill->update($data);

        return back()->with('success', 'Vendor bill review updated.');
    }

    public function preview(VendorBill $vendorBill): StreamedResponse
    {
        abort_unless(Storage::disk($vendorBill->file_disk)->exists($vendorBill->file_path), 404);

        return Storage::disk($vendorBill->file_disk)->response($vendorBill->file_path, $vendorBill->original_name, ['Content-Type' => $vendorBill->mime_type, 'X-Content-Type-Options' => 'nosniff']);
    }
}
