<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BillingException;
use App\Http\Controllers\Controller;
use App\Models\CatalogItem;
use App\Models\MetalRate;
use App\Models\Purchase;
use App\Models\Vendor;
use App\Services\PurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $purchases = Purchase::query()->with('vendor:id,name')->withSum('payments', 'amount')->latest('purchase_date')->paginate(20);

        return view('admin.purchases.index', compact('purchases'));
    }

    public function create(Request $request): View
    {
        return view('admin.purchases.create', [
            'vendors' => Vendor::query()->where('is_active', true)->orderBy('name')->get(),
            'selectedVendor' => $request->integer('vendor'),
            'catalogItems' => CatalogItem::query()->where('is_active', true)->orderBy('name_en')->get(),
            'latestRates' => MetalRate::query()->orderByDesc('effective_date')->get()->unique(fn ($rate) => $rate->metal_type.'|'.$rate->purity)->values(),
        ]);
    }

    public function store(Request $request, PurchaseService $service): RedirectResponse
    {
        $data = $request->validate([
            'vendor_id' => ['required', 'exists:vendors,id'], 'vendor_invoice_number' => ['nullable', 'string', 'max:100'], 'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'charges_total' => ['nullable', 'numeric', 'min:0'], 'tax_total' => ['nullable', 'numeric', 'min:0'], 'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'], 'items.*.catalog_item_id' => ['nullable', 'exists:catalog_items,id'], 'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.metal_type' => ['required', Rule::in(['gold', 'silver', 'platinum', 'other'])], 'items.*.purity' => ['required', 'string', 'max:50'],
            'items.*.quantity' => ['required', 'integer', 'min:1'], 'items.*.gross_weight_grams' => ['nullable', 'numeric', 'min:0'], 'items.*.net_weight_grams' => ['nullable', 'numeric', 'min:0'],
            'items.*.rate_per_gram' => ['nullable', 'numeric', 'min:0'], 'items.*.unit_price' => ['nullable', 'numeric', 'min:0'], 'items.*.making_charge' => ['nullable', 'numeric', 'min:0'], 'items.*.other_charge' => ['nullable', 'numeric', 'min:0'],
        ]);
        $data['items'] = collect($data['items'])->map(function (array $item): array {
            if ($item['metal_type'] === 'silver') {
                $item['purity'] = 'Silver';
            }

            return $item;
        })->all();
        try {
            $purchase = $service->create($data, $request->user());
        } catch (BillingException $e) {
            throw ValidationException::withMessages(['purchase' => $e->getMessage()]);
        }

        return redirect()->route('admin.purchases.show', $purchase)->with('success', 'Purchase and stock recorded successfully.');
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load(['vendor', 'items.lot', 'payments', 'creator:id,name']);

        return view('admin.purchases.show', compact('purchase'));
    }
}
