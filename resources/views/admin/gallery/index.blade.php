@extends('layouts.app', [
    'pageTitle' => 'Jewellery Gallery',
    'breadcrumbs' => ['Dashboard' => route('admin.dashboard'), 'Jewellery Gallery' => null],
])

@section('content')
    <x-ui.page-heading title="Jewellery gallery" kicker="Visual catalogue" subtitle="Organize jewellery photos into folders and keep customer-ready titles and descriptions.">
        <x-slot:actions>
            <button class="btn btn-outline-secondary d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="modal" data-bs-target="#newFolderModal">
                <x-ui.icon name="folder" /> New folder
            </button>
            @if ($currentFolder)
                <button class="btn btn-gold d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="modal" data-bs-target="#uploadImagesModal">
                    <x-ui.icon name="upload" /> Upload images
                </button>
            @endif
        </x-slot:actions>
    </x-ui.page-heading>

    <nav class="gallery-path" aria-label="Gallery folder path">
        <a href="{{ route('admin.gallery.index') }}" class="{{ $currentFolder ? '' : 'active' }}">Gallery home</a>
        @foreach ($folderTrail as $trailFolder)
            <span aria-hidden="true">/</span>
            <a href="{{ route('admin.gallery.index', ['folder' => $trailFolder->id]) }}" class="{{ $loop->last ? 'active' : '' }}">{{ $trailFolder->name }}</a>
        @endforeach
    </nav>

    @if ($currentFolder)
        <section class="panel-card gallery-folder-toolbar" aria-labelledby="current-folder-heading">
            <div>
                <span class="gallery-folder-icon"><x-ui.icon name="folder" /></span>
                <div><span class="section-kicker">Current folder</span><h2 id="current-folder-heading">{{ $currentFolder->name }}</h2></div>
            </div>
            <div class="panel-actions">
                <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#editFolderModal">Edit folder</button>
                <form method="POST" action="{{ route('admin.gallery.folders.destroy', $currentFolder) }}" data-swal-confirm data-swal-action="delete" data-swal-title="Delete this folder?" data-swal-text="Only an empty folder can be deleted.">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger" type="submit">Delete folder</button>
                </form>
            </div>
        </section>
    @endif

    <section class="gallery-workspace" aria-label="Gallery contents">
        <div class="gallery-section-head">
            <div><span class="section-kicker">Folders</span><h2>{{ $currentFolder ? 'Inside '.$currentFolder->name : 'Collections' }}</h2></div>
            <span>{{ $folders->count() }} folder{{ $folders->count() === 1 ? '' : 's' }}</span>
        </div>

        @if ($folders->isEmpty())
            <div class="gallery-empty-inline"><x-ui.icon name="folder" /><span>No subfolders here yet.</span></div>
        @else
            <div class="gallery-folder-grid">
                @foreach ($folders as $folder)
                    <a class="gallery-folder-card" href="{{ route('admin.gallery.index', ['folder' => $folder->id]) }}">
                        <span class="gallery-folder-icon"><x-ui.icon name="folder" /></span>
                        <span><strong>{{ $folder->name }}</strong><small>{{ $folder->images_count }} images · {{ $folder->children_count }} folders</small></span>
                        <span class="gallery-folder-arrow" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
        @endif

        @if ($currentFolder)
            <div class="gallery-section-head gallery-images-head">
                <div><span class="section-kicker">Images</span><h2>Jewellery pieces</h2></div>
                <form method="GET" action="{{ route('admin.gallery.index') }}" class="gallery-search">
                    <input type="hidden" name="folder" value="{{ $currentFolder->id }}">
                    <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search title or description">
                    <button class="btn btn-outline-secondary" type="submit">Search</button>
                    @if ($search !== '')<a class="btn btn-link" href="{{ route('admin.gallery.index', ['folder' => $currentFolder->id]) }}">Clear</a>@endif
                </form>
            </div>

            @if ($images->isEmpty())
                <div class="gallery-empty-state">
                    <span class="gallery-empty-gem"><x-ui.icon name="gallery" /></span>
                    <h3>{{ $search ? 'No matching jewellery found' : 'This folder is ready for jewellery photos' }}</h3>
                    <p>{{ $search ? 'Try a different title or description.' : 'Upload JPEG, PNG, WebP, or AVIF images up to 10 MB each.' }}</p>
                    @unless($search)<button class="btn btn-gold" type="button" data-bs-toggle="modal" data-bs-target="#uploadImagesModal">Upload images</button>@endunless
                </div>
            @else
                <div class="gallery-image-grid">
                    @foreach ($images as $image)
                        <article class="gallery-image-card">
                            <button class="gallery-image-button" type="button" data-bs-toggle="modal" data-bs-target="#imageModal{{ $image->id }}" aria-label="View and edit {{ $image->title }}">
                                <img src="{{ route('admin.gallery.images.preview', $image) }}" alt="{{ $image->alt_text ?: $image->title }}" loading="lazy">
                            </button>
                            <div class="gallery-image-copy">
                                <div><strong>{{ $image->title }}</strong><small>{{ $image->width ?: '—' }} × {{ $image->height ?: '—' }} · {{ number_format($image->file_size / 1024) }} KB</small></div>
                                <button class="icon-button" type="button" title="Edit image" aria-label="Edit {{ $image->title }}" data-bs-toggle="modal" data-bs-target="#imageModal{{ $image->id }}"><x-ui.icon name="edit" /></button>
                            </div>
                            @if($image->description)<p>{{ str($image->description)->limit(90) }}</p>@endif
                        </article>

                        <div class="modal fade" id="imageModal{{ $image->id }}" tabindex="-1" aria-labelledby="imageModalLabel{{ $image->id }}" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
                                <div class="modal-header"><div><span class="section-kicker">Image details</span><h2 class="modal-title fs-5" id="imageModalLabel{{ $image->id }}">{{ $image->title }}</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                                <div class="modal-body gallery-edit-grid">
                                    <img class="gallery-edit-preview" src="{{ route('admin.gallery.images.preview', $image) }}" alt="{{ $image->alt_text ?: $image->title }}">
                                    <form id="imageUpdate{{ $image->id }}" method="POST" action="{{ route('admin.gallery.images.update', $image) }}" class="gallery-edit-form" data-swal-confirm data-swal-action="update" data-swal-title="Save image changes?">
                                        @csrf @method('PATCH')
                                        <div><label class="form-label" for="title{{ $image->id }}">Title</label><input id="title{{ $image->id }}" class="form-control" name="title" value="{{ $image->title }}" maxlength="255" required></div>
                                        <div><label class="form-label" for="folder{{ $image->id }}">Folder</label><select id="folder{{ $image->id }}" class="form-select" name="folder_id" required>@foreach($allFolders as $folderOption)<option value="{{ $folderOption->id }}" @selected($folderOption->id === $image->folder_id)>{{ $folderOption->name }}</option>@endforeach</select></div>
                                        <div><label class="form-label" for="alt{{ $image->id }}">Accessible image description</label><input id="alt{{ $image->id }}" class="form-control" name="alt_text" value="{{ $image->alt_text }}" maxlength="255" placeholder="Example: Gold bridal necklace with red stones"></div>
                                        <div><label class="form-label" for="description{{ $image->id }}">Catalogue description</label><textarea id="description{{ $image->id }}" class="form-control" name="description" rows="4" maxlength="2000">{{ $image->description }}</textarea></div>
                                        <div><label class="form-label" for="sort{{ $image->id }}">Display order</label><input id="sort{{ $image->id }}" class="form-control" type="number" name="sort_order" value="{{ $image->sort_order }}" min="0" max="100000"></div>
                                    </form>
                                </div>
                                <div class="modal-footer justify-content-between">
                                    <form method="POST" action="{{ route('admin.gallery.images.destroy', $image) }}" data-swal-confirm data-swal-action="delete" data-swal-title="Delete this gallery image?" data-swal-text="The stored image file and its catalogue record will be permanently removed.">@csrf @method('DELETE')<button class="btn btn-outline-danger" type="submit">Delete image</button></form>
                                    <div class="d-flex gap-2"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-gold" type="submit" form="imageUpdate{{ $image->id }}">Save changes</button></div>
                                </div>
                            </div></div>
                        </div>
                    @endforeach
                </div>
                @if($images->hasPages())<div class="panel-pagination mt-4">{{ $images->links() }}</div>@endif
            @endif
        @else
            <div class="gallery-root-note"><span class="gallery-empty-gem"><x-ui.icon name="gallery" /></span><div><strong>Choose or create a collection</strong><p>Images are stored inside folders so necklaces, rings, earrings, and other collections stay organized.</p></div></div>
        @endif
    </section>

    <div class="modal fade" id="newFolderModal" tabindex="-1" aria-labelledby="newFolderLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" action="{{ route('admin.gallery.folders.store') }}" data-swal-confirm data-swal-action="create" data-swal-title="Create this gallery folder?">
            @csrf
            <div class="modal-header"><div><span class="section-kicker">Collection</span><h2 class="modal-title fs-5" id="newFolderLabel">New gallery folder</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body"><input type="hidden" name="parent_id" value="{{ $currentFolder?->id }}"><label class="form-label" for="newFolderName">Folder name</label><input id="newFolderName" class="form-control" name="name" maxlength="120" placeholder="Example: Bridal necklaces" required><input type="hidden" name="sort_order" value="0"><small class="form-text text-secondary">Created inside {{ $currentFolder?->name ?? 'Gallery home' }}.</small></div>
            <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-gold" type="submit">Create folder</button></div>
        </form></div>
    </div>

    @if ($currentFolder)
        <div class="modal fade" id="uploadImagesModal" tabindex="-1" aria-labelledby="uploadImagesLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" action="{{ route('admin.gallery.images.store') }}" enctype="multipart/form-data" data-swal-confirm data-swal-action="create" data-swal-title="Upload these images?" data-swal-text="The selected files will be added to this gallery folder.">
                @csrf
                <div class="modal-header"><div><span class="section-kicker">{{ $currentFolder->name }}</span><h2 class="modal-title fs-5" id="uploadImagesLabel">Upload jewellery images</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body"><input type="hidden" name="folder_id" value="{{ $currentFolder->id }}"><label class="form-label" for="galleryImages">Choose up to 12 images</label><input id="galleryImages" class="form-control" type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/avif" multiple required><small class="form-text text-secondary">Maximum 10 MB per image. Titles start from the original filenames and can be edited after upload.</small></div>
                <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-gold" type="submit">Upload images</button></div>
            </form></div>
        </div>

        <div class="modal fade" id="editFolderModal" tabindex="-1" aria-labelledby="editFolderLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" action="{{ route('admin.gallery.folders.update', $currentFolder) }}" data-swal-confirm data-swal-action="update" data-swal-title="Save folder changes?">
                @csrf @method('PATCH')
                <div class="modal-header"><div><span class="section-kicker">Folder settings</span><h2 class="modal-title fs-5" id="editFolderLabel">Edit {{ $currentFolder->name }}</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body d-grid gap-3">
                    <div><label class="form-label" for="editFolderName">Folder name</label><input id="editFolderName" class="form-control" name="name" value="{{ $currentFolder->name }}" maxlength="120" required></div>
                    <div><label class="form-label" for="editFolderParent">Parent folder</label><select id="editFolderParent" class="form-select" name="parent_id"><option value="">Gallery home</option>@foreach($allFolders as $folderOption)@if($folderOption->id !== $currentFolder->id)<option value="{{ $folderOption->id }}" @selected($folderOption->id === $currentFolder->parent_id)>{{ $folderOption->name }}</option>@endif @endforeach</select></div>
                    <div><label class="form-label" for="editFolderOrder">Display order</label><input id="editFolderOrder" class="form-control" type="number" name="sort_order" value="{{ $currentFolder->sort_order }}" min="0" max="100000"></div>
                </div>
                <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-gold" type="submit">Save folder</button></div>
            </form></div>
        </div>
    @endif
@endsection
