@props(['terpilih' => 'diproses', 'kolom' => 'sm:grid-cols-4'])
<fieldset {{ $attributes }}>
    <legend class="mb-2.5 text-sm leading-4 font-semibold">Status laporan</legend>
    <div class="grid grid-cols-2 gap-2.5 {{ $kolom }}">
        @foreach (['menunggu', 'diproses', 'selesai', 'ditolak'] as $s)
            <label class="pilihan"><input type="radio" name="status" value="{{ $s }}" class="sr-only" @checked($s === $terpilih)><x-status :nilai="$s" class="!text-[15px]" /></label>
        @endforeach
    </div>
</fieldset>
