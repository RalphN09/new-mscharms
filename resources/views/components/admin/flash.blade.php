{{--
    Success message from session('status'), and page-level errors (e.g. a refused delete)
    stored under the "category" or "page" error keys.
--}}
@if (session('status'))
    <p class="flex items-center gap-3 border border-line bg-canvas px-4 py-3 text-sm" role="status">
        <x-icon name="check" class="size-5 text-success" />
        {{ session('status') }}
    </p>
@endif

@foreach (['category', 'page'] as $key)
    @error($key)
        <p class="flex items-center gap-3 border border-sale bg-canvas px-4 py-3 text-sm text-sale" role="alert">
            <x-icon name="warning" class="size-5" />
            {{ $message }}
        </p>
    @enderror
@endforeach
