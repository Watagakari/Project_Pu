@props(['nama', 'pilihan', 'terpilih'])
<div {{ $attributes->class('grid auto-cols-fr grid-flow-col') }} role="radiogroup">
    @foreach ($pilihan as $kunci => $teks)
        <label class="-ml-px grid h-[46px] place-items-center border border-ocean bg-white font-semibold text-ocean first:ml-0 has-checked:bg-ocean has-checked:text-white has-focus-visible:z-1 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-sky">
            <input type="radio" name="{{ $nama }}" value="{{ $kunci }}" @checked($kunci === $terpilih) class="sr-only">{{ $teks }}
        </label>
    @endforeach
</div>
