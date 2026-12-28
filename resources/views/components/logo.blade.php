@props(['bingkai' => null, 'ukuran' => 48])
{{-- bingkai: tebal bidang putih di sekeliling logo (px) --}}
<img src="{{ asset('images/logo-pu.svg') }}" alt="Logo Kementerian PU" width="{{ $ukuran }}" height="{{ $ukuran }}"
    {{ $attributes->class(['shrink-0', 'box-content rounded-kecil bg-white' => $bingkai]) }} @if ($bingkai) style="padding: {{ $bingkai }}px" @endif>
