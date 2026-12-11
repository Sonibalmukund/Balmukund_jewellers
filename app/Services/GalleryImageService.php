<?php

namespace App\Services;

use App\Exceptions\BillingException;
use App\Models\GalleryFolder;
use App\Models\GalleryImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GalleryImageService
{
    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];

    private const MAX_BYTES = 10 * 1024 * 1024;

    public function __construct(private readonly AuditLogger $audit) {}

    public function store(GalleryFolder $folder, UploadedFile $file, array $metadata = [], string $disk = 'public', ?User $actor = null): GalleryImage
    {
        if (! $file->isValid() || ! in_array($file->getMimeType(), self::ALLOWED_MIME_TYPES, true)) {
            throw new BillingException('Gallery image must be a valid JPEG, PNG, WebP, or AVIF file.');
        }
        if (($file->getSize() ?: 0) > self::MAX_BYTES) {
            throw new BillingException('Gallery image cannot exceed 10 MB.');
        }

        $extension = $file->guessExtension() ?: 'bin';
        $path = $file->storeAs("gallery/{$folder->id}", Str::uuid().'.'.$extension, $disk);
        if (! $path) {
            throw new BillingException('Gallery image could not be stored.');
        }

        try {
            [$width, $height] = getimagesize($file->getRealPath()) ?: [null, null];

            return DB::transaction(function () use ($folder, $file, $metadata, $disk, $path, $width, $height, $actor): GalleryImage {
                $image = $folder->images()->create([
                    'title' => Str::limit(
                        $metadata['title'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                        255,
                        ''
                    ),
                    'storage_disk' => $disk,
                    'image_path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'width' => $width,
                    'height' => $height,
                    'description' => $metadata['description'] ?? null,
                    'alt_text' => $metadata['alt_text'] ?? null,
                    'sort_order' => $metadata['sort_order'] ?? 0,
                ]);
                $this->audit->record('gallery_image.created', $image, $actor, null, $image->toArray());

                return $image;
            });
        } catch (\Throwable $exception) {
            Storage::disk($disk)->delete($path);
            throw $exception;
        }
    }

    public function update(GalleryImage $image, array $attributes, ?User $actor = null): GalleryImage
    {
        return DB::transaction(function () use ($image, $attributes, $actor): GalleryImage {
            $locked = GalleryImage::query()->lockForUpdate()->findOrFail($image->id);
            $before = $locked->toArray();
            $locked->update([
                'folder_id' => $attributes['folder_id'],
                'title' => $attributes['title'],
                'description' => $attributes['description'] ?? null,
                'alt_text' => $attributes['alt_text'] ?? null,
                'sort_order' => $attributes['sort_order'] ?? 0,
            ]);
            $this->audit->record('gallery_image.updated', $locked, $actor, $before, $locked->fresh()->toArray());

            return $locked->fresh();
        });
    }

    public function delete(GalleryImage $image, ?User $actor = null): void
    {
        if (Storage::disk($image->storage_disk)->exists($image->image_path)
            && ! Storage::disk($image->storage_disk)->delete($image->image_path)) {
            throw new BillingException('Gallery image file could not be deleted.');
        }

        DB::transaction(function () use ($image, $actor): void {
            $before = $image->toArray();
            $image->delete();
            $this->audit->record('gallery_image.deleted', $image, $actor, $before, null);
        });
    }
}
