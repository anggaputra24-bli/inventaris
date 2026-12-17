<x-guest-layout>
    <h1 class="anim-fade-up anim-delay-2 text-3xl font-semibold text-brand-600">Masuk</h1>
    <p class="anim-fade-up anim-delay-3 mt-2 text-sm text-slate-500">Gunakan email dan password akun yang diberikan admin.</p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5" data-stagger="70">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <div class="relative">
                <x-icon name="mail" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <x-text-input id="email" class="pl-10" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nama@kantor.com" />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            {{--
                Tautan "Lupa password?" sengaja tidak ditampilkan.
                MAIL_MAILER=log, jadi email reset tidak pernah terkirim - pengguna
                hanya akan melihat pesan sukses palsu. Lagipula konsep aplikasi ini
                akun dibuat dan diserahkan oleh admin, jadi jalur resetnya memang
                lewat admin. Kalau nanti mail sungguhan sudah dikonfigurasi,
                tampilkan lagi blok di bawah ini.

                @if (Route::has('password.request'))
                    <a class="mb-1.5 text-xs font-medium text-brand-600 hover:underline" href="{{ route('password.request') }}">Lupa password?</a>
                @endif
            --}}
            <x-input-label for="password" value="Password" />
            <div class="relative">
                <x-icon name="lock" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <x-text-input id="password" class="pl-10" type="password" name="password" required autocomplete="current-password" placeholder="••••••••" />
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-slate-600">
            <input id="remember_me" type="checkbox" name="remember" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
            Ingat saya
        </label>

        <button type="submit" class="btn-primary w-full !rounded-full !py-3 shadow-lg shadow-brand-600/30">Masuk</button>
    </form>

    <p class="anim-fade-up anim-delay-4 mt-8 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-500">
        Belum punya akun atau lupa password? Akun dikelola oleh admin. Hubungi admin gudang
        untuk dibuatkan atau direset email &amp; password-nya.
    </p>
</x-guest-layout>
