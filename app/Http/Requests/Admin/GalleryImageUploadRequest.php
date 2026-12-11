<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class GalleryImageUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'folder_id' => ['required', 'integer', 'exists:gallery_folders,id'],
            'images' => ['required', 'array', 'min:1', 'max:12'],
            'images.*' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp,image/avif', 'max:10240'],
        ];
    }
}
