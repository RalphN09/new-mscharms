@php
    /** @var \App\Models\Category $category */
    $isEditing = $category->exists;
    $title = $isEditing ? $category->name : 'Add a category';
@endphp

<x-layouts.admin :title="$title">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.categories.index') }}">Categories</a></li>
            <li aria-current="page" class="text-ink">{{ $title }}</li>
        </ol>
    </nav>

    <x-admin.page-header :title="$title">
        @if ($isEditing)
            <a href="{{ route('categories.show', $category) }}" target="_blank" rel="noopener" class="btn btn-outline">
                View on the site <x-icon name="external" class="size-4" />
            </a>
        @endif
    </x-admin.page-header>

    <form
        method="POST"
        action="{{ $isEditing ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
        enctype="multipart/form-data"
        class="flex max-w-2xl flex-col gap-5 border border-line bg-canvas p-5 md:p-6"
        novalidate
    >
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        <x-storefront.text-field name="name" label="Name" :value="old('name', $category->name)" required maxlength="100" placeholder="e.g. Rings" />

        <x-admin.textarea name="description" label="Short description (optional)" :value="old('description', $category->description)" rows="3" maxlength="500" hint="Shown on the category tile and page." />

        <div class="flex flex-col gap-3" data-single-photo>
            <span class="field-label mb-0">Photo</span>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                <div class="aspect-portrait w-40 shrink-0 overflow-hidden bg-surface" data-single-photo-preview>
                    @if ($category->image)
                        <x-storefront.image :photo="$category->image" alt="Current photo" :widths="[400]" sizes="160px" class="size-full" />
                    @else
                        <div class="grid size-full place-items-center text-muted"><x-icon name="image" class="size-8" /></div>
                    @endif
                </div>
                <div class="flex flex-col gap-2">
                    <label for="photo" class="btn btn-outline cursor-pointer self-start">
                        <x-icon name="upload" class="size-5" />
                        {{ $category->image ? 'Replace photo' : 'Choose a photo' }}
                    </label>
                    <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-single-photo-input @error('photo') aria-invalid="true" @enderror>
                    <p class="text-xs text-muted">A tall photo works best. JPG, PNG or WebP, up to 10 MB. You will see it here before saving.</p>
                    @error('photo')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-4 pt-2">
            <button type="submit" class="btn btn-primary">{{ $isEditing ? 'Save changes' : 'Add category' }}</button>
            <a href="{{ route('admin.categories.index') }}" class="link-underline text-sm">Cancel</a>
        </div>
    </form>
</x-layouts.admin>
