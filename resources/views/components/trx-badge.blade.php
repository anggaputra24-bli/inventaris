@props(['type'])

@if ($type === 'in')
    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Masuk
    </span>
@else
    <span class="inline-flex items-center gap-1 rounded-full bg-orange-50 px-2.5 py-1 text-xs font-medium text-orange-700">
        <span class="h-1.5 w-1.5 rounded-full bg-orange-500"></span>Keluar
    </span>
@endif
