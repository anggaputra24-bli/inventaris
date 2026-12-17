@php $self = $user->exists && $user->is(auth()->user()); @endphp

<x-app-layout>
    <x-slot name="title">{{ $user->exists ? 'Edit pengguna' : 'Tambah pengguna' }}</x-slot>
    <x-slot name="header">
        <x-page-header :title="$user->exists ? 'Edit Pengguna' : 'Tambah Pengguna'" />
    </x-slot>

    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="max-w-2xl">
        @csrf
        @if ($user->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2" data-stagger="55">
            <div>
                <x-input-label for="name" value="Nama lengkap" />
                <x-text-input id="name" name="name" :value="old('name', $user->name)" required autofocus />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="email" value="Email (untuk login)" />
                <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required placeholder="nama@kantor.com" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>
            <div class="sm:col-span-2">
                <x-input-label value="Peran" />
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach (['staf' => 'Lihat barang & catat barang masuk/keluar.', 'admin' => 'Semua akses: kelola barang, kategori, dan pengguna.'] as $role => $desc)
                        <label @class(['flex cursor-pointer gap-3 rounded-xl border p-4 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50', 'opacity-60 cursor-not-allowed' => $self])>
                            <input type="radio" name="role" value="{{ $role }}" @checked(old('role', $user->role) === $role) @disabled($self && $role === 'staf')
                                   class="mt-1 border-slate-300 text-brand-600 focus:ring-brand-500">
                            <span>
                                <span class="block text-sm font-semibold capitalize text-slate-700">{{ $role }}</span>
                                <span class="block text-xs text-slate-500">{{ $desc }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @if ($self)<p class="mt-2 text-xs text-slate-400">Kamu tidak bisa mengubah peranmu sendiri.</p>@endif
                <x-input-error :messages="$errors->get('role')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="password" :value="$user->exists ? 'Password baru (kosongkan jika tidak diubah)' : 'Password'" />
                <x-text-input id="password" name="password" type="password" autocomplete="new-password" :required="! $user->exists" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="password_confirmation" value="Ulangi password" />
                <x-text-input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" :required="! $user->exists" />
            </div>
        </div>

        <div class="mt-8 flex items-center gap-3 border-t border-slate-100 pt-6">
            <x-primary-button>Simpan akun</x-primary-button>
            <a href="{{ route('users.index') }}" class="btn-ghost">Batal</a>
        </div>
    </form>
</x-app-layout>
