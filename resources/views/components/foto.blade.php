@props(['user'])
@php $inisial = collect(preg_split('/\s+/', trim($user->nama)))->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode(''); @endphp
<span aria-hidden="true" {{ $attributes->class(['grid shrink-0 place-items-center overflow-hidden rounded-full bg-garis font-semibold text-midnight', 'size-10' => ! str_contains($attributes->get('class', ''), 'size-')]) }}>
    @if ($user->foto)<img src="{{ route('foto', ['user' => $user, 'v' => substr(md5($user->foto), 0, 8)]) }}" alt="" class="size-full object-cover">@else{{ $inisial }}@endif
</span>
