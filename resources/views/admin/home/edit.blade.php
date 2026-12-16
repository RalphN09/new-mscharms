@php
    use App\Support\HomePage;

    /**
     * @var list<array<string, mixed>> $sections  HomePage::all()
     */

    // After a failed save, keep the order the admin had arranged.
    $oldOrder = old('order');

    if (is_array($oldOrder)) {
        $sections = collect($sections)
            ->sortBy(fn (array $section): int => $section['key'] === HomePage::FIRST_SECTION ? -1 : (int) array_search($section['key'], $oldOrder, true))
            ->values()
            ->all();
    }

    $linkHint = 'A page of the shop such as /collections, or a full address starting with https://.';
@endphp

<x-layouts.admin title="Home page">
    <x-admin.page-header title="Home page" intro="Change the pictures, words and buttons of the home page, hide sections you don’t need and move them up or down. The layout and styling stay as designed.">
        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-outline">
            View home page <x-icon name="external" class="size-4" />
        </a>
    </x-admin.page-header>

    @if ($errors->any())
        <p class="flex items-center gap-3 border border-sale bg-canvas px-4 py-3 text-sm text-sale" role="alert">
            <x-icon name="warning" class="size-5 shrink-0" />
            Nothing was saved yet. Some fields need fixing; they are marked in red below.
        </p>
    @endif

    <form method="POST" action="{{ route('admin.home.update') }}" enctype="multipart/form-data" class="flex flex-col gap-6" novalidate>
        @csrf
        @method('PUT')

        <div class="flex flex-col gap-6" data-reorder>
            @foreach ($sections as $section)
                @php
                    $key = $section['key'];
                    $definition = HomePage::SECTIONS[$key];
                    $isFirst = $key === HomePage::FIRST_SECTION;
                    $isVisible = (bool) old("sections.{$key}.visible", $section['visible']);
                @endphp

                <section
                    class="border border-line bg-canvas"
                    aria-labelledby="section-{{ $key }}-title"
                    @unless ($isFirst) data-reorder-item @endunless
                >
                    <header class="flex flex-wrap items-center justify-between gap-4 border-b border-line px-5 py-4 md:px-6">
                        <div class="flex flex-col gap-0.5">
                            <h2 id="section-{{ $key }}-title" class="font-medium">{{ $definition['label'] }}</h2>
                            <p class="text-xs text-muted">
                                {{ $definition['hint'] }}
                                @if ($isFirst)
                                    It always opens the page.
                                @endif
                            </p>
                        </div>

                        <div class="flex items-center gap-4">
                            <label class="flex cursor-pointer items-center gap-2 text-sm font-medium">
                                <input type="hidden" name="sections[{{ $key }}][visible]" value="0">
                                <input type="checkbox" name="sections[{{ $key }}][visible]" value="1" class="size-5 accent-primary" @checked($isVisible)>
                                Show
                            </label>

                            @unless ($isFirst)
                                <input type="hidden" name="order[]" value="{{ $key }}">
                                <div class="flex gap-1">
                                    <button type="button" class="btn-icon grid place-items-center border border-line hover:border-line-strong disabled:opacity-40" data-move="up" aria-label="Move {{ $definition['label'] }} up">
                                        <x-icon name="chevron-up" class="size-5" />
                                    </button>
                                    <button type="button" class="btn-icon grid place-items-center border border-line hover:border-line-strong disabled:opacity-40" data-move="down" aria-label="Move {{ $definition['label'] }} down">
                                        <x-icon name="chevron-down" class="size-5" />
                                    </button>
                                </div>
                            @endunless
                        </div>
                    </header>

                    <div class="grid gap-5 p-5 md:grid-cols-2 md:p-6">
                        @foreach ($definition['fields'] as $name => $field)
                            @php
                                $id = "sections-{$key}-{$name}";
                                $inputName = "sections[{$key}][{$name}]";
                                $value = old("sections.{$key}.{$name}", $section[$name]);
                            @endphp

                            @if ($field['type'] === 'photo')
                                @php
                                    $photoId = "photos-{$key}-{$name}";
                                    $isTall = $name === 'mobile_photo';
                                @endphp
                                <div class="flex flex-col gap-3 md:col-span-2" data-single-photo>
                                    <span class="field-label mb-0">{{ $field['label'] }}</span>
                                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                                        <div @class(['shrink-0 overflow-hidden bg-surface', 'aspect-portrait w-32' => $isTall, 'aspect-video w-64' => ! $isTall]) data-single-photo-preview>
                                            @if ($section[$name])
                                                <x-storefront.image :photo="$section[$name]" alt="Current photo" :widths="[640]" sizes="256px" class="size-full" />
                                            @else
                                                <div class="grid size-full place-items-center text-muted"><x-icon name="image" class="size-8" /></div>
                                            @endif
                                        </div>
                                        <div class="flex flex-col gap-2">
                                            <label for="{{ $photoId }}" class="btn btn-outline cursor-pointer self-start">
                                                <x-icon name="upload" class="size-5" />
                                                {{ $section[$name] ? 'Replace photo' : 'Choose a photo' }}
                                            </label>
                                            <input id="{{ $photoId }}" name="photos[{{ $key }}][{{ $name }}]" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-single-photo-input @error("photos.{$key}.{$name}") aria-invalid="true" @enderror>
                                            <p class="text-xs text-muted">{{ $field['hint'] ?? '' }} JPG, PNG or WebP, up to 10 MB.</p>
                                            @if (($field['optional'] ?? false) && $section[$name])
                                                <label class="flex cursor-pointer items-center gap-2 text-sm">
                                                    <input type="checkbox" name="remove_photos[{{ $key }}][{{ $name }}]" value="1" class="size-4 accent-primary">
                                                    Remove this photo
                                                </label>
                                            @endif
                                            @error("photos.{$key}.{$name}")
                                                <p class="field-error">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            @elseif ($field['type'] === 'textarea')
                                <div class="md:col-span-2">
                                    <x-admin.textarea :id="$id" :name="$inputName" :label="$field['label']" :value="$value" rows="3" :maxlength="$field['max'] ?? null" :hint="$field['hint'] ?? null" />
                                </div>
                            @else
                                <x-storefront.text-field
                                    :id="$id"
                                    :name="$inputName"
                                    :label="$field['label'].(($field['required'] ?? false) ? '' : ' (optional)')"
                                    :value="$value"
                                    :maxlength="$field['max'] ?? null"
                                    :hint="$field['type'] === 'link' ? $linkHint : ($field['hint'] ?? null)"
                                    :placeholder="$field['type'] === 'link' ? '/collections' : null"
                                />
                            @endif
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <ul class="flex flex-col gap-1 text-xs text-muted">
            <li>Leave a button’s text empty to hide that button.</li>
            <li>Photos you replace are deleted once you save.</li>
        </ul>

        <div class="flex flex-wrap items-center gap-4">
            <button type="submit" class="btn btn-primary">Save home page</button>
        </div>
    </form>

    <form
        method="POST"
        action="{{ route('admin.home.reset') }}"
        class="border-t border-line pt-6"
        data-confirm="Put the home page back to its original pictures and words? Your changes and uploaded photos for it will be lost."
    >
        @csrf
        @method('DELETE')
        <button type="submit" class="link-underline text-sm text-sale">Restore the original home page</button>
    </form>
</x-layouts.admin>
