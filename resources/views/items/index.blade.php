<x-app-layout>
    <x-slot name="title">Barang</x-slot>
    <x-slot name="header">
        <x-page-header title="Daftar Barang" :icon="auth()->user()->isAdmin() ? 'plus' : null" :icon-href="auth()->user()->isAdmin() ? route('items.create') : null">
            <x-export-menu :route="route('reports.items')" :params="request()->only('q', 'category', 'low')" />
            <a href="{{ route('items.index', ['low' => 1]) }}" class="icon-btn" title="Stok menipis"><x-icon name="warning" /></a>
        </x-page-header>
    </x-slot>

    <form method="GET" class="flex flex-wrap items-end gap-3" data-stagger="55" data-loading-form data-live-search>
        <div class="min-w-[220px] grow">
            <span class="eyebrow">Cari</span>
            <div class="relative mt-1.5">
                <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input name="q" value="{{ request('q') }}" placeholder="Nama atau kode barang" class="field pl-10">
            </div>
        </div>
        <div>
            <span class="eyebrow">Kategori</span>
            <select name="category" class="field mt-1.5 pr-10">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex h-[42px] items-center gap-2 rounded-xl bg-slate-50 px-4 text-sm text-slate-600">
            <input type="checkbox" name="low" value="1" @checked(request()->boolean('low')) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
            Stok menipis
        </label>
        <button class="btn-primary">Terapkan</button>
        @if (request()->hasAny(['q', 'category', 'low']))
            <a href="{{ route('items.index') }}" class="btn-ghost">Reset</a>
        @endif
    </form>

    {{--
        data-search-results: potongan yang ditukar oleh live-search.js saat
        mengetik di kolom Cari. Jumlah, tabel, dan pagination ikut di dalamnya
        supaya ketiganya selalu sinkron.
    --}}
    <div data-search-results aria-live="polite">
    <h2 class="section-title mt-10" data-reveal>Semua Barang <span class="text-slate-400">(<span data-countup="{{ $items->total() }}">{{ $items->total() }}</span>)</span></h2>
    <div class="relative mt-4 overflow-x-auto" data-loading-target>
        <table class="data-table">
            <thead>
                <tr><th>Nama barang</th><th>Kategori</th><th class="hidden xl:table-cell">Lokasi</th><th class="!text-right">Stok</th><th></th></tr>
            </thead>
            <tbody data-stagger="30">
                @forelse ($items as $item)
                    @php $low = $item->stock <= $item->min_stock; @endphp
                    <tr>
                        <td>
                            <a href="{{ route('items.show', $item) }}" class="group flex items-center gap-3">
                                <span @class(['flex h-8 w-8 shrink-0 items-center justify-center rounded-lg', 'bg-red-50 text-red-500' => $low, 'bg-brand-50 text-brand-600' => ! $low])>
                                    <x-icon name="cube" class="h-4 w-4" />
                                </span>
                                <span>
                                    <span class="block font-medium text-slate-700 transition-colors group-hover:text-brand-600">{{ $item->name }}</span>
                                    <span class="block font-mono text-[11px] text-slate-400">{{ $item->code }}</span>
                                </span>
                            </a>
                        </td>
                        <td>{{ $item->category->name }}</td>
                        <td class="hidden xl:table-cell">{{ $item->location ?: '-' }}</td>
                        <td class="text-right whitespace-nowrap">
                            <span @class(['font-semibold', '!text-red-600 text-red-600' => $low, 'text-slate-700' => ! $low])>{{ $item->stock }} {{ $item->unit }}</span>
                            @if ($low)<span class="ms-1 rounded-full bg-red-50 px-2 py-0.5 text-[11px] text-red-600">menipis</span>@endif
                        </td>
                        <td class="whitespace-nowrap text-right">
                            <div class="inline-flex items-center gap-1 text-slate-400">
                                <a href="{{ route('items.show', $item) }}" class="rounded-lg p-1.5 transition hover:scale-110 hover:bg-white hover:text-brand-600" title="Detail"><x-icon name="eye" class="h-4 w-4" /></a>
                                @if (auth()->user()->isAdmin())
                                    <a href="{{ route('items.edit', $item) }}" class="rounded-lg p-1.5 transition hover:scale-110 hover:bg-white hover:text-brand-600" title="Edit"><x-icon name="pencil" class="h-4 w-4" /></a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-10 text-center text-slate-400">Tidak ada barang yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6" data-reveal>{{ $items->links() }}</div>
    </div>
</x-app-layout>
