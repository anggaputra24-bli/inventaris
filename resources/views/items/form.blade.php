<x-app-layout>
    <x-slot name="title">{{ $item->exists ? 'Edit barang' : 'Tambah barang' }}</x-slot>
    <x-slot name="header">
        <x-page-header :title="$item->exists ? 'Edit Barang' : 'Tambah Barang'" />
    </x-slot>

    <form method="POST" action="{{ $item->exists ? route('items.update', $item) : route('items.store') }}" class="max-w-3xl">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2" data-stagger="55">
            <div>
                <x-input-label for="code" value="Kode barang" />
                <x-text-input id="code" name="code" :value="old('code', $item->code)" required autofocus placeholder="BRG-009" />
                <x-input-error :messages="$errors->get('code')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="name" value="Nama barang" />
                <x-text-input id="name" name="name" :value="old('name', $item->name)" required />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="category_id" value="Kategori" />
                <select id="category_id" name="category_id" class="field" required>
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $item->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="unit" value="Satuan" />
                <x-text-input id="unit" name="unit" :value="old('unit', $item->unit)" required placeholder="pcs, box, rim, unit" list="unit-list" />
                <datalist id="unit-list">
                    @foreach (['pcs', 'box', 'rim', 'unit', 'botol', 'pack', 'lusin', 'kg', 'liter'] as $u)
                        <option value="{{ $u }}">
                    @endforeach
                </datalist>
                <x-input-error :messages="$errors->get('unit')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="min_stock" value="Stok minimum (batas peringatan)" />
                <x-text-input id="min_stock" name="min_stock" type="number" min="0" :value="old('min_stock', $item->min_stock ?? 0)" required />
                <x-input-error :messages="$errors->get('min_stock')" class="mt-2" />
            </div>
            @if ($item->exists)
                <div>
                    <x-input-label value="Stok saat ini" />
                    <div class="rounded-xl bg-brand-50 px-4 py-2.5 text-sm font-semibold text-brand-700">{{ $item->stock }} {{ $item->unit }}</div>
                    <p class="mt-1.5 text-xs text-slate-400">Stok hanya berubah lewat transaksi barang masuk/keluar.</p>
                </div>
            @else
                <div>
                    <x-input-label for="initial_stock" value="Stok awal" />
                    <x-text-input id="initial_stock" name="initial_stock" type="number" min="0" :value="old('initial_stock', 0)" />
                    <p class="mt-1.5 text-xs text-slate-400">Dicatat otomatis sebagai transaksi masuk "Stok awal".</p>
                    <x-input-error :messages="$errors->get('initial_stock')" class="mt-2" />
                </div>
            @endif
            <div class="sm:col-span-2">
                <x-input-label for="location" value="Lokasi penyimpanan (opsional)" />
                <x-text-input id="location" name="location" :value="old('location', $item->location)" placeholder="mis. Rak A1" />
                <x-input-error :messages="$errors->get('location')" class="mt-2" />
            </div>
            <div class="sm:col-span-2">
                <x-input-label for="description" value="Keterangan (opsional)" />
                <textarea id="description" name="description" rows="3" class="field">{{ old('description', $item->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-2" />
            </div>
        </div>

        <div class="anim-fade-up anim-delay-4 mt-8 flex items-center gap-3 border-t border-slate-100 pt-6">
            <x-primary-button>Simpan barang</x-primary-button>
            <a href="{{ $item->exists ? route('items.show', $item) : route('items.index') }}" class="btn-ghost">Batal</a>
        </div>
    </form>
</x-app-layout>
