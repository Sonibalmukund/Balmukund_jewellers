<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $vendors = Vendor::query()->withLedgerTotals()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('mobile', 'like', "%{$search}%")->orWhere('gst_number', 'like', "%{$search}%")))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.vendors.index', compact('vendors', 'search'));
    }

    public function create(): View
    {
        return view('admin.vendors.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $vendor = Vendor::query()->create([...$data, 'is_active' => true]);

        return redirect()->route('admin.vendors.show', $vendor)->with('success', 'Vendor created successfully.');
    }

    public function search(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q'));
        $vendors = $term === '' ? collect() : Vendor::query()->where('is_active', true)
            ->where(fn ($query) => $query->where('name', 'like', "%{$term}%")->orWhere('mobile', 'like', "%{$term}%")->orWhere('gst_number', 'like', "%{$term}%"))
            ->orderBy('name')->limit(10)->get();

        return response()->json(['data' => $vendors->map(fn (Vendor $vendor) => [
            'id' => $vendor->id, 'name' => $vendor->name, 'mobile' => $vendor->mobile, 'gst_number' => $vendor->gst_number,
        ])->values()]);
    }

    public function storeInline(Request $request): JsonResponse
    {
        $vendor = Vendor::query()->create([...$request->validate($this->rules()), 'is_active' => true]);

        return response()->json(['message' => 'Vendor created and selected.', 'vendor' => [
            'id' => $vendor->id, 'name' => $vendor->name, 'mobile' => $vendor->mobile, 'gst_number' => $vendor->gst_number,
        ]], 201);
    }

    public function show(Vendor $vendor): View
    {
        $vendor = Vendor::query()->withLedgerTotals()->findOrFail($vendor->id);
        $purchases = $vendor->purchases()->withSum('payments', 'amount')->latest('purchase_date')->paginate(15);
        $payments = $vendor->payments()->with('purchase:id,purchase_number')->latest('paid_at')->limit(12)->get();

        return view('admin.vendors.show', compact('vendor', 'purchases', 'payments'));
    }

    private function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255'], 'mobile' => ['nullable', 'string', 'max:25'], 'email' => ['nullable', 'email', 'max:255'], 'gst_number' => ['nullable', 'string', 'max:30'], 'address' => ['nullable', 'string', 'max:1000']];
    }
}
