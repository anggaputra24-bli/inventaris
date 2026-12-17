@props(['name', 'size' => 'md'])

@php
    $palette = ['bg-brand-500', 'bg-emerald-500', 'bg-amber-500', 'bg-rose-500', 'bg-violet-500', 'bg-cyan-500', 'bg-orange-500'];
    $color = $palette[crc32($name) % count($palette)];
    $initials = collect(preg_split('/\s+/', trim($name)))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $sizes = ['sm' => 'h-7 w-7 text-[10px]', 'md' => 'h-9 w-9 text-xs', 'lg' => 'h-11 w-11 text-sm'];
@endphp

<span title="{{ $name }}" {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center justify-center rounded-full font-semibold text-white ring-2 ring-white {$color} {$sizes[$size]}"]) }}>
    {{ $initials }}
</span>
