{{--
    Previous / Next pager for storefront listings. Renders nothing when there is only one page.
    <x-storefront.pagination :paginator="$products" />
--}}
@props(['paginator'])

@php
    /** @var \Illuminate\Contracts\Pagination\Paginator $paginator */
@endphp

@if ($paginator->hasPages())
    <nav aria-label="Pagination" {{ $attributes->class('flex items-center justify-center gap-3 border-t border-line pt-10') }}>
        @if ($paginator->onFirstPage())
            <span class="btn btn-outline pointer-events-none opacity-40" aria-disabled="true">Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-outline">Previous</a>
        @endif

        <span class="px-2 text-sm text-muted tabular-nums">Page {{ $paginator->currentPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-outline">Next</a>
        @else
            <span class="btn btn-outline pointer-events-none opacity-40" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
