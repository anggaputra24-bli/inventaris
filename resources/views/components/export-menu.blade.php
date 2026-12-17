@props(['route', 'params' => []])

{{--
    Tombol export. Filter yang sedang aktif diteruskan apa adanya lewat query
    string, jadi yang terunduh persis sama dengan yang sedang dilihat di layar.
--}}
<x-dropdown align="right" width="56">
    <x-slot name="trigger">
        <button type="button" class="btn-ghost" title="Unduh laporan">
            <x-icon name="download" class="h-4 w-4" /> Export
            <x-icon name="chevron-down" class="h-3.5 w-3.5 opacity-60" />
        </button>
    </x-slot>

    <x-slot name="content">
        <div class="px-4 pb-2 pt-3">
            <span class="eyebrow !text-[10px]">Unduh sesuai filter</span>
        </div>
        <x-dropdown-link :href="$route.'?'.http_build_query($params + ['format' => 'csv'])">
            <span class="flex items-center gap-2.5">
                <x-icon name="sheet" class="h-4 w-4 text-emerald-600" />
                <span>Excel <span class="text-xs text-slate-400">(.csv)</span></span>
            </span>
        </x-dropdown-link>
        <x-dropdown-link :href="$route.'?'.http_build_query($params + ['format' => 'pdf'])">
            <span class="flex items-center gap-2.5">
                <x-icon name="document" class="h-4 w-4 text-red-500" />
                <span>PDF</span>
            </span>
        </x-dropdown-link>
    </x-slot>
</x-dropdown>
