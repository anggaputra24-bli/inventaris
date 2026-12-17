<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'Inventaris') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        {{-- Menandai bahwa JS aktif DAN pengguna tidak meminta Reduce Motion.
             State awal animasi (opacity 0) hanya berlaku di bawah kelas ini, jadi
             tanpa JS atau dengan Reduce Motion konten langsung tampil penuh. --}}
        <script>
            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                document.documentElement.classList.add('js-anim');
            }
        </script>
    </head>
    @php
        $user = Auth::user();
        $nav = [
            ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home'],
            ['route' => 'items.index', 'match' => 'items.*', 'label' => 'Barang', 'icon' => 'cube'],
            ['route' => 'transactions.index', 'match' => 'transactions.*', 'label' => 'Transaksi', 'icon' => 'arrows'],
        ];
        if ($user->isAdmin()) {
            $nav[] = ['route' => 'categories.index', 'match' => 'categories.*', 'label' => 'Kategori', 'icon' => 'folder'];
            $nav[] = ['route' => 'users.index', 'match' => 'users.*', 'label' => 'Pengguna', 'icon' => 'users'];
        }
        $nav[] = ['route' => 'profile.edit', 'match' => 'profile.*', 'label' => 'Profil Saya', 'icon' => 'user'];
        $safePct = $stockSummary['total'] ? round($stockSummary['safe'] / $stockSummary['total'] * 100) : 0;
        $lowPct = $stockSummary['total'] ? round($stockSummary['low'] / $stockSummary['total'] * 100) : 0;
    @endphp
    <body class="font-sans antialiased text-slate-700 bg-brand-700">
        {{-- Ornamen segitiga samar di latar, seperti desain referensi --}}
        <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -left-24 top-1/3 h-96 w-96 rotate-45 rounded-[4rem] bg-white/[0.04]"></div>
            <div class="absolute -right-20 -top-24 h-[28rem] w-[28rem] rotate-12 rounded-[5rem] bg-white/[0.05]"></div>
            <div class="absolute bottom-[-8rem] right-1/4 h-80 w-80 -rotate-12 rounded-[4rem] bg-white/[0.04]"></div>
        </div>

        <div x-data="{ sidebar: false }" class="relative mx-auto max-w-[1440px] p-0 sm:p-5 lg:p-8">
            <div class="page-enter flex min-h-screen sm:min-h-[calc(100vh-2.5rem)] lg:min-h-[calc(100vh-4rem)] flex-col overflow-hidden bg-white sm:rounded-[2rem] shadow-2xl shadow-brand-900/40">

                {{-- ===== Topbar ===== --}}
                <header class="flex items-center gap-4 px-5 py-5 lg:px-0 lg:py-6">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 lg:w-[250px] lg:shrink-0 lg:px-8">
                        <x-application-logo class="h-9 w-9 text-brand-600" />
                        <span class="text-xl font-semibold text-brand-600">Inventaris</span>
                    </a>

                    {{--
                        Pintasan cari barang dari halaman mana pun. Di Daftar
                        Barang sendiri ia sengaja disembunyikan: di sana sudah
                        ada kolom Cari pada baris filter yang tujuannya sama
                        persis (items.index, parameter q), jadi menampilkan
                        keduanya hanya menduplikasi kontrol yang sama.

                        Logo tetap di kiri dan ikon kanan tetap dipaksa ke kanan
                        oleh ms-auto, jadi tidak ada elemen lain yang bergeser.
                    --}}
                    @unless (request()->routeIs('items.index'))
                        <form method="GET" action="{{ route('items.index') }}" class="hidden md:block flex-1 max-w-md lg:ms-10">
                            <label class="relative block">
                                <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                <input type="search" name="q" placeholder="Cari barang..."
                                       class="w-full rounded-full border-0 bg-slate-100 py-2.5 pl-11 pr-4 text-sm placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-brand-500">
                            </label>
                        </form>
                    @endunless

                    <div class="ms-auto flex items-center gap-2 sm:gap-4 lg:pe-8">
                        <a href="{{ route('items.index', ['low' => 1]) }}" class="relative rounded-full p-2 text-slate-400 transition hover:-translate-y-0.5 hover:bg-slate-100 hover:text-brand-600" title="Stok menipis">
                            <x-icon name="bell" class="h-5 w-5" />
                            @if ($stockSummary['low'])
                                <span class="anim-fade-scale anim-delay-3 absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-semibold text-white">{{ $stockSummary['low'] }}</span>
                            @endif
                        </a>
                        <a href="{{ route('profile.edit') }}" class="hidden sm:inline-flex rounded-full p-2 text-slate-400 transition hover:-translate-y-0.5 hover:bg-slate-100 hover:text-brand-600" title="Pengaturan profil">
                            <x-icon name="cog" class="h-5 w-5" />
                        </a>

                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button class="flex items-center gap-3 rounded-full ps-2 text-sm text-slate-500 transition hover:text-slate-700">
                                    <span class="hidden sm:block text-right leading-tight">
                                        <span class="block">{{ $user->name }}</span>
                                        <span class="block text-[11px] capitalize text-slate-400">{{ $user->role }}</span>
                                    </span>
                                    <x-avatar :name="$user->name" size="lg" class="!bg-brand-600 ring-brand-100" />
                                </button>
                            </x-slot>
                            <x-slot name="content">
                                <x-dropdown-link :href="route('profile.edit')">Profil Saya</x-dropdown-link>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Keluar</x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>

                        <button @click="sidebar = !sidebar" class="lg:hidden rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 active:scale-95" aria-label="Menu">
                            <x-icon name="menu" class="h-6 w-6" />
                        </button>
                    </div>
                </header>

                <div class="relative flex flex-1">
                    {{-- ===== Sidebar ===== --}}
                    <div x-show="sidebar" x-cloak @click="sidebar = false"
                         x-transition:enter="transition ease-out duration-[260ms]"
                         x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                         x-transition:leave="transition ease-in duration-[180ms]"
                         x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                         class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden"></div>
                    <aside :class="sidebar ? 'translate-x-0' : '-translate-x-full'"
                           class="fixed inset-y-0 left-0 z-40 flex w-[260px] flex-col bg-brand-600 px-7 pb-8 pt-10 text-white transition-transform
                                  lg:static lg:z-auto lg:w-[250px] lg:shrink-0 lg:translate-x-0 lg:rounded-tr-[3.5rem]">
                        <a href="{{ route('transactions.create') }}"
                           class="mb-10 flex items-center justify-center gap-2 rounded-full bg-white px-5 py-3 text-sm font-medium text-brand-600 shadow-lg shadow-brand-900/20 transition hover:-translate-y-0.5 hover:bg-brand-50 hover:shadow-xl hover:shadow-brand-900/25 active:translate-y-0 active:scale-[0.98]">
                            <x-icon name="plus" class="h-4 w-4" /> Catat Transaksi
                        </a>

                        <nav class="space-y-1" data-stagger="40">
                            @foreach ($nav as $link)
                                @php $active = request()->routeIs($link['match']); @endphp
                                <a href="{{ route($link['route']) }}"
                                   @if ($active) aria-current="page" @endif
                                   data-loading-link
                                   @class([
                                       'nav-link',
                                       'is-active bg-white/15 font-semibold text-white' => $active,
                                       'text-white/75 hover:bg-white/10 hover:text-white' => ! $active,
                                   ])>
                                    <x-icon :name="$link['icon']" class="nav-icon h-5 w-5" />
                                    {{ $link['label'] }}
                                </a>
                            @endforeach
                        </nav>

                        <div class="mt-auto pt-12">
                            <div class="mb-5 flex items-center gap-3">
                                <span class="text-[11px] font-semibold uppercase tracking-[0.16em] text-white/70">Ringkasan Stok</span>
                                <span class="h-px flex-1 bg-white/25"></span>
                            </div>

                            <div class="space-y-5 text-sm">
                                <div class="anim-fade-up anim-delay-2">
                                    <div class="flex items-center gap-3 font-medium"><x-icon name="cube" class="h-5 w-5" /> Stok aman</div>
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white/25">
                                        <div class="bar-fill h-1.5 rounded-full bg-white" style="width: {{ $safePct }}%" data-bar="{{ $safePct }}"></div>
                                    </div>
                                    <div class="mt-1.5 text-[11px] text-white/70">
                                        <span data-countup="{{ $stockSummary['safe'] }}">{{ $stockSummary['safe'] }}</span> dari {{ $stockSummary['total'] }} barang
                                    </div>
                                </div>
                                <a href="{{ route('items.index', ['low' => 1]) }}" class="anim-fade-up anim-delay-3 block transition hover:opacity-80">
                                    <div class="flex items-center gap-3 font-medium"><x-icon name="warning" class="h-5 w-5" /> Stok menipis</div>
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white/25">
                                        <div class="bar-fill h-1.5 rounded-full bg-amber-300" style="width: {{ $lowPct }}%" data-bar="{{ $lowPct }}"></div>
                                    </div>
                                    <div class="mt-1.5 text-[11px] text-white/70">
                                        <span data-countup="{{ $stockSummary['low'] }}">{{ $stockSummary['low'] }}</span> dari {{ $stockSummary['total'] }} barang
                                    </div>
                                </a>
                            </div>

                            <form method="POST" action="{{ route('logout') }}" class="mt-8">
                                @csrf
                                <button class="flex items-center gap-2 text-sm font-medium text-white/90 transition hover:text-white">
                                    Keluar <x-icon name="logout" class="h-4 w-4" />
                                </button>
                            </form>
                        </div>
                    </aside>

                    {{-- ===== Konten ===== --}}
                    <main class="min-w-0 flex-1 px-5 pb-10 pt-4 sm:px-8 lg:px-10 lg:pt-8">
                        @isset($header)
                            {{ $header }}
                        @endisset

                        @if (session('success') || session('error'))
                            <div role="status" @class(['anim-fade-up',
                                'mt-6 flex items-start gap-3 rounded-xl px-4 py-3 text-sm',
                                'bg-emerald-50 text-emerald-800' => session('success'),
                                'bg-red-50 text-red-700' => session('error'),
                            ])>
                                <x-icon :name="session('success') ? 'info' : 'warning'" class="mt-0.5 h-4 w-4 shrink-0" />
                                {{ session('success') ?? session('error') }}
                            </div>
                        @endif

                        <div class="mt-7">
                            {{ $slot }}
                        </div>
                    </main>
                </div>
            </div>
        </div>
    </body>
</html>
