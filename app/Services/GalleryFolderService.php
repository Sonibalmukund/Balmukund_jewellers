<?php

namespace App\Services;

use App\Exceptions\BillingException;
use App\Models\GalleryFolder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GalleryFolderService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $attributes, ?User $actor = null): GalleryFolder
    {
        return DB::transaction(function () use ($attributes, $actor): GalleryFolder {
            $parentId = $attributes['parent_id'] ?? null;
            $folder = GalleryFolder::query()->create([
                'parent_id' => $parentId,
                'name' => $attributes['name'],
                'slug' => $this->uniqueSlug($attributes['name'], $parentId),
                'sort_order' => $attributes['sort_order'] ?? 0,
            ]);
            $this->audit->record('gallery_folder.created', $folder, $actor, null, $folder->toArray());

            return $folder;
        });
    }

    public function update(GalleryFolder $folder, array $attributes, ?User $actor = null): GalleryFolder
    {
        return DB::transaction(function () use ($folder, $attributes, $actor): GalleryFolder {
            $locked = GalleryFolder::query()->lockForUpdate()->findOrFail($folder->id);
            $parent = isset($attributes['parent_id'])
                ? GalleryFolder::query()->findOrFail($attributes['parent_id'])
                : null;
            $this->assertMoveAllowed($locked, $parent);
            $before = $locked->toArray();
            $locked->update([
                'parent_id' => $parent?->id,
                'name' => $attributes['name'],
                'slug' => $this->uniqueSlug($attributes['name'], $parent?->id, $locked->id),
                'sort_order' => $attributes['sort_order'] ?? 0,
            ]);
            $this->audit->record('gallery_folder.updated', $locked, $actor, $before, $locked->fresh()->toArray());

            return $locked->fresh();
        });
    }

    public function move(GalleryFolder $folder, ?GalleryFolder $newParent): GalleryFolder
    {
        $this->assertMoveAllowed($folder, $newParent);
        $folder->update(['parent_id' => $newParent?->id]);

        return $folder->fresh();
    }

    public function delete(GalleryFolder $folder, ?User $actor = null): void
    {
        if ($folder->children()->exists() || $folder->images()->exists()) {
            throw new BillingException('Move or delete this folder’s contents before deleting the folder.');
        }

        DB::transaction(function () use ($folder, $actor): void {
            $before = $folder->toArray();
            $folder->delete();
            $this->audit->record('gallery_folder.deleted', $folder, $actor, $before, null);
        });
    }

    private function assertMoveAllowed(GalleryFolder $folder, ?GalleryFolder $newParent): void
    {
        if ($newParent?->is($folder)) {
            throw new BillingException('A gallery folder cannot be its own parent.');
        }

        $cursor = $newParent;
        while ($cursor) {
            if ($cursor->is($folder)) {
                throw new BillingException('Moving this folder would create a cycle.');
            }
            $cursor = $cursor->parent()->first();
        }
    }

    private function uniqueSlug(string $name, ?int $parentId, ?int $exceptId = null): string
    {
        $base = Str::slug($name) ?: 'folder';
        $slug = $base;
        $suffix = 2;

        while (GalleryFolder::query()
            ->where('parent_id', $parentId)
            ->where('slug', $slug)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
