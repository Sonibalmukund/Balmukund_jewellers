<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryImage extends Model
{
    protected $fillable = [
        'folder_id', 'title', 'storage_disk', 'image_path', 'mime_type', 'file_size',
        'width', 'height', 'description', 'alt_text', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['file_size' => 'integer', 'width' => 'integer', 'height' => 'integer', 'sort_order' => 'integer'];
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(GalleryFolder::class, 'folder_id');
    }
}
