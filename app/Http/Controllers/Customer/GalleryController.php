<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\GalleryFolder;
use App\Models\GalleryImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'folder' => ['nullable', 'integer', 'exists:gallery_folders,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $currentFolder = isset($validated['folder']) ? GalleryFolder::query()->findOrFail($validated['folder']) : null;
        $search = trim((string) ($validated['search'] ?? ''));
        $folders = GalleryFolder::query()
            ->where('parent_id', $currentFolder?->id)
            ->withCount(['children', 'images'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $images = GalleryImage::query()
            ->where('folder_id', $currentFolder?->id ?? 0)
            ->when($search !== '', fn ($query) => $query->where(function ($nested) use ($search): void {
                $nested->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%");
            }))
            ->orderBy('sort_order')
            ->latest('id')
            ->paginate(18)
            ->withQueryString();
        $folderTrail = $this->folderTrail($currentFolder);

        return view('customer.gallery.index', compact('currentFolder', 'folders', 'images', 'folderTrail', 'search'));
    }

    public function preview(GalleryImage $image): StreamedResponse
    {
        abort_unless(Storage::disk($image->storage_disk)->exists($image->image_path), 404);

        return Storage::disk($image->storage_disk)->response($image->image_path, basename($image->image_path), [
            'Content-Type' => $image->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function folderTrail(?GalleryFolder $folder): array
    {
        $trail = [];
        while ($folder) {
            array_unshift($trail, $folder);
            $folder = $folder->parent()->first();
        }

        return $trail;
    }
}
