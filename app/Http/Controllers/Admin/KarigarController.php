<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Karigar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KarigarController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $karigars = Karigar::query()->withCount('jobs')->withSum('jobs as cash_issued_total', 'cash_issued')->withSum('jobs as metal_issued_total', 'metal_weight_grams')
            ->when($search !== '', fn ($query) => $query->where(fn ($nested) => $nested->where('name', 'like', "%{$search}%")->orWhere('mobile', 'like', "%{$search}%")->orWhere('speciality', 'like', "%{$search}%")))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.karigars.index', compact('karigars', 'search'));
    }

    public function create(): View
    {
        return view('admin.karigars.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $karigar = Karigar::query()->create([...$request->validate($this->rules()), 'is_active' => true]);

        return redirect()->route('admin.karigars.show', $karigar)->with('success', 'Karigar created successfully.');
    }

    public function show(Karigar $karigar): View
    {
        $jobs = $karigar->jobs()->with(['customerOrder.customer', 'repairJob.customer'])->latest('issued_date')->paginate(20);

        return view('admin.karigars.show', compact('karigar', 'jobs'));
    }

    public function search(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q'));
        $karigars = $term === '' ? collect() : Karigar::query()->where('is_active', true)
            ->where(fn ($query) => $query->where('name', 'like', "%{$term}%")->orWhere('mobile', 'like', "%{$term}%")->orWhere('speciality', 'like', "%{$term}%"))
            ->orderBy('name')->limit(10)->get();

        return response()->json(['data' => $karigars->map(fn (Karigar $karigar) => [
            'id' => $karigar->id, 'name' => $karigar->name, 'mobile' => $karigar->mobile, 'speciality' => $karigar->speciality,
        ])->values()]);
    }

    public function storeInline(Request $request): JsonResponse
    {
        $karigar = Karigar::query()->create([...$request->validate($this->rules()), 'is_active' => true]);

        return response()->json(['message' => 'Karigar created and selected.', 'karigar' => [
            'id' => $karigar->id, 'name' => $karigar->name, 'mobile' => $karigar->mobile, 'speciality' => $karigar->speciality,
        ]], 201);
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'], 'mobile' => ['nullable', 'string', 'max:25'], 'speciality' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'], 'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
