<x-app-layout>
    <x-slot name="title">Pengguna</x-slot>
    <x-slot name="header">
        <x-page-header title="Pengguna" icon="plus" :icon-href="route('users.create')" />
    </x-slot>

    <p class="anim-fade-up anim-delay-2 max-w-2xl text-sm text-slate-500">
        Setiap orang punya akun dan email sendiri untuk login. <span class="font-medium text-slate-700">Admin</span> bisa mengelola semua data;
        <span class="font-medium text-slate-700">staf</span> bisa melihat barang dan mencatat barang masuk/keluar.
    </p>

    <h2 class="section-title mt-10" data-reveal>Semua Akun <span class="text-slate-400">(<span data-countup="{{ $users->total() }}">{{ $users->total() }}</span>)</span></h2>
    <div class="relative mt-4 overflow-x-auto" data-loading-target>
        <table class="data-table">
            <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th class="!text-right">Transaksi dicatat</th><th></th></tr></thead>
            <tbody data-stagger="35">
                @foreach ($users as $user)
                    <tr>
                        <td>
                            <span class="flex items-center gap-3 font-medium text-slate-700">
                                <x-avatar :name="$user->name" />
                                {{ $user->name }}
                                @if ($user->is(auth()->user()))<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-500">kamu</span>@endif
                            </span>
                        </td>
                        <td>{{ $user->email }}</td>
                        <td>
                            <span @class(['rounded-full px-2.5 py-1 text-xs font-medium capitalize', 'bg-brand-50 text-brand-700' => $user->isAdmin(), 'bg-slate-100 text-slate-600' => ! $user->isAdmin()])>{{ $user->role }}</span>
                        </td>
                        <td class="text-right">{{ $user->stock_transactions_count }}</td>
                        <td class="whitespace-nowrap text-right">
                            <div class="inline-flex items-center gap-1 text-slate-400">
                                <a href="{{ route('users.edit', $user) }}" class="rounded-lg p-1.5 transition hover:scale-110 hover:bg-white hover:text-brand-600" title="Edit"><x-icon name="pencil" class="h-4 w-4" /></a>
                                @unless ($user->is(auth()->user()))
                                    <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Hapus akun {{ $user->name }}?')">
                                        @csrf @method('DELETE')
                                        <button class="rounded-lg p-1.5 transition hover:scale-110 hover:bg-white hover:text-red-600" title="Hapus"><x-icon name="trash" class="h-4 w-4" /></button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-6" data-reveal>{{ $users->links() }}</div>
</x-app-layout>
