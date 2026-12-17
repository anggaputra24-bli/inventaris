{{--
    Gaya khusus PDF. Tidak bisa pakai Tailwind: dompdf merender CSS-nya sendiri
    dan tidak menjalankan build frontend. Warnanya disamakan manual dengan
    palet brand aplikasi (brand-600 #2c63d1).
--}}
<style>
    @page { margin: 22mm 14mm 18mm 14mm; }

    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 9.5px;
        color: #334155;
        margin: 0;
    }

    .kop { border-bottom: 2px solid #2c63d1; padding-bottom: 8px; margin-bottom: 14px; }
    .kop .nama-app { color: #2c63d1; font-size: 15px; font-weight: bold; }
    .kop .judul { font-size: 12px; font-weight: bold; color: #1e293b; margin-top: 2px; }
    .kop .meta { font-size: 8.5px; color: #64748b; margin-top: 4px; }

    .ringkasan { margin-bottom: 12px; }
    .ringkasan td {
        background: #f1f5f9;
        padding: 7px 10px;
        border-radius: 4px;
        font-size: 9px;
    }
    .ringkasan .angka { font-size: 13px; font-weight: bold; color: #2c63d1; display: block; }
    .ringkasan .label { color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; font-size: 7.5px; }

    table.data { width: 100%; border-collapse: collapse; }
    table.data thead th {
        background: #2c63d1;
        color: #fff;
        text-align: left;
        padding: 6px 7px;
        font-size: 8.5px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    table.data tbody td { padding: 5px 7px; border-bottom: 1px solid #e2e8f0; }
    table.data tbody tr:nth-child(even) td { background: #f8fafc; }
    .kanan { text-align: right; }
    .tengah { text-align: center; }
    .kode { font-size: 8px; color: #94a3b8; }
    .menipis { color: #dc2626; font-weight: bold; }
    .masuk { color: #059669; font-weight: bold; }
    .keluar { color: #ea580c; font-weight: bold; }
    .kosong { text-align: center; padding: 26px; color: #94a3b8; }

    .kaki {
        position: fixed;
        bottom: -12mm;
        left: 0; right: 0;
        font-size: 7.5px;
        color: #94a3b8;
        border-top: 1px solid #e2e8f0;
        padding-top: 4px;
    }
    .kaki .kanan-bawah { float: right; }
</style>
