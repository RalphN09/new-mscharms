{{--
    The home page: the sections the admin keeps visible on /admin/home, in their chosen order
    (App\Support\HomePage). Each section is a partial in resources/views/home/sections/.
--}}
<x-layouts.storefront>
    @foreach ($sections as $section)
        @include('home.sections.'.str_replace('_', '-', $section['key']), [
            'section' => $section,
            'previous' => $loop->first ? null : $sections[$loop->index - 1]['key'],
        ])
    @endforeach
</x-layouts.storefront>
