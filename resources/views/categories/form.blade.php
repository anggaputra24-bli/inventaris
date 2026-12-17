<x-app-layout>
    <x-slot name="title">{{ $category->exists ? 'Edit kategori' : 'Tambah kategori' }}</x-slot>
    <x-slot name="header">
        <x-page-header :title="$category->exists ? 'Edit Kategori' : 'Tambah Kategori'" />
    </x-slot>

    <form method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}" class="max-w-xl space-y-5" data-stagger="60">
        @csrf
        @if ($category->exists) @method('PUT') @endif

        <div>
            <x-input-label for="name" value="Nama kategori" />
            <x-text-input id="name" name="name" :value="old('name', $category->name)" required autofocus />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="description" value="Keterangan (opsional)" />
            <textarea id="description" name="description" rows="3" class="field">{{ old('description', $category->description) }}</textarea>
            <x-input-error :messages="$errors->get('description')" class="mt-2" />
        </div>

        <div class="flex items-center gap-3 border-t border-slate-100 pt-6">
            <x-primary-button>Simpan kategori</x-primary-button>
            <a href="{{ route('categories.index') }}" class="btn-ghost">Batal</a>
        </div>
    </form>
</x-app-layout>
