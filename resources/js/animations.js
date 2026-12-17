/**
 * Animasi UI/UX — vanilla JS, tanpa dependency tambahan.
 *
 * Empat hal yang ditangani di sini:
 *   1. Scroll Reveal + Stagger  — elemen muncul saat masuk viewport
 *   2. Count Up                 — angka statistik berhitung naik
 *   3. Progress bar             — lebar bar terisi halus
 *   4. Skeleton Loading         — muncul hanya kalau navigasi memang lambat
 *
 * Semua fitur mati total kalau pengguna mengaktifkan Reduce Motion.
 */

const REDUCED = window.matchMedia('(prefers-reduced-motion: reduce)');

/** Easing untuk animasi berbasis rAF — selaras dengan --ease-soft di CSS. */
const easeOutCubic = (t) => 1 - Math.pow(1 - t, 3);

/* ------------------------------------------------------------------ *
 * 1. SCROLL REVEAL + STAGGER
 * ------------------------------------------------------------------ */

/**
 * Elemen ber-atribut [data-reveal] mulai transparan lalu naik perlahan saat
 * masuk viewport. Induk ber-atribut [data-stagger] membagikan delay bertingkat
 * ke anak-anaknya, sehingga daftar/kartu muncul berurutan, bukan serentak.
 */
function initReveal() {
    // Bagikan delay bertingkat ke anak-anak dari setiap grup stagger.
    document.querySelectorAll('[data-stagger]').forEach((group) => {
        const step = Number(group.dataset.stagger) || 45;
        const max = Number(group.dataset.staggerMax) || 8; // batasi supaya item ke-40 tidak menunggu lama

        // Lewati elemen yang tidak terlihat (input hidden dari @csrf/@method, script,
        // template) supaya tidak menghabiskan jatah delay dan membuat item pertama
        // yang terlihat justru tertunda.
        const visible = Array.from(group.children).filter(
            (el) => !el.matches('input[type="hidden"], script, template, style, link'),
        );

        visible.forEach((child, i) => {
            if (!child.hasAttribute('data-reveal')) child.setAttribute('data-reveal', '');
            child.style.setProperty('--reveal-delay', `${Math.min(i, max) * step}ms`);
        });
    });

    const targets = document.querySelectorAll('[data-reveal]');
    if (!targets.length) return;

    // Fallback: tanpa IntersectionObserver, tampilkan semuanya langsung.
    if (!('IntersectionObserver' in window)) {
        targets.forEach((el) => el.classList.add('is-revealed'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target); // sekali muncul, selesai — tidak animasi ulang
            });
        },
        {
            // Mulai sedikit sebelum elemen benar-benar terlihat, supaya terasa
            // sudah siap saat sampai di mata, bukan baru mulai bergerak.
            rootMargin: '0px 0px -8% 0px',
            threshold: 0.08,
        },
    );

    targets.forEach((el) => {
        // Elemen berukuran nol (mis. pembungkus pagination yang kosong karena
        // datanya cuma satu halaman) tidak pernah "berpotongan" dengan viewport,
        // sehingga observer tak pernah terpicu dan elemen itu tersangkut di
        // opacity 0 selamanya. Tidak ada yang perlu dianimasikan di sana, jadi
        // langsung tampilkan.
        // Pakai OR, bukan AND: pembungkus pagination yang kosong tetap selebar
        // kontainernya, yang nol hanya tingginya.
        if (el.offsetWidth === 0 || el.offsetHeight === 0) {
            el.classList.add('is-revealed');
            return;
        }
        observer.observe(el);
    });
}

/* ------------------------------------------------------------------ *
 * 2. COUNT UP
 * ------------------------------------------------------------------ */

/**
 * <span data-countup="128">128</span> akan berhitung 0 -> 128 saat terlihat.
 * Nilai akhir tetap ada di dalam HTML, jadi pembaca layar dan pengguna tanpa JS
 * tetap membaca angka yang benar.
 */
function countUp(el) {
    const target = Number(el.dataset.countup);
    if (!Number.isFinite(target)) return;

    const duration = Number(el.dataset.countupDuration) || 900;
    const suffix = el.dataset.countupSuffix || '';
    const start = performance.now();

    // Angka kecil tidak perlu dianimasi — 3 lompatan terlihat seperti kedipan.
    if (target <= 2) {
        el.textContent = target + suffix;
        return;
    }

    const tick = (now) => {
        const progress = Math.min((now - start) / duration, 1);
        const value = Math.round(easeOutCubic(progress) * target);
        el.textContent = value.toLocaleString('id-ID') + suffix;
        if (progress < 1) requestAnimationFrame(tick);
    };

    el.textContent = '0' + suffix;
    requestAnimationFrame(tick);
}

function initCountUp() {
    const targets = document.querySelectorAll('[data-countup]');
    if (!targets.length || !('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                countUp(entry.target);
                observer.unobserve(entry.target);
            });
        },
        { threshold: 0.4 },
    );

    targets.forEach((el) => observer.observe(el));
}

/* ------------------------------------------------------------------ *
 * 3. PROGRESS BAR
 * ------------------------------------------------------------------ */

/**
 * <div class="bar-fill" data-bar="72"> akan terisi dari 0% ke 72%.
 * Lebar akhir ditulis di style inline oleh Blade, jadi tanpa JS bar tetap benar.
 */
function initBars() {
    const bars = document.querySelectorAll('[data-bar]');
    if (!bars.length) return;

    const fill = (el) => {
        const pct = Number(el.dataset.bar) || 0;
        el.style.width = '0%';
        // Dua rAF: pastikan browser sempat melukis lebar 0% dulu, baru transisi jalan.
        requestAnimationFrame(() => requestAnimationFrame(() => {
            el.style.width = pct + '%';
        }));
    };

    // Jaring pengaman: kalau setelah 3 detik sebuah bar belum pernah teramati
    // (mis. tersembunyi di balik menu mobile yang belum dibuka), paksa ke nilai
    // akhirnya supaya tidak ada bar yang tertinggal kosong selamanya.
    const safety = (el) => setTimeout(() => {
        if (el.dataset.barDone !== '1') el.style.width = (Number(el.dataset.bar) || 0) + '%';
    }, 3000);

    if (!('IntersectionObserver' in window)) {
        bars.forEach(fill);
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.dataset.barDone = '1';
                fill(entry.target);
                observer.unobserve(entry.target);
            });
        },
        { threshold: 0.3 },
    );

    bars.forEach((el) => {
        observer.observe(el);
        safety(el);
    });
}

/* ------------------------------------------------------------------ *
 * 4. SKELETON LOADING
 * ------------------------------------------------------------------ */

/**
 * Aplikasi ini server-rendered: filter, pagination, dan menu memicu muat ulang
 * halaman penuh. Jadi skeleton dipasang di sela navigasi itu.
 *
 * Kuncinya ada di DELAY. Di jaringan cepat halaman ganti dalam ~40ms; skeleton
 * yang langsung muncul hanya akan berkedip dan justru mengganggu. Maka skeleton
 * baru ditampilkan kalau navigasi belum selesai setelah 280ms.
 */
const SKELETON_DELAY = 280;
let skeletonTimer = null;

function buildSkeleton(rows) {
    const overlay = document.createElement('div');
    overlay.className = 'skeleton-overlay';
    overlay.setAttribute('aria-hidden', 'true');

    for (let i = 0; i < rows; i++) {
        const row = document.createElement('div');
        row.className = 'flex items-center gap-4 px-4 py-3.5';
        row.innerHTML =
            '<div class="skeleton-circle h-8 w-8 shrink-0"></div>' +
            '<div class="skeleton-line" style="max-width:38%"></div>' +
            '<div class="skeleton-line" style="max-width:18%"></div>' +
            '<div class="skeleton-line ms-auto" style="max-width:12%"></div>';
        // Shimmer tiap baris digeser sedikit supaya tidak berdenyut serempak.
        row.querySelectorAll('.skeleton, .skeleton-circle, .skeleton-line').forEach((s) => {
            s.style.animationDelay = `${i * 90}ms`;
        });
        overlay.appendChild(row);
    }

    return overlay;
}

function showSkeleton() {
    document.querySelectorAll('[data-loading-target]').forEach((target) => {
        if (target.querySelector('.skeleton-overlay')) return;

        const rows = Math.max(3, Math.min(8, Math.round(target.offsetHeight / 56) || 5));
        // Overlay butuh induk yang position:relative untuk menempel pas.
        if (getComputedStyle(target).position === 'static') {
            target.style.position = 'relative';
        }
        target.setAttribute('aria-busy', 'true');
        target.appendChild(buildSkeleton(rows));
    });
}

function clearSkeleton() {
    clearTimeout(skeletonTimer);
    document.querySelectorAll('.skeleton-overlay').forEach((el) => el.remove());
    document.querySelectorAll('[aria-busy="true"]').forEach((el) => el.removeAttribute('aria-busy'));
}

function scheduleSkeleton() {
    clearTimeout(skeletonTimer);
    skeletonTimer = setTimeout(showSkeleton, SKELETON_DELAY);
}

function initSkeleton() {
    if (!document.querySelector('[data-loading-target]')) return;

    // Submit form filter (GET) -> hasilnya mengganti isi tabel.
    document.querySelectorAll('form[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', scheduleSkeleton);
    });

    // Klik link pagination.
    document.addEventListener('click', (e) => {
        const link = e.target.closest('nav[role="navigation"] a, [data-loading-link]');
        if (!link) return;
        if (link.target === '_blank' || e.metaKey || e.ctrlKey || e.shiftKey) return;
        scheduleSkeleton();
    });

    // Navigasi dibatalkan atau halaman dipulihkan dari bfcache -> bersihkan.
    window.addEventListener('pageshow', clearSkeleton);
    window.addEventListener('popstate', clearSkeleton);
}

/* ------------------------------------------------------------------ *
 * BOOTSTRAP
 * ------------------------------------------------------------------ */

function start() {
    // Reduce Motion: tidak ada yang dijalankan. Elemen [data-reveal] sudah
    // dipaksa terlihat lewat media query di app.css, dan angka/bar sudah berisi
    // nilai akhir dari server — jadi halaman tetap utuh dan lengkap.
    if (REDUCED.matches) return;

    initReveal();
    initCountUp();
    initBars();
    initSkeleton();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
} else {
    start();
}
