<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BillingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GalleryFolderRequest;
use App\Http\Requests\Admin\GalleryImageRequest;
use App\Http\Requests\Admin\GalleryImageUploadRequest;
use App\Models\GalleryFolder;
use App\Models\GalleryImage;
use App\Services\GalleryFolderService;
use App\Services\GalleryImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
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
        $currentFolder = isset($validated['folder'])
            ? GalleryFolder::query()->findOrFail($validated['folder'])
            : null;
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
                $nested->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('alt_text', 'like', "%{$search}%");
            }))
            ->orderBy('sort_order')
            ->latest('id')
            ->paginate(18)
            ->withQueryString();
        $allFolders = GalleryFolder::query()->orderBy('name')->get();
        $folderTrail = $this->folderTrail($currentFolder);

        return view('admin.gallery.index', compact(
            'currentFolder', 'folders', 'images', 'allFolders', 'folderTrail', 'search'
        ));
    }

    public function storeFolder(GalleryFolderRequest $request, GalleryFolderService $folders): RedirectResponse
    {
        $folder = $folders->create($request->validated(), $request->user());

        return redirect()->route('admin.gallery.index', ['folder' => $folder->id])
            ->with('success', 'Gallery folder created successfully.');
    }

    public function updateFolder(
        GalleryFolderRequest $request,
        GalleryFolder $folder,
        GalleryFolderService $folders,
    ): RedirectResponse {
        try {
            $folder = $folders->update($folder, $request->validated(), $request->user());
        } catch (BillingException $exception) {
            throw ValidationException::withMessages(['parent_id' => $exception->getMessage()]);
        }

        return redirect()->route('admin.gallery.index', ['folder' => $folder->id])
            ->with('success', 'Gallery folder updated successfully.');
    }

    public function destroyFolder(
        Request $request,
        GalleryFolder $folder,
        GalleryFolderService $folders,
    ): RedirectResponse {
        $parentId = $folder->parent_id;
        try {
            $folders->delete($folder, $request->user());
        } catch (BillingException $exception) {
            return back()->withErrors(['folder' => $exception->getMessage()]);
        }

        return redirect()->route('admin.gallery.index', array_filter(['folder' => $parentId]))
            ->with('success', 'Empty gallery folder deleted.');
    }

    public function storeImages(
        GalleryImageUploadRequest $request,
        GalleryImageService $images,
    ): RedirectResponse {
        $folder = GalleryFolder::query()->findOrFail($request->integer('folder_id'));
        foreach ($request->file('images', []) as $file) {
            $images->store($folder, $file, actor: $request->user());
        }

        return redirect()->route('admin.gallery.index', ['folder' => $folder->id])
            ->with('success', count($request->file('images', [])).' gallery image(s) uploaded.');
    }

    public function updateImage(
        GalleryImageRequest $request,
        GalleryImage $image,
        GalleryImageService $images,
    ): RedirectResponse {
        $image = $images->update($image, $request->validated(), $request->user());

        return redirect()->route('admin.gallery.index', ['folder' => $image->folder_id])
            ->with('success', 'Gallery image updated successfully.');
    }

    public function destroyImage(
        Request $request,
        GalleryImage $image,
        GalleryImageService $images,
    ): RedirectResponse {
        $folderId = $image->folder_id;
        $images->delete($image, $request->user());

        return redirect()->route('admin.gallery.index', ['folder' => $folderId])
            ->with('success', 'Gallery image deleted.');
    }

    public function preview(GalleryImage $image): StreamedResponse
    {
        abort_unless(Storage::disk($image->storage_disk)->exists($image->image_path), 404);

        return Storage::disk($image->storage_disk)->response(
            $image->image_path,
            basename($image->image_path),
            ['Content-Type' => $image->mime_type, 'X-Content-Type-Options' => 'nosniff']
        );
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
