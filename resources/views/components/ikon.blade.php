@props(['nama'])
@php
    // Ikon Lucide di resources/ikon, garis 1,8 dan ukuran bawaan 20 sesuai desain.
    static $simpanan = [];
    $simpanan[$nama] ??= preg_match('/<svg[^>]*>(.*)<\/svg>/s', file_get_contents(resource_path("ikon/{$nama}.svg")), $m) ? $m[1] : '';
@endphp
<svg {{ $attributes->class(['size-5' => ! str_contains($attributes->get('class', ''), 'size-'), 'shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $simpanan[$nama] !!}</svg>
