<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Masuk · {{ config('app.name', 'Inventaris') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <script>
            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                document.documentElement.classList.add('js-anim');
            }
        </script>
    </head>
    <body class="font-sans antialiased text-slate-700 bg-brand-700">
        <div class="anim-fade-in pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -left-24 top-1/3 h-96 w-96 rotate-45 rounded-[4rem] bg-white/[0.04]"></div>
            <div class="absolute -right-20 -top-24 h-[28rem] w-[28rem] rotate-12 rounded-[5rem] bg-white/[0.05]"></div>
            <div class="absolute bottom-[-8rem] right-1/4 h-80 w-80 -rotate-12 rounded-[4rem] bg-white/[0.04]"></div>
        </div>

        <div class="relative flex min-h-screen items-center justify-center p-4 sm:p-8">
            <div class="anim-fade-scale grid w-full max-w-5xl overflow-hidden rounded-[2rem] bg-white shadow-2xl shadow-brand-900/40 md:grid-cols-[1fr_1.1fr]">

                {{-- Panel biru kiri, mengikuti sidebar di desain --}}
                <div class="relative hidden flex-col bg-white md:flex">
                    <div class="flex items-center gap-3 px-10 pt-9">
                        <x-application-logo class="h-9 w-9 text-brand-600" />
                        <span class="text-xl font-semibold text-brand-600">Inventaris</span>
                    </div>

                    <div class="mt-8 flex flex-1 flex-col rounded-tr-[3.5rem] bg-brand-600 px-10 pb-10 pt-12 text-white">
                        <h2 class="text-2xl font-semibold leading-snug">Kelola stok barang<br>jadi lebih rapi.</h2>
                        <p class="mt-3 text-sm text-white/75">Catat barang masuk & keluar, pantau stok menipis, dan lihat riwayatnya kapan saja.</p>

                        {{-- Ilustrasi kartu "folder" mini --}}
                        <div class="mt-10 grid grid-cols-2 gap-4" data-stagger="90">
                            <div class="relative pt-2.5">
                                <span class="absolute left-0 top-0 h-5 w-1/2 rounded-t-xl bg-white [clip-path:polygon(0_0,80%_0,100%_100%,0_100%)]"></span>
                                <div class="relative rounded-xl rounded-tl-none bg-white p-4 text-slate-700 shadow-lg">
                                    <span class="text-[9px] font-semibold uppercase tracking-[0.14em] text-slate-400">Stok aman</span>
                                    <div class="mt-2 flex -space-x-2">
                                        <x-avatar name="Kertas HVS" size="sm" /><x-avatar name="Pulpen Hitam" size="sm" /><x-avatar name="Mouse Wireless" size="sm" />
                                    </div>
                                    <div class="mt-3 text-xs font-semibold text-brand-600">ATK</div>
                                </div>
                            </div>
                            <div class="relative pt-2.5">
                                <span class="absolute left-0 top-0 h-5 w-1/2 rounded-t-xl bg-white/15 [clip-path:polygon(0_0,80%_0,100%_100%,0_100%)]"></span>
                                <div class="relative rounded-xl rounded-tl-none bg-white/15 p-4">
                                    <span class="text-[9px] font-semibold uppercase tracking-[0.14em] text-white/70">Stok menipis</span>
                                    <div class="mt-2 flex -space-x-2">
                                        <x-avatar name="Tinta Printer" size="sm" class="ring-brand-500" /><x-avatar name="Tisu Gulung" size="sm" class="ring-brand-500" />
                                    </div>
                                    <div class="mt-3 text-xs font-semibold">Kebersihan</div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-auto pt-10">
                            <div class="flex items-center gap-3">
                                <span class="text-[10px] font-semibold uppercase tracking-[0.16em] text-white/70">Ringkasan Stok</span>
                                <span class="h-px flex-1 bg-white/25"></span>
                            </div>
                            <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-white/25"><div class="bar-fill h-1.5 rounded-full bg-white" style="width:75%" data-bar="75"></div></div>
                            <div class="mt-1.5 text-[11px] text-white/70">Semua data stok tersimpan di satu tempat</div>
                        </div>
                    </div>
                </div>

                {{-- Form --}}
                <div class="anim-fade-up anim-delay-2 flex flex-col justify-center px-6 py-10 sm:px-14 sm:py-14">
                    <div class="mb-8 flex items-center gap-3 md:hidden">
                        <x-application-logo class="h-9 w-9 text-brand-600" />
                        <span class="text-xl font-semibold text-brand-600">Inventaris</span>
                    </div>
                    {{ $slot }}
                </div>
            </div>
        </div>
    </body>
</html>
