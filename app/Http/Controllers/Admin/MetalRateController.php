<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MetalRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MetalRateController extends Controller
{
    public function index(): View
    {
        $rates = MetalRate::query()->latest('effective_date')->latest('id')->paginate(25);

        return view('admin.metal-rates.index', compact('rates'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['effective_date' => ['required', 'date', 'before_or_equal:today'], 'metal_type' => ['required', Rule::in(['gold', 'silver', 'platinum'])], 'purity' => ['required', 'string', 'max:50'], 'sale_rate_per_gram' => ['required', 'numeric', 'gt:0'], 'purchase_rate_per_gram' => ['nullable', 'numeric', 'gt:0']]);
        if ($data['metal_type'] === 'silver') {
            $data['purity'] = 'Silver';
        }
        MetalRate::query()->updateOrCreate(['effective_date' => $data['effective_date'], 'metal_type' => $data['metal_type'], 'purity' => $data['purity']], [...$data, 'created_by' => $request->user()->id]);

        return back()->with('success', 'Daily metal rate saved.');
    }
}
