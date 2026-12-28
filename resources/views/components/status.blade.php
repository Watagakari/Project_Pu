@props(['nilai', 'besar' => false])
@php
    $warna = ['menunggu' => 'bg-sun', 'diproses' => 'bg-sky', 'selesai' => 'bg-ocean', 'ditolak' => 'bg-black'];
@endphp
<span {{ $attributes->class(['inline-flex items-center gap-2 font-medium', $besar ? 'text-[15px] font-semibold' : 'text-sm']) }}><i class="size-3 shrink-0 rounded-[1px] {{ $warna[$nilai] }}"></i>{{ ucfirst($nilai) }}</span>
