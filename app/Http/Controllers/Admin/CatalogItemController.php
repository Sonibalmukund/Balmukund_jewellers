<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CatalogItemRequest;
use App\Models\CatalogItem;
use App\Services\CatalogItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogItemController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'metal_type' => ['nullable', Rule::in(['gold', 'silver', 'platinum', 'other'])],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $metalType = (string) ($filters['metal_type'] ?? '');
        $status = (string) ($filters['status'] ?? '');
        $items = CatalogItem::query()
            ->withCount('invoiceItems')
            ->when($search !== '', fn ($query) => $query->where(function ($nested) use ($search): void {
                $nested->where('sku', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%")
                    ->orWhere('name_gu', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            }))
            ->when($metalType !== '', fn ($query) => $query->where('metal_type', $metalType))
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('metal_type')->orderBy('sort_order')->orderBy('name_en')->paginate(20)->withQueryString();

        return view('admin.catalog-items.index', compact('items', 'search', 'metalType', 'status'));
    }

    public function create(): View
    {
        return view('admin.catalog-items.create');
    }

    public function store(CatalogItemRequest $request, CatalogItemService $items): RedirectResponse
    {
        $item = $items->create($request->validated(), $request->file('image'), $request->user());

        return redirect()->route('admin.items.edit', $item)->with('success', 'Item created successfully.');
    }

    public function edit(CatalogItem $item): View
    {
        return view('admin.catalog-items.edit', compact('item'));
    }

    public function update(CatalogItemRequest $request, CatalogItem $item, CatalogItemService $items): RedirectResponse
    {
        $item = $items->update($item, $request->validated(), $request->file('image'), $request->user());

        return redirect()->route('admin.items.edit', $item)->with('success', 'Item updated successfully.');
    }

    public function destroy(Request $request, CatalogItem $item, CatalogItemService $items): RedirectResponse
    {
        $items->delete($item, $request->user());

        return redirect()->route('admin.items.index')->with('success', 'Item removed from the active catalogue.');
    }

    public function preview(CatalogItem $item): StreamedResponse
    {
        abort_unless($item->image_path && Storage::disk($item->image_disk)->exists($item->image_path), 404);

        return Storage::disk($item->image_disk)->response($item->image_path, basename($item->image_path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
