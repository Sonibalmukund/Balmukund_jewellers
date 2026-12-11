<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $stored = Setting::query()->pluck('value', 'key');

        return view('admin.settings.index', ['settings' => [
            'shop_name_en' => $stored->get('shop.name_en', config('store.name_en', 'Balmukund Jewellers')),
            'shop_name_gu' => $stored->get('shop.name_gu', config('store.name_gu', 'બાલમુકુંદ જ્વેલર્સ')),
            'owner_name' => $stored->get('shop.owner_name', config('store.owner_name')),
            'owner_mobile' => $stored->get('shop.owner_mobile', config('store.owner_mobile')),
            'address' => $stored->get('shop.address', config('store.address', '')),
            'invoice_prefix' => $stored->get('billing.invoice_prefix', config('billing.invoice_prefix')),
            'receipt_prefix' => $stored->get('billing.receipt_prefix', config('billing.receipt_prefix')),
            'tax_enabled' => (bool) $stored->get('billing.tax_enabled', config('billing.tax_enabled')),
            'allow_advances' => (bool) $stored->get('billing.allow_advances', config('billing.allow_unapplied_advances')),
            'footer_note' => $stored->get('print.footer_note', config('store.footer_note', 'Computer-generated document · Balmukund Jewellers')),
        ]]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'shop_name_en' => ['required', 'string', 'max:120'],
            'shop_name_gu' => ['nullable', 'string', 'max:120'],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_mobile' => ['required', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:500'],
            'invoice_prefix' => ['required', 'alpha_dash', 'max:12'],
            'receipt_prefix' => ['required', 'alpha_dash', 'max:12'],
            'tax_enabled' => ['sometimes', 'boolean'],
            'allow_advances' => ['sometimes', 'boolean'],
            'footer_note' => ['nullable', 'string', 'max:255'],
        ]);

        $values = [
            'shop.name_en' => trim($validated['shop_name_en']),
            'shop.name_gu' => trim((string) ($validated['shop_name_gu'] ?? '')),
            'shop.owner_name' => trim($validated['owner_name']),
            'shop.owner_mobile' => trim($validated['owner_mobile']),
            'shop.address' => trim((string) ($validated['address'] ?? '')),
            'billing.invoice_prefix' => Str::upper($validated['invoice_prefix']),
            'billing.receipt_prefix' => Str::upper($validated['receipt_prefix']),
            'billing.tax_enabled' => $request->boolean('tax_enabled'),
            'billing.allow_advances' => $request->boolean('allow_advances'),
            'print.footer_note' => trim((string) ($validated['footer_note'] ?? '')),
        ];

        foreach ($values as $key => $value) {
            $setting = Setting::query()->firstOrNew(['key' => $key]);
            $before = $setting->exists ? $setting->toArray() : null;
            $setting->value = $value;
            $setting->metadata = ['updated_by' => $request->user()->id];
            $setting->save();
            $audit->record('setting.updated', $setting, $request->user(), $before, $setting->fresh()->toArray());
        }

        return back()->with('success', 'Business settings updated successfully.');
    }
}
