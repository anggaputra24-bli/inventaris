<x-app-layout>
    <x-slot name="title">Kategori</x-slot>
    <x-slot name="header">
        <x-page-header title="Kategori" icon="folder-plus" :icon-href="route('categories.create')" />
    </x-slot>

    {{-- Stagger: kartu kategori muncul berurutan saat halaman dibuka. --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4" data-stagger="70">
        @forelse ($categories as $category)
            <div class="card-lift relative pt-3">
                <span class="absolute left-0 top-0 h-6 w-[45%] rounded-t-2xl bg-slate-100 transition-colors [clip-path:polygon(0_0,82%_0,100%_100%,0_100%)]"></span>
                <div class="relative flex min-h-[9rem] flex-col rounded-2xl rounded-tl-none bg-slate-100 p-5 transition-colors">
                    <div class="flex items-start justify-between gap-2">
                        <span class="eyebrow !text-[10px]">{{ $category->items_count }} barang</span>
                        <div class="flex gap-1 text-slate-400">
                            <a href="{{ route('categories.edit', $category) }}" class="rounded-lg p-1.5 transition hover:scale-110 hover:bg-white hover:text-brand-600" title="Edit"><x-icon name="pencil" class="h-4 w-4" /></a>
                            <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori {{ $category->name }}?')">
                                @csrf @method('DELETE')
                                <button class="rounded-lg p-1.5 transition hover:scale-110 hover:bg-white hover:text-red-600" title="Hapus"><x-icon name="trash" class="h-4 w-4" /></button>
                            </form>
                        </div>
                    </div>
                    <p class="mt-1 line-clamp-2 text-xs text-slate-400">{{ $category->description }}</p>
                    <div class="mt-auto pt-4">
                        <span class="eyebrow !text-[10px]">Kategori</span>
                        <a href="{{ route('items.index', ['category' => $category->id]) }}" class="block text-sm font-semibold text-brand-600 transition hover:underline">{{ $category->name }}</a>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-slate-400">Belum ada kategori.</p>
        @endforelse
    </div>
    <div class="mt-6" data-reveal>{{ $categories->links() }}</div>
</x-app-layout>
