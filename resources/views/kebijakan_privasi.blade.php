@extends('layout.master')

@section('title', 'Kebijakan Privasi & Tata Kelola Data Spasial — SIPDIRA BWS Kalimantan I')

@push('styles')
<style>
    /* ═══════════════════════════════════════════════════════════════════
       HALAMAN KEBIJAKAN PRIVASI & TATA KELOLA DATA SPASIAL SIPDIRA
       Desain Presisi, Bersih, Lega & Kelas Dunia (World-Class Standard)
       ═══════════════════════════════════════════════════════════════════ */
    .bws-policy-page {
        background-color: #f8fafc;
        min-height: calc(100vh - 72px);
        padding-bottom: 70px;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    /* Breadcrumb Elegan & Rapi */
    .bws-policy-breadcrumb {
        padding: 20px 0 12px 0;
        font-size: 13px;
        color: #64748b;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .bws-policy-breadcrumb a {
        color: #0f172a;
        font-weight: 600;
        text-decoration: none;
        transition: color 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .bws-policy-breadcrumb a:hover {
        color: #2563eb;
    }
    .bws-policy-breadcrumb .separator {
        color: #cbd5e1;
        font-size: 11px;
    }

    /* Hero Banner Utama (Navy PU & Aksen Emas Halus) */
    .bws-policy-hero {
        background: linear-gradient(135deg, #0b1120 0%, #10143a 50%, #181d52 100%);
        border-radius: 22px;
        padding: 42px 48px;
        color: #ffffff;
        position: relative;
        overflow: hidden;
        box-shadow: 0 12px 32px -8px rgba(15, 23, 42, 0.22);
        border-bottom: 3.5px solid #fad605;
        margin-bottom: 34px;
    }
    .bws-policy-hero::before {
        content: '';
        position: absolute;
        top: -70px;
        right: -70px;
        width: 280px;
        height: 280px;
        background: radial-gradient(circle, rgba(250, 214, 5, 0.14) 0%, rgba(255, 255, 255, 0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }
    .bws-policy-hero-pretitle {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 11.5px;
        font-weight: 800;
        letter-spacing: 0.9px;
        text-transform: uppercase;
        color: #fad605;
        background: rgba(250, 214, 5, 0.12);
        border: 1px solid rgba(250, 214, 5, 0.3);
        padding: 5px 14px;
        border-radius: 20px;
        margin-bottom: 16px;
        backdrop-filter: blur(4px);
    }
    .bws-policy-hero-title {
        font-size: 2.25rem;
        font-weight: 800;
        line-height: 1.25;
        letter-spacing: -0.6px;
        margin-bottom: 12px;
        color: #ffffff;
    }
    .bws-policy-hero-desc {
        font-size: 15px;
        color: #cbd5e1;
        max-width: 780px;
        line-height: 1.7;
        margin-bottom: 24px;
    }
    .bws-policy-badge-info {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(255, 255, 255, 0.08);
        backdrop-filter: blur(6px);
        border: 1px solid rgba(255, 255, 255, 0.16);
        padding: 7px 16px;
        border-radius: 10px;
        font-size: 12.5px;
        color: #f1f5f9;
        font-weight: 600;
        transition: background 0.2s ease;
    }
    .bws-policy-badge-info:hover {
        background: rgba(255, 255, 255, 0.12);
    }

    /* Sidebar Sticky Daftar Isi (World-Class Documentation Style) */
    .bws-toc-card {
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 24px 20px;
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.03);
        position: sticky;
        top: 96px;
    }
    .bws-toc-title {
        font-size: 12.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: #0f172a;
        margin-bottom: 16px;
        padding-bottom: 12px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .bws-toc-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 5px;
    }
    .bws-toc-link {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 9px 13px;
        font-size: 13px;
        font-weight: 600;
        color: #475569;
        border-radius: 10px;
        text-decoration: none;
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        border-left: 3px solid transparent;
    }
    .bws-toc-link:hover {
        background: #f1f5f9;
        color: #10143a;
        text-decoration: none;
        transform: translateX(4px);
    }
    .bws-toc-link.active {
        background: linear-gradient(90deg, rgba(16, 20, 58, 0.08) 0%, rgba(16, 20, 58, 0.02) 100%);
        color: #10143a;
        font-weight: 700;
        border-left: 3px solid #d97706;
        box-shadow: inset 0 0 0 1px rgba(16, 20, 58, 0.04);
    }
    .bws-toc-num {
        font-size: 11.5px;
        font-weight: 700;
        color: #94a3b8;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        letter-spacing: 0.2px;
    }
    .bws-toc-link.active .bws-toc-num {
        color: #d97706;
    }
    .bws-toc-note {
        margin-top: 20px;
        padding-top: 16px;
        border-top: 1px dashed #e2e8f0;
        font-size: 11.5px;
        color: #64748b;
        line-height: 1.6;
    }

    /* Kartu Konten Pasal Kebijakan (Lega, Bersih & Elevasi Halus) */
    .bws-policy-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 38px 44px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03), 0 6px 18px -4px rgba(15, 23, 42, 0.03);
        margin-bottom: 28px;
        scroll-margin-top: 100px;
        transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.25s ease;
    }
    .bws-policy-card:hover {
        transform: translateY(-2px);
        border-color: #cbd5e1;
        box-shadow: 0 8px 30px -4px rgba(16, 20, 58, 0.07), 0 2px 6px -1px rgba(16, 20, 58, 0.03);
    }
    .bws-policy-card-header {
        display: flex;
        align-items: center;
        gap: 16px;
        margin-bottom: 22px;
        padding-bottom: 18px;
        border-bottom: 1px solid #f1f5f9;
    }
    .bws-policy-num-pill {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: linear-gradient(135deg, #10143a 0%, #1c2262 100%);
        border: 1.5px solid rgba(250, 214, 5, 0.4);
        color: #fad605;
        font-weight: 800;
        font-size: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 3px 8px rgba(16, 20, 58, 0.15);
    }
    .bws-policy-card-title {
        font-size: 1.25rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.3px;
    }
    .bws-policy-card-body {
        font-size: 14px;
        line-height: 1.85;
        color: #334155;
    }
    .bws-policy-card-body p {
        margin-bottom: 16px;
    }
    .bws-policy-card-body p:last-child {
        margin-bottom: 0;
    }
    .bws-policy-card-body ul {
        padding-left: 0;
        list-style: none;
        margin-bottom: 18px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .bws-policy-card-body li {
        position: relative;
        padding-left: 26px;
        line-height: 1.8;
    }
    .bws-policy-card-body li::before {
        content: '';
        position: absolute;
        left: 4px;
        top: 10px;
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #0284c7;
        box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
    }
    .bws-policy-card-body strong {
        color: #0f172a;
        font-weight: 700;
    }

    /* Kotak Sorotan Khusus (Callout) Rapi & Sejuk */
    .bws-policy-callout {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #10143a;
        border-radius: 12px;
        padding: 18px 22px;
        margin: 20px 0;
        font-size: 13.5px;
        line-height: 1.75;
        color: #1e293b;
    }
    .bws-policy-callout.warning {
        background: #fffbeb;
        border-color: #fef3c7;
        border-left: 4px solid #d97706;
        color: #92400e;
    }
    .bws-policy-callout.success {
        background: #f0fdf4;
        border-color: #dcfce7;
        border-left: 4px solid #10b981;
        color: #166534;
    }

    /* Kotak Kontak Pengelola Kedinasan */
    .bws-contact-box {
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 24px 28px;
        margin-top: 18px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
    }

    /* Responsive Spacing */
    @media (max-width: 768px) {
        .bws-policy-hero {
            padding: 28px 24px;
        }
        .bws-policy-hero-title {
            font-size: 1.65rem;
        }
        .bws-policy-card {
            padding: 24px 20px;
        }
        .bws-contact-box {
            padding: 20px 16px;
        }
    }
</style>
@endpush

@section('konten')
<div class="bws-policy-page">
    <div class="container py-3">

        <!-- Breadcrumb Navigasi -->
        <nav class="bws-policy-breadcrumb" aria-label="breadcrumb">
            <a href="{{ route('peta') }}"><i class="fas fa-home fa-sm mr-1"></i> Beranda</a>
            <span class="separator">/</span>
            <span>Kebijakan Privasi</span>
        </nav>

        <!-- Banner Hero Utama (Resmi Kementerian PU) -->
        <div class="bws-policy-hero">
            <div class="bws-policy-hero-pretitle">
                <i class="fas fa-shield-alt"></i> TATA KELOLA DATA SPASIAL &bull; BWS KALIMANTAN I
            </div>
            <h1 class="bws-policy-hero-title">
                Kebijakan Privasi &amp; Data Spasial
            </h1>
            <p class="bws-policy-hero-desc">
                Informasi resmi mengenai tata kelola data geospasial, landasan hukum keterbukaan data irigasi, serta standar perlindungan hak pengguna saat mengakses sistem informasi spasial SIPDIRA.
            </p>
            <div class="d-flex flex-wrap align-items-center" style="gap: 12px;">
                <div class="bws-policy-badge-info">
                    <i class="fas fa-calendar-check text-warning"></i> Pemutakhiran: 10 November 2026
                </div>
                <div class="bws-policy-badge-info">
                    <i class="fas fa-database text-info"></i> Katalog Master: 14 Daerah Irigasi Rawa (DIR)
                </div>
            </div>
        </div>

        <!-- Wadah Konten Utama: 2 Kolom (Sticky Sidebar + Konten Pasal) -->
        <div class="row">

            <!-- ── KOLOM KIRI: DAFTAR ISI STICKY (GAYA DOKUMENTASI RESMI) ── -->
            <aside class="col-lg-3 col-md-4 mb-4">
                <div class="bws-toc-card">
                    <div class="bws-toc-title">
                        <span>Daftar Isi</span>
                        <i class="fas fa-list-ul text-muted"></i>
                    </div>
                    <ul class="bws-toc-list" id="policyTocList">
                        <li>
                            <a href="#tentang-layanan" class="bws-toc-link active">
                                <span class="bws-toc-num">01.</span>
                                <span>Tentang Layanan</span>
                            </a>
                        </li>
                        <li>
                            <a href="#data-dikelola" class="bws-toc-link">
                                <span class="bws-toc-num">02.</span>
                                <span>Data yang Dikelola</span>
                            </a>
                        </li>
                        <li>
                            <a href="#penggunaan-data" class="bws-toc-link">
                                <span class="bws-toc-num">03.</span>
                                <span>Pemanfaatan Data</span>
                            </a>
                        </li>
                        <li>
                            <a href="#informasi-publik" class="bws-toc-link">
                                <span class="bws-toc-num">04.</span>
                                <span>Informasi Publik &amp; Akses</span>
                            </a>
                        </li>
                        <li>
                            <a href="#cookie-keamanan" class="bws-toc-link">
                                <span class="bws-toc-num">05.</span>
                                <span>Cookie &amp; Sesi Masuk</span>
                            </a>
                        </li>
                        <li>
                            <a href="#layanan-pihak-ketiga" class="bws-toc-link">
                                <span class="bws-toc-num">06.</span>
                                <span>Layanan Pihak Ketiga</span>
                            </a>
                        </li>
                        <li>
                            <a href="#penyimpanan-keamanan" class="bws-toc-link">
                                <span class="bws-toc-num">07.</span>
                                <span>Keamanan Data</span>
                            </a>
                        </li>
                        <li>
                            <a href="#hak-permohonan" class="bws-toc-link">
                                <span class="bws-toc-num">08.</span>
                                <span>Permohonan Data</span>
                            </a>
                        </li>
                        <li>
                            <a href="#perubahan-kebijakan" class="bws-toc-link">
                                <span class="bws-toc-num">09.</span>
                                <span>Perubahan Kebijakan</span>
                            </a>
                        </li>
                        <li>
                            <a href="#hubungi-pengelola" class="bws-toc-link">
                                <span class="bws-toc-num">10.</span>
                                <span>Hubungi Pengelola</span>
                            </a>
                        </li>
                    </ul>
                    <div class="bws-toc-note">
                        <i class="fas fa-info-circle text-primary mr-1"></i>
                        Ketentuan tata kelola ini mengikat seluruh pengunjung publik, mitra instansi, serta operator teknis di lingkungan SISDA BWS Kalimantan I.
                    </div>
                </div>
            </aside>

            <!-- ── KOLOM KANAN: KONTEN LENGKAP 10 PASAL ── -->
            <main class="col-lg-9 col-md-8">

                <!-- 01. Tentang Layanan -->
                <article class="bws-policy-card" id="tentang-layanan">
                    <header class="bws-policy-card-header">
                        <div class="bws-policy-num-pill">01</div>
                        <h2 class="bws-policy-card-title">Tentang Layanan</h2>
                    </header>
                    <div class="bws-policy-card-body">
                        <p>
                            <strong>SIPDIRA Spasial</strong> (Sistem Informasi Peta Daerah Irigasi Berbasis Data Spasial) merupakan platform pemetaan geospasial resmi yang dikembangkan dan dikelola secara mandiri oleh <strong>Balai Wilayah Sungai Kalimantan I Pontianak</strong>, Direktorat Jenderal Sumber Daya Air, Kementerian Pekerjaan Umum.
                        </p>
                        <p>
                            Sistem ini dihadirkan untuk menyediakan sarana pemetaan digital yang transparan, presisi, dan mutakhir mengenai sebaran Daerah Irigasi Rawa (DIR) kewenangan BWS Kalimantan I. Keberadaan platform ini berperan sebagai instrumen teknis dalam perencanaan infrastruktur air, monitoring operasi dan pemeliharaan (O&amp;P), serta mendukung ketahanan pangan nasional di Provinsi Kalimantan Barat.
                        </p>
                    </div>
                </article>

                <!-- 02. Data yang Dikelola -->
                <article class="bws-policy-card" id="data-dikelola">
                    <header class="bws-policy-card-header">
                        <div class="bws-policy-num-pill">02</div>
                        <h2 class="bws-policy-card-title">Data Spasial yang Dikelola</h2>
                    </header>
                    <div class="bws-policy-card-body">
                        <p>
                            SIPDIRA Spasial mengelola data geospasial dan atribut teknis irigasi rawa berstandar kartografi nasional, yang terdiri atas:
                        </p>
                        <ul>
                            <li>
                                <strong>Katalog Master Daerah Irigasi (DIR):</strong> Rekapitulasi 14 Daerah Irigasi Rawa utama kewenangan BWS Kalimantan I yang mencakup wilayah kerja Kabupaten Sambas, Kubu Raya, Kayong Utara, Ketapang, dan sekitarnya.
                            </li>
                            <li>
                                <strong>Lahan Baku (Poligon Hijau):</strong> Total luasan <strong>30.370 Hektare</strong> lahan siap tanam dan siap olah dalam batas kewenangan definitif DIR.
                            </li>
                            <li>
                                <strong>Lahan Fungsional (Poligon Biru):</strong> Total luasan <strong>23.760 Hektare</strong> lahan aktif yang teraliri air dan beroperasi secara rutin dalam pola tanam pertanian.
                            </li>
                            <li>
                                <strong>Lahan Potensial (Poligon Kuning):</strong> Area cadangan strategis untuk rencana perluasan jaringan irigasi dan intensifikasi pertanian masa depan.
                            </li>
                            <li>
                                <strong>Jaringan Saluran Pembawa (Garis Cyan):</strong> Trase digital saluran primer, saluran sekunder, serta saluran tersier/kolektor pengatur tata air rawa.
                            </li>
                            <li>
                                <strong>Bangunan Air &amp; Prasarana SDA (Titik Oranye):</strong> Titik koordinat pintu air (klep otomatis/manual), bendung pengatur, gorong-gorong, serta pos pemantauan hidrologi.
                            </li>
                            <li>
                                <strong>Data Pengguna Khusus (Operator &amp; Petugas):</strong> Informasi akun kedinasan, peran hak akses (*role-based access*), dan catatan audit sistem (*activity logs*) demi akuntabilitas operasional.
                            </li>
                        </ul>
                    </div>
                </article>

                <!-- 03. Pemanfaatan Data -->
                <article class="bws-policy-card" id="penggunaan-data">
                    <header class="bws-policy-card-header">
                        <div class="bws-policy-num-pill">03</div>
                        <h2 class="bws-policy-card-title">Pemanfaatan Data Irigasi</h2>
                    </header>
                    <div class="bws-policy-card-body">
                        <p>Seluruh dataset spasial dan atribut pendukung dalam sistem ini dimanfaatkan untuk kepentingan publik dan kedinasan:</p>
                        <ul>
                            <li>
                                <strong>Penyusunan Program O&amp;P:</strong> Menjadi basis data perencanaan pemeliharaan berkala, rehabilitasi fisik, dan normalisasi saluran irigasi rawa BWS Kalimantan I.
                            </li>
                            <li>
                                <strong>Koordinasi Antar-Instansi:</strong> Menjadi rujukan resmi bagi Dinas PUPR Daerah, Dinas Pertanian, serta Perkumpulan Petani Pemakai Air (P3A/GP3A) dalam sinkronisasi pengelolaan air di tingkat tersier.
                            </li>
                            <li>
                                <strong>Riset &amp; Pengembangan Akademis:</strong> Menyediakan data spasial terbuka bagi akademisi, peneliti, dan perencana wilayah dalam kajian hidrologi serta tata kelola rawa berkelanjutan.
                            </li>
                            <li>
                                <strong>Transparansi Kebijakan:</strong> Menjamin akuntabilitas dan efektivitas alokasi program pengelolaan sumber daya air melalui data geospasial yang dapat dipertanggungjawabkan.
                            </li>
                        </ul>
                    </div>
                </article>

                <!-- 04. Informasi Publik & Batasan Akses -->
                <article class="bws-policy-card" id="informasi-publik">
                    <header class="bws-policy-card-header">
                        <div class="bws-policy-num-pill">04</div>
                        <h2 class="bws-policy-card-title">Informasi Publik dan Pembatasan Akses</h2>
                    </header>
                    <div class="bws-policy-card-body">
                        <p>
                            Peta sebaran daerah irigasi pada antarmuka publik dapat diakses secara bebas tanpa dipungut biaya oleh masyarakat luas sesuai dengan amanat <strong>Undang-Undang No. 14 Tahun 2008 tentang Keterbukaan Informasi Publik (KIP)</strong> dan <strong>Peraturan Presiden No. 39 Tahun 2019 tentang Satu Data Indonesia</strong>.
                        </p>

                        <div class="bws-policy-callout success">
                            <i class="fas fa-check-circle mr-1.5"></i>
                            <strong>Prinsip Keterbukaan Data:</strong> Seluruh visualisasi peta, batas delineasi DIR, statistik luasan, dan status operasional terbuka untuk umum guna mendukung asas transparansi pelayanan publik.
                        </div>

                        <p>
                            Adapun pembatasan akses diberlakukan secara ketat pada panel administratif (*back-office*). Modul unggah berkas geospasial (*GeoJSON Upload*), verifikasi berkas, dan penyuntingan master data hanya dapat diakses oleh administrator dan staf berwenang yang memiliki kredensial resmi.
                        </p>
                    </div>
                </article>

                <!-- 05. Cookie & Keamanan Sesi -->
                <article class="bws-policy-card" id="cookie-keamanan">
                    <header class="bws-policy-card-header">
                        <div class="bws-policy-num-pill">05</div>
                        <h2 class="bws-policy-card-title">Cookie dan Sesi Pengguna</h2>
                    </header>
                    <div class="bws-policy-card-body">
                        <p>
                            Aplikasi memanfaatkan *cookie* sesi teknis (*HTTP session cookies*) yang berfungsi semata-mata untuk stabilitas performa sistem:
                        </p>
                        <ul>
                            <li>
                                <strong>Autentikasi &amp; Proteksi Sesi:</strong> Menjaga keamanan sesi masuk operator dari ancaman pemalsuan permintaan antar-situs (*Cross-Site Request Forgery / CSRF*).
                            </li>
                            <li>
                                <strong>Preferensi Peta:</strong> Menyimpan preferensi lapisan peta dasar (*basemap*) yang dipilih pengguna saat menjelajahi peta.
                            </li>
                        </ul>
                        <div class="bws-policy-callout">
                            <i class="fas fa-lock mr-1.5 text-primary"></i>
                            <strong>Bebas Pelacak Pihak Ketiga:</strong> SIPDIRA Spasial <strong>tidak pernah</strong> memasang cookie iklan pihak ketiga, pelacak komersial, maupun skrip analitik monetisasi pada perangkat Anda.
                        </div>
                    </div>
                </article>

                <!-- 06. Layanan Pihak Ketiga -->
                <article class="bws-policy-card" id="layanan-pihak-ketiga">
                    <header class="bws-policy-card-header">
                        <div class="bws-policy-num-pill">06</div>
                        <h2 class="bws-policy-card-title">Layanan Pihak Ketiga &amp; Peta Dasar</h2>
                    </header>
                    <div class="bws-policy-card-body">
                        <p>
                            Untuk menyajikan visualisasi peta yang presisi dan berkinerja tinggi, sistem mengintegrasikan pustaka teknologi kartografi berstandar global:
                        </p>
                        <ul>
                            <li>
                                <strong>OpenStreetMap (OSM):</strong> Peta dasar jalan (*street layer*) dan toponimi wilayah berbasis data spasial terbuka.
                            </li>
                            <li>
                                <strong>Esri World Imagery:</strong> Citra satelit resolusi tinggi untuk verifikasi visual tutupan lahan dan kondisi nyata daerah irigasi di lapangan.
                            </li>
                            <li>
                                <strong>Leaflet JS &amp; Proj4js:</strong> Mesin render visualisasi geospasial web responsif dengan dukungan sistem proyeksi koordinat WGS 84 (EPSG:4326) dan UTM Zona 49N.
                            </li>
                        </ul>
                    </div>
                </article>

                <!-- 07. Penyimpanan & Keamanan Data -->
                <article class="bws-policy-card" id="penyimpanan-keamanan">
                    <header class="bws-policy-card-header">
                        <div class="bws-policy-num-pill">07</div>
                        <h2 class="bws-policy-card-title">Penyimpanan dan Keamanan Sistem</h2>
                    </header>
                    <div class="bws-policy-card-body">
                        <p>
                            Seluruh basis data atribut dan berkas spasial tersimpan secara terpusat pada infrastruktur peladen terproteksi milik Balai Wilayah Sungai Kalimantan I Pontianak dengan standar pengamanan teknis:
                        </p>
                        <ul>
                            <li>
                                <strong>Pencadangan Rutin:</strong> Prosedur pencadangan otomatis berkala guna menjamin keutuhan data terhadap risiko kehilangan teknis.
                            </li>
                            <li>
                                <strong>Validasi Integritas Berkas:</strong> Pengujian struktur data GeoJSON melalui mekanisme verifikasi bertingkat sebelum disetujui tampil di peta publik.
                            </li>
                            <li>
                                <strong>Kriptografi Kata Sandi:</strong> Pengamanan seluruh kata sandi akun menggunakan algoritma hashing *Bcrypt* berkekuatan tinggi.
                            </li>
                            <li>
                                <strong>Rekam Jejak Operasional:</strong> Pencatatan audit sistem (*audit logging*) secara real-time pada setiap perubahan, penambahan, atau penghapusan data.
                            </li>
                        </ul>
                    </div>
                </article>

                <!-- 08. Permohonan Data -->
                <article class="bws-policy-card" id="hak-permohonan">
                    <header class="bws-policy-card-header">
                        <div class="bws-policy-num-pill">08</div>
                        <h2 class="bws-policy-card-title">Hak Akses dan Permohonan Data</h2>
                    </header>
                    <div class="bws-policy-card-body">
                        <p>
                            Masyarakat, akademisi, instansi pemerintah daerah, dan konsultan teknik berhak mengajukan permohonan salinan data spasial vektor resmi (format Shapefile/GeoJSON) untuk keperluan studi kelayakan, penelitian ilmiah, atau perencanaan teknis infrastruktur.
                        </p>
                        <p>
                            Permohonan data resmi dapat diajukan dengan menyertakan surat kedinasan atau pengantar dari institusi/kampus yang ditujukan kepada <strong>Kepala Balai Wilayah Sungai Kalimantan I Pontianak</strong> melalui <strong>Unit SISDA</strong>.
                        </p>
                    </div>
                </article>

                <!-- 09. Perubahan Kebijakan -->
                <article class="bws-policy-card" id="perubahan-kebijakan">
                    <header class="bws-policy-card-header">
                        <div class="bws-policy-num-pill">09</div>
                        <h2 class="bws-policy-card-title">Pemutakhiran Dokumen Kebijakan</h2>
                    </header>
                    <div class="bws-policy-card-body">
                        <p>
                            Dokumen kebijakan ini ditinjau dan diperbarui secara berkala guna menyesuaikan dengan regulasi terbaru Kementerian Pekerjaan Umum, kebijakan tata kelola Satu Data Indonesia, serta perkembangan standar teknologi informasi geospasial.
                        </p>
                        <p>
                            Setiap pembaruan kebijakan akan langsung dicantumkan tanggal revisinya pada bagian atas halaman ini dan berlaku seketika sejak tanggal publikasi resmi.
                        </p>
                    </div>
                </article>

                <!-- 10. Hubungi Pengelola -->
                <article class="bws-policy-card" id="hubungi-pengelola">
                    <header class="bws-policy-card-header">
                        <div class="bws-policy-num-pill">10</div>
                        <h2 class="bws-policy-card-title">Hubungi Pengelola Sistem</h2>
                    </header>
                    <div class="bws-policy-card-body">
                        <p>
                            Apabila Anda memiliki pertanyaan, masukan teknis, atau klarifikasi terkait data spasial Daerah Irigasi Rawa pada portal SIPDIRA, silakan menghubungi unit pengelola resmi kami:
                        </p>

                        <div class="bws-contact-box">
                            <div class="font-weight-bold text-dark mb-1" style="font-size: 15px;">
                                <i class="fas fa-building text-warning mr-1.5"></i> Balai Wilayah Sungai Kalimantan I Pontianak
                            </div>
                            <div class="text-muted small mb-3">
                                Direktorat Jenderal Sumber Daya Air &bull; Kementerian Pekerjaan Umum
                            </div>
                            <div class="small text-secondary mb-3" style="line-height: 1.8;">
                                <i class="fas fa-map-marker-alt text-danger mr-1.5"></i> Jl. Achmad Sood No. 6, Kota Pontianak, Kalimantan Barat 78121<br>
                                <i class="fas fa-envelope text-primary mr-1.5"></i> <a href="mailto:bwsk1pontianak@pu.go.id" class="text-primary font-weight-bold">bwsk1pontianak@pu.go.id</a> &bull; Telepon/WA: <a href="https://wa.me/6282144380839" target="_blank" rel="noopener noreferrer" class="text-dark font-weight-bold">+62 821-4438-0839</a>
                            </div>
                            
                            <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
                                <a href="https://wa.me/6282144380839?text=Halo%20BWS%20Kalimantan%20I%20Pontianak%2C%20saya%20ingin%20bertanya%20mengenai%20data%20spasial%20SIPDIRA" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success font-weight-bold px-3 py-2 shadow-xs" style="border-radius: 9px;">
                                    <i class="fab fa-whatsapp mr-1.5"></i> WhatsApp Layanan
                                </a>
                                <a href="https://www.instagram.com/pu_sda_kalimantan1/" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-danger font-weight-bold px-3 py-2" style="border-radius: 9px;">
                                    <i class="fab fa-instagram mr-1.5"></i> @pu_sda_kalimantan1
                                </a>
                            </div>
                        </div>
                    </div>
                </article>

            </main>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
    // Smooth Scroll & Active State Highlighting for Table of Contents
    $(document).ready(function() {
        var $tocLinks = $('.bws-toc-link');
        var $sections = $('article.bws-policy-card');

        // Smooth scroll saat klik daftar isi
        $tocLinks.on('click', function(e) {
            e.preventDefault();
            var targetId = $(this).attr('href');
            var $target = $(targetId);
            if ($target.length) {
                $('html, body').stop().animate({
                    scrollTop: $target.offset().top - 88
                }, 450, 'swing');
            }
        });

        // Highlight aktif saat di-scroll (ScrollSpy sederhana & akurat)
        $(window).on('scroll', function() {
            var scrollPos = $(window).scrollTop() + 115;

            $sections.each(function() {
                var top = $(this).offset().top;
                var bottom = top + $(this).outerHeight();
                var id = $(this).attr('id');

                if (scrollPos >= top && scrollPos < bottom) {
                    $tocLinks.removeClass('active');
                    $('.bws-toc-link[href="#' + id + '"]').addClass('active');
                }
            });
        });
    });
</script>
@endpush
