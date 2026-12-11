<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class ApplyBusinessSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Schema::hasTable('settings')) {
            $settings = Setting::query()->whereIn('key', array_keys($this->configMap()))->pluck('value', 'key');

            foreach ($this->configMap() as $key => $configKey) {
                if ($settings->has($key)) {
                    config()->set($configKey, $settings->get($key));
                }
            }
        }

        return $next($request);
    }

    /** @return array<string, string> */
    private function configMap(): array
    {
        return [
            'shop.name_en' => 'store.name_en',
            'shop.name_gu' => 'store.name_gu',
            'shop.owner_name' => 'store.owner_name',
            'shop.owner_mobile' => 'store.owner_mobile',
            'shop.address' => 'store.address',
            'billing.invoice_prefix' => 'billing.invoice_prefix',
            'billing.receipt_prefix' => 'billing.receipt_prefix',
            'billing.tax_enabled' => 'billing.tax_enabled',
            'billing.allow_advances' => 'billing.allow_unapplied_advances',
            'print.footer_note' => 'store.footer_note',
        ];
    }
}
