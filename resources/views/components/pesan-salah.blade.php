@props(['isi' => null])
<p {{ $attributes->class('mt-[7px] flex items-center gap-1.5 text-sm font-medium text-black') }} data-salah role="alert" @if (! $isi) hidden @endif>
    <x-ikon nama="circle-alert" class="size-[17px]" /><span>{{ $isi }}</span>
</p>
