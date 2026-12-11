<?php

namespace Tests\Feature;

use App\Models\GalleryFolder;
use App\Models\GalleryImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseSevenGalleryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_create_and_browse_nested_gallery_folders(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.gallery.index'))
            ->assertOk()
            ->assertSee('Jewellery gallery')
            ->assertSee('New folder');

        $this->actingAs($this->admin)->post(route('admin.gallery.folders.store'), [
            'name' => 'Gold Collections',
            'sort_order' => 2,
        ])->assertRedirect();

        $parent = GalleryFolder::query()->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.gallery.folders.store'), [
            'name' => 'Bridal Necklaces',
            'parent_id' => $parent->id,
        ])->assertRedirect();

        $child = GalleryFolder::query()->where('parent_id', $parent->id)->firstOrFail();
        $this->assertSame('gold-collections', $parent->slug);
        $this->assertSame('bridal-necklaces', $child->slug);

        $this->actingAs($this->admin)
            ->get(route('admin.gallery.index', ['folder' => $parent->id]))
            ->assertOk()
            ->assertSee('Gold Collections')
            ->assertSee('Bridal Necklaces');
        $this->assertDatabaseHas('audit_logs', ['action' => 'gallery_folder.created']);
    }

    public function test_admin_can_upload_search_and_preview_valid_gallery_images(): void
    {
        Storage::fake('public');
        $folder = GalleryFolder::query()->create(['name' => 'Rings', 'slug' => 'rings']);

        $this->actingAs($this->admin)->post(route('admin.gallery.images.store'), [
            'folder_id' => $folder->id,
            'images' => [UploadedFile::fake()->image('diamond-ring.jpg', 640, 480)],
        ])->assertRedirect(route('admin.gallery.index', ['folder' => $folder->id]));

        $image = GalleryImage::query()->firstOrFail();
        Storage::disk('public')->assertExists($image->image_path);
        $this->assertSame('diamond-ring', $image->title);
        $this->assertSame(640, $image->width);
        $this->assertSame(480, $image->height);

        $this->actingAs($this->admin)
            ->get(route('admin.gallery.index', ['folder' => $folder->id, 'search' => 'diamond']))
            ->assertOk()
            ->assertSee('diamond-ring')
            ->assertSee(route('admin.gallery.images.preview', $image), false);

        $this->actingAs($this->admin)
            ->get(route('admin.gallery.images.preview', $image))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_image_metadata_can_be_edited_moved_and_deleted_with_its_file(): void
    {
        Storage::fake('public');
        $source = GalleryFolder::query()->create(['name' => 'Rings', 'slug' => 'rings']);
        $target = GalleryFolder::query()->create(['name' => 'Featured', 'slug' => 'featured']);
        $this->actingAs($this->admin)->post(route('admin.gallery.images.store'), [
            'folder_id' => $source->id,
            'images' => [UploadedFile::fake()->image('ring.png', 300, 300)],
        ]);
        $image = GalleryImage::query()->firstOrFail();

        $this->actingAs($this->admin)->patch(route('admin.gallery.images.update', $image), [
            'folder_id' => $target->id,
            'title' => 'Gujarati Bridal Ring',
            'description' => 'Catalogue-ready description',
            'alt_text' => 'Gold bridal ring with stones',
            'sort_order' => 4,
        ])->assertRedirect(route('admin.gallery.index', ['folder' => $target->id]));

        $image->refresh();
        $this->assertSame($target->id, $image->folder_id);
        $this->assertSame('Gujarati Bridal Ring', $image->title);
        $path = $image->image_path;

        $this->actingAs($this->admin)
            ->delete(route('admin.gallery.images.destroy', $image))
            ->assertRedirect(route('admin.gallery.index', ['folder' => $target->id]));

        $this->assertDatabaseMissing('gallery_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'gallery_image.updated']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'gallery_image.deleted']);
    }

    public function test_folder_cycles_non_empty_deletion_and_invalid_uploads_are_rejected(): void
    {
        Storage::fake('public');
        $parent = GalleryFolder::query()->create(['name' => 'Parent', 'slug' => 'parent']);
        $child = GalleryFolder::query()->create(['parent_id' => $parent->id, 'name' => 'Child', 'slug' => 'child']);

        $this->actingAs($this->admin)->patch(route('admin.gallery.folders.update', $parent), [
            'name' => 'Parent',
            'parent_id' => $child->id,
        ])->assertSessionHasErrors('parent_id');
        $this->assertNull($parent->fresh()->parent_id);

        $this->actingAs($this->admin)
            ->delete(route('admin.gallery.folders.destroy', $parent))
            ->assertSessionHasErrors('folder');
        $this->assertDatabaseHas('gallery_folders', ['id' => $parent->id]);

        $this->actingAs($this->admin)->post(route('admin.gallery.images.store'), [
            'folder_id' => $child->id,
            'images' => [UploadedFile::fake()->create('unsafe.svg', 10, 'image/svg+xml')],
        ])->assertSessionHasErrors('images.0');
        $this->assertDatabaseCount('gallery_images', 0);
    }

    public function test_gallery_management_and_image_files_are_admin_only(): void
    {
        Storage::fake('public');
        $folder = GalleryFolder::query()->create(['name' => 'Private', 'slug' => 'private']);
        Storage::disk('public')->put('gallery/private.jpg', 'image');
        $image = GalleryImage::query()->create([
            'folder_id' => $folder->id,
            'title' => 'Private image',
            'storage_disk' => 'public',
            'image_path' => 'gallery/private.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 5,
        ]);
        $customer = User::factory()->create();

        $this->actingAs($customer)->get(route('admin.gallery.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.gallery.images.preview', $image))->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.gallery.images.destroy', $image))->assertForbidden();
    }
}
