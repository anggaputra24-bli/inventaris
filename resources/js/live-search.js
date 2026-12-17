/* ------------------------------------------------------------------ *
 * PENCARIAN LANGSUNG (live search)
 * ------------------------------------------------------------------ *
 * Khusus kolom "Cari" di halaman Barang: hasil diperbarui sambil mengetik,
 * tanpa menekan Terapkan dan tanpa memuat ulang halaman.
 *
 * Prinsip yang dipegang:
 *
 * 1. PENINGKATAN BERTAHAP. Form tetap form GET biasa. Kalau JavaScript mati
 *    atau gagal, tombol Terapkan masih bekerja persis seperti sebelumnya.
 *
 * 2. SATU SUMBER KEBENARAN. Yang diambil adalah URL yang sama dengan yang
 *    dihasilkan Terapkan, lalu potongan hasilnya ditukar. Tidak ada endpoint
 *    JSON baru dan tidak ada penulisan ulang tabel di sisi klien, jadi tampilan
 *    hasil live search dijamin identik dengan hasil submit biasa.
 *
 * 3. URL IKUT BERUBAH (replaceState, bukan pushState). Refresh, bookmark, dan
 *    tombol Export tetap menunjuk ke hasil yang sedang dilihat. pushState akan
 *    menumpuk satu entri riwayat per ketukan tombol, jadi tidak dipakai.
 */

const JEDA = 300; // ms; cukup untuk mengetik tanpa membanjiri server
const AMBANG_SIBUK = 200; // ms; baru tandai sibuk kalau respons memang lambat

/**
 * Konten hasil ditukar lewat innerHTML, jadi elemen barunya belum pernah
 * disentuh IntersectionObserver di animations.js dan akan tetap transparan.
 * Di sini semuanya langsung ditampilkan: ini penggantian konten yang sudah
 * terlihat, bukan kemunculan pertama, dan menganimasikan ulang tiap ketukan
 * tombol justru mengganggu.
 */
function tampilkanLangsung(root) {
    root.querySelectorAll('[data-stagger]').forEach((grup) => {
        Array.from(grup.children).forEach((anak) => {
            anak.style.transitionDelay = '0ms';
            anak.setAttribute('data-reveal', '');
        });
    });
    root.querySelectorAll('[data-reveal]').forEach((el) => el.classList.add('is-revealed'));
}

/**
 * Tautan Export dirender server, jadi ia masih membawa filter lama setelah
 * live search. Tanpa ini, mengetik "kertas" lalu menekan Export akan mengunduh
 * laporan yang tidak terfilter — diam-diam salah.
 */
function perbaruiTautanExport(url) {
    document.querySelectorAll('a[href*="format="]').forEach((a) => {
        const lama = new URL(a.href, location.origin);
        const format = lama.searchParams.get('format');
        if (!format) return;

        const baru = new URL(lama.origin + lama.pathname);
        url.searchParams.forEach((nilai, kunci) => baru.searchParams.append(kunci, nilai));
        baru.searchParams.set('format', format);
        a.href = baru.toString();
    });
}

function init() {
    // Form filter adalah sumber kebenaran: ia memuat SEMUA filter (q, kategori,
    // stok menipis). Kotak cari di header hanya punya q, jadi URL tidak pernah
    // dibangun darinya — kalau iya, mengetik di header akan diam-diam membuang
    // filter kategori yang sedang aktif.
    const form = document.querySelector('form[data-live-search]');
    const region = document.querySelector('[data-search-results]');
    if (!form || !region) return;

    const utama = form.querySelector('input[name="q"]');
    if (!utama) return;

    // Kotak cari header ikut hidup di halaman ini. Di halaman lain
    // [data-search-results] tidak ada, init berhenti di atas, dan kotak itu
    // kembali jadi form GET biasa yang mengarah ke daftar barang.
    const kotak = [
        utama,
        ...document.querySelectorAll('form[data-live-search-input] input[name="q"]'),
    ];

    // Saran autofill browser menutupi hasil yang justru sedang diperbarui.
    kotak.forEach((el) => el.setAttribute('autocomplete', 'off'));

    let timer = null;
    let pembatal = null;
    let terakhir = location.search;

    const urlDariForm = () => {
        const url = new URL(form.getAttribute('action') || location.pathname, location.origin);
        new FormData(form).forEach((nilai, kunci) => {
            if (String(nilai).trim() !== '') url.searchParams.append(kunci, nilai);
        });
        return url;
    };

    async function cari() {
        const url = urlDariForm();
        if (url.search === terakhir) return; // hasilnya sudah yang ini
        terakhir = url.search;

        // Balasan yang datang terlambat dari ketukan sebelumnya bisa menimpa
        // hasil yang lebih baru, jadi permintaan lama dibatalkan.
        pembatal?.abort();
        pembatal = new AbortController();

        const tandaSibuk = setTimeout(() => region.setAttribute('aria-busy', 'true'), AMBANG_SIBUK);

        try {
            const res = await fetch(url, {
                signal: pembatal.signal,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const dok = new DOMParser().parseFromString(await res.text(), 'text/html');
            const baru = dok.querySelector('[data-search-results]');
            if (!baru) throw new Error('area hasil tidak ditemukan');

            region.innerHTML = baru.innerHTML;
            tampilkanLangsung(region);
            perbaruiTautanExport(url);
            history.replaceState({}, '', url);
        } catch (e) {
            if (e.name === 'AbortError') return;
            // Offline, sesi habis, atau respons rusak. Daripada membiarkan
            // layar diam tanpa penjelasan, jatuh kembali ke submit biasa.
            terakhir = null;
            form.submit();
        } finally {
            clearTimeout(tandaSibuk);
            region.removeAttribute('aria-busy');
        }
    }

    kotak.forEach((el) => {
        el.addEventListener('input', () => {
            // Kedua kotak menampilkan pencarian yang sama, jadi nilainya
            // dicerminkan agar tidak ada yang menampilkan kata kunci basi.
            kotak.forEach((lain) => {
                if (lain !== el) lain.value = el.value;
            });
            clearTimeout(timer);
            timer = setTimeout(cari, JEDA);
        });

        // Enter di kolom cari: jalankan sekarang, jangan muat ulang halaman
        // penuh untuk hasil yang sudah ada di layar.
        el.addEventListener('keydown', (e) => {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            clearTimeout(timer);
            cari();
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
