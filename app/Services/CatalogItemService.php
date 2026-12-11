<?php

namespace App\Services;

use App\Models\CatalogItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogItemService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $attributes, ?UploadedFile $image, User $actor): CatalogItem
    {
        $stored = $image ? $this->storeImage($image) : null;

        try {
            return DB::transaction(function () use ($attributes, $stored, $actor): CatalogItem {
                $item = CatalogItem::query()->create([
                    ...$this->attributes($attributes),
                    'sku' => $attributes['sku'] ?: $this->generateSku(),
                    'image_disk' => $stored['disk'] ?? null,
                    'image_path' => $stored['path'] ?? null,
                ]);
                $this->audit->record('catalog_item.created', $item, $actor, null, $item->toArray());

                return $item;
            });
        } catch (\Throwable $exception) {
            if ($stored) {
                Storage::disk($stored['disk'])->delete($stored['path']);
            }
            throw $exception;
        }
    }

    public function update(CatalogItem $item, array $attributes, ?UploadedFile $image, User $actor): CatalogItem
    {
        $stored = $image ? $this->storeImage($image) : null;
        $oldFile = $item->image_path ? ['disk' => $item->image_disk, 'path' => $item->image_path] : null;

        try {
            $updated = DB::transaction(function () use ($item, $attributes, $stored, $actor): CatalogItem {
                $locked = CatalogItem::query()->lockForUpdate()->findOrFail($item->id);
                $before = $locked->toArray();
                $removeImage = (bool) ($attributes['remove_image'] ?? false);
                $locked->update([
                    ...$this->attributes($attributes),
                    'sku' => $attributes['sku'] ?: $locked->sku,
                    'image_disk' => $stored['disk'] ?? ($removeImage ? null : $locked->image_disk),
                    'image_path' => $stored['path'] ?? ($removeImage ? null : $locked->image_path),
                ]);
                $this->audit->record('catalog_item.updated', $locked, $actor, $before, $locked->fresh()->toArray());

                return $locked->fresh();
            });
        } catch (\Throwable $exception) {
            if ($stored) {
                Storage::disk($stored['disk'])->delete($stored['path']);
            }
            throw $exception;
        }

        if (($stored || ($attributes['remove_image'] ?? false)) && $oldFile) {
            Storage::disk($oldFile['disk'])->delete($oldFile['path']);
        }

        return $updated;
    }

    public function delete(CatalogItem $item, User $actor): void
    {
        DB::transaction(function () use ($item, $actor): void {
            $before = $item->toArray();
            $item->delete();
            $this->audit->record('catalog_item.deleted', $item, $actor, $before, null);
        });
    }

    private function attributes(array $attributes): array
    {
        return [
            'name_en' => $attributes['name_en'] ?? null,
            'name_gu' => $attributes['name_gu'] ?? null,
            'metal_type' => $attributes['metal_type'],
            'category' => $attributes['category'] ?? null,
            'default_purity' => $attributes['default_purity'],
            'pricing_type' => $attributes['pricing_type'],
            'default_rate_per_gram' => $attributes['default_rate_per_gram'] ?? null,
            'default_price' => $attributes['default_price'] ?? null,
            'description' => $attributes['description'] ?? null,
            'is_active' => (bool) ($attributes['is_active'] ?? false),
            'sort_order' => $attributes['sort_order'] ?? 0,
        ];
    }

    private function generateSku(): string
    {
        do {
            $sku = 'ITM-'.Str::upper(Str::random(8));
        } while (CatalogItem::withTrashed()->where('sku', $sku)->exists());

        return $sku;
    }

    private function storeImage(UploadedFile $image): array
    {
        $extension = $image->guessExtension() ?: 'bin';
        $path = $image->storeAs('catalog-items', Str::uuid().'.'.$extension, 'public');
        abort_unless($path, 500, 'Item image could not be stored.');

        return ['disk' => 'public', 'path' => $path];
    }
}
