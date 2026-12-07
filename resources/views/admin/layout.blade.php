<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
    <script>
        (function() {
            var key = 'sipdira_auth_tab';
            @if(session('just_logged_in'))
                try { sessionStorage.setItem(key, '1'); } catch (e) {}
            @else
                try {
                    if (!sessionStorage.getItem(key)) {
                        window.location.replace('/logout?auto=1');
                    }
                } catch (e) {}
            @endif
        })();
    </script>
    @endauth
    <title>@yield('title', 'Admin Dashboard — WebGIS BWS Kalimantan I')</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="{{ asset('sbadmin/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
    <!-- Bootstrap Core -->
    <link href="{{ asset('sbadmin/css/sb-admin-2.min.css') }}" rel="stylesheet">

    <style>
        :root {
            --bws-blue-header: #10143a;
            --bws-blue-gradient: linear-gradient(135deg, #0d1033 0%, #15184a 50%, #1c2262 100%);
            --bws-accent-yellow: #fad605;
            --bws-accent-gold: #f59e0b;
            --bws-bg-page: #f8fafc;
            --bws-border: #e2e8f0;
            --bws-text-dark: #1e293b;
        }

        .logout-confirm-dialog { max-width: 460px; }
        .logout-confirm-content {
            overflow: hidden;
            border: 1px solid rgba(226, 232, 240, .9);
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 24px 70px rgba(15, 23, 42, .24);
        }
        .logout-confirm-header {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 20px 22px;
            border: 0;
            background: linear-gradient(120deg, #10143a 0%, #1a2259 100%);
            color: #fff;
        }
        .logout-confirm-icon {
            display: grid;
            width: 46px;
            height: 46px;
            flex: 0 0 46px;
            place-items: center;
            border: 1px solid rgba(250, 214, 5, .42);
            border-radius: 14px;
            background: rgba(250, 214, 5, .12);
            color: #fad605;
            font-size: 19px;
        }
        .logout-confirm-copy { min-width: 0; }
        .logout-confirm-eyebrow {
            display: block;
            margin-bottom: 3px;
            color: #fcd34d;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .1em;
            text-transform: uppercase;
        }
        .logout-confirm-title { margin: 0; color: #fff; font-size: 17px; font-weight: 800; }
        .logout-confirm-close {
            display: grid;
            width: 32px;
            height: 32px;
            flex: 0 0 32px;
            margin-left: auto;
            padding: 0;
            place-items: center;
            border: 1px solid rgba(255, 255, 255, .2) !important;
            border-radius: 10px;
            background: rgba(255, 255, 255, .08) !important;
            color: #fff !important;
            opacity: .9;
            text-shadow: none !important;
        }
        .logout-confirm-close:hover { background: rgba(255, 255, 255, .16) !important; opacity: 1; }
        .logout-confirm-body { padding: 22px; color: #334155; }
        .logout-confirm-message { margin: 0; font-size: 14px; font-weight: 700; line-height: 1.55; }
        .logout-confirm-note {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            margin-top: 14px;
            padding: 11px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
            color: #64748b;
            font-size: 11px;
            line-height: 1.5;
        }
        .logout-confirm-note i { margin-top: 2px; color: #3158dc; }
        .logout-confirm-footer {
            display: flex;
            justify-content: flex-end;
            gap: 9px;
            padding: 14px 22px 20px;
            border: 0;
        }
        .logout-confirm-btn {
            min-height: 40px;
            padding: 8px 15px;
            border: 1px solid #dbe3ee;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 700;
            transition: transform .16s ease, box-shadow .16s ease, background .16s ease;
        }
        .logout-confirm-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(15, 23, 42, .1); }
        .logout-confirm-stay { background: #fff; color: #334155; }
        .logout-confirm-stay:hover { background: #f8fafc; }
        .logout-confirm-submit { border-color: #10143a; background: #10143a; color: #fff; }
        .logout-confirm-submit:hover { border-color: #1a2259; background: #1a2259; color: #fff; }
        @media (max-width: 575.98px) {
            .logout-confirm-dialog { margin: 16px; }
            .logout-confirm-header { padding: 17px; }
            .logout-confirm-body { padding: 18px 17px; }
            .logout-confirm-footer { padding: 8px 17px 17px; }
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bws-bg-page);
            color: var(--bws-text-dark);
            min-height: 100vh;
        }

        /* ── TOPBAR EXECUTIVE PU WHITE & GOLD ACCENT (SESUAI FOTO 2) ── */
        .bws-topbar-primary {
            background: #ffffff;
            min-height: 84px;
            padding: 8px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #0f172a;
            box-shadow: 0 2px 14px rgba(15, 23, 42, 0.05);
            position: sticky;
            top: 0;
            z-index: 1040;
            border-bottom: 2.5px solid #fad605;
        }

        .bws-brand-section {
            display: flex;
            align-items: center;
        }

        /* 1. Lambang Instansi di Kiri */
        .qrop-emblem-wrap {
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.2s ease;
        }

        .qrop-emblem-wrap:hover {
            transform: scale(1.05);
        }

        .qrop-emblem-text {
            font-size: 8.5px;
            font-weight: 800;
            letter-spacing: 0.5px;
            color: #10143a;
            text-align: center;
            text-transform: uppercase;
            line-height: 1.2;
            margin-top: 3px;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        /* Garis Pembatas Vertikal Tipis Elegan */
        .qrop-nav-divider {
            height: 52px;
            width: 1.5px;
            background: #e2e8f0;
            margin: 0 20px;
        }

        /* 2. Logo Brand Aplikasi Spasial (SIPDIRA SPASIAL) */
        .qrop-word-main {
            font-size: 21px;
            font-weight: 900;
            letter-spacing: 2.5px;
            color: #10143a;
            line-height: 1.05;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        .qrop-word-sub {
            font-size: 15.5px;
            font-weight: 900;
            letter-spacing: 2px;
            color: #d97706;
            line-height: 1.05;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        /* Nav Kanan Topbar */
        .bws-topbar-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Tombol Pintasan Lihat Peta Ala Foto 2 */
        .btn-lihat-peta-modern {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: #f8fafc;
            color: #10143a !important;
            font-weight: 700;
            font-size: 0.82rem;
            letter-spacing: 0.2px;
            padding: 7px 16px;
            border-radius: 10px;
            border: 1.5px solid #cbd5e1;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            text-decoration: none !important;
            transition: all 0.2s ease;
            height: 38px;
            line-height: 1.2;
        }

        .btn-lihat-peta-modern:hover {
            background: #10143a;
            color: #ffffff !important;
            border-color: #10143a;
            box-shadow: 0 4px 12px rgba(16, 20, 58, 0.18);
        }

        .btn-lihat-peta-modern i.icon-peta {
            font-size: 1.08rem;
            color: #d97706;
            transition: color 0.2s ease;
        }

        .btn-lihat-peta-modern:hover i.icon-peta {
            color: #fad605;
        }

        /* Action Icons (Fullscreen & Lonceng Notifikasi) */
        .bws-action-icon {
            color: #475569;
            font-size: 0.95rem;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            transition: all 0.2s ease;
            text-decoration: none !important;
            position: relative;
        }

        .bws-action-icon:hover {
            color: #10143a !important;
            background: #f1f5f9;
            border-color: #cbd5e1;
        }

        .bws-notif-badge {
            position: absolute;
            top: -2px;
            right: -2px;
            background: #ef4444;
            color: #fff;
            font-size: 0.65rem;
            font-weight: 800;
            min-width: 18px;
            height: 18px;
            border-radius: 10px;
            padding: 0 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
            box-shadow: 0 1px 4px rgba(220, 38, 38, 0.3);
        }

        .bws-user-trigger {
            display: inline-flex;
            align-items: center;
            cursor: pointer;
            padding: 4px 14px 4px 5px;
            border-radius: 30px;
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
            transition: all 0.2s ease;
            text-decoration: none !important;
            color: #1e293b;
            gap: 9px;
        }

        .bws-user-trigger:hover,
        .dropdown.show .bws-user-trigger {
            background: #f8fafc;
            border-color: #cbd5e1;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
            color: #1e293b;
        }

        .bws-user-avatar-frame {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            overflow: hidden;
            flex-shrink: 0;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #10143a 0%, #1e40af 100%);
            border: 2px solid #e2e8f0;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.1);
            color: #ffffff;
            font-weight: 800;
            font-size: 0.78rem;
        }

        .bws-user-avatar-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .bws-avatar-fallback {
            display: none;
        }

        .bws-user-avatar-frame.avatar-failed img,
        .bws-profile-avatar-frame.avatar-failed img {
            display: none;
        }

        .bws-user-avatar-frame.avatar-failed .bws-avatar-fallback,
        .bws-profile-avatar-frame.avatar-failed .bws-avatar-fallback {
            display: inline;
        }

        .bws-user-info {
            display: flex;
            flex-direction: column;
            text-align: left;
            line-height: 1.15;
        }

        .bws-user-name {
            font-weight: 700;
            font-size: 0.82rem;
            color: #0f172a;
            letter-spacing: 0.15px;
            white-space: nowrap;
        }

        .bws-user-role {
            font-size: 0.67rem;
            font-weight: 800;
            letter-spacing: 0.4px;
            color: #d97706;
        }

        .bws-user-chevron {
            font-size: 0.65rem;
            color: #64748b;
            transition: transform 0.25s ease;
            margin-left: 1px;
        }

        .dropdown.show .bws-user-chevron {
            transform: rotate(180deg);
            color: #0f172a;
        }

        /* ── OPSI 2: FIXED SLIM DARK-NAVY SIDEBAR (ELEGAN & BERWIBAWA) ── */
        .bws-admin-wrapper {
            display: flex;
            min-height: 100vh;
            background-color: var(--bws-bg-page);
        }

        /* 1. Sidebar Kiri Tetap (Fixed Navy) */
        .bws-sidebar {
            width: 285px;
            background: linear-gradient(180deg, #090c24 0%, #0e1238 45%, #090c22 100%);
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1050;
            display: flex;
            flex-direction: column;
            box-shadow: 4px 0 24px rgba(10, 14, 44, 0.28);
            border-right: 1px solid rgba(255, 255, 255, 0.07);
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        /* Header Brand di Sidebar */
        .bws-sidebar-brand {
            height: 84px;
            padding: 0 22px;
            display: flex;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            background: rgba(0, 0, 0, 0.2);
            text-decoration: none !important;
        }

        .bws-sidebar-brand:hover {
            text-decoration: none !important;
        }

        .bws-sidebar-brand .logo-frame {
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-right: 13px;
            transition: transform 0.2s ease;
        }

        .bws-sidebar-brand:hover .logo-frame {
            transform: scale(1.05);
        }

        .bws-sidebar-brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.1;
        }

        .bws-sidebar-brand-title {
            font-size: 1.15rem;
            font-weight: 900;
            letter-spacing: 2.2px;
            color: #ffffff;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .bws-sidebar-brand-sub {
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 2.1px;
            color: #fad605;
        }

        .bws-sidebar-instansi-badge {
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.8px;
            color: rgba(255, 255, 255, 0.58);
            text-transform: uppercase;
            padding: 10px 22px 6px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Scroll Area Navigasi Menu */
        .bws-sidebar-nav-scroll {
            flex: 1;
            overflow-y: auto;
            padding: 10px 12px 24px;
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.15) transparent;
        }

        .bws-sidebar-nav-scroll::-webkit-scrollbar {
            width: 4px;
        }

        .bws-sidebar-nav-scroll::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.18);
            border-radius: 4px;
        }

        /* Judul Kelompok Menu (Section Header) */
        .bws-sidebar-section-title {
            font-size: 0.69rem;
            font-weight: 800;
            letter-spacing: 1.4px;
            color: #64748b;
            text-transform: uppercase;
            padding: 16px 12px 7px;
        }

        /* Item Navigasi Sidebar */
        .bws-sidebar-nav-item {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 12px 15px;
            margin-bottom: 5px;
            border-radius: 10px;
            color: #94a3b8;
            font-size: 0.91rem;
            font-weight: 600;
            text-decoration: none !important;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            border-left: 3px solid transparent;
        }

        .bws-sidebar-nav-item:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.06);
            transform: translateX(3px);
        }

        .bws-sidebar-nav-item:hover .bws-sidebar-icon {
            color: #fad605;
        }

        /* Menu Aktif (State Elegan & Berwibawa) */
        .bws-sidebar-nav-item.active {
            color: #ffffff;
            background: linear-gradient(90deg, rgba(250, 214, 5, 0.16) 0%, rgba(250, 214, 5, 0.04) 100%);
            border-left: 3.5px solid #fad605;
            font-weight: 700;
        }

        .bws-sidebar-nav-item.active .bws-sidebar-icon {
            color: #fad605;
        }

        .bws-sidebar-icon {
            width: 22px;
            font-size: 1.05rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            transition: color 0.2s ease;
            flex-shrink: 0;
        }

        .bws-sidebar-label {
            flex: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Badge GIS / Angka Notifikasi */
        .bws-sidebar-tag-gis {
            font-size: 0.76rem;
            font-weight: 800;
            letter-spacing: 0.5px;
            padding: 3px 7px;
            border-radius: 6px;
            background: rgba(59, 130, 246, 0.2);
            color: #60a5fa;
            border: 1px solid rgba(96, 165, 250, 0.3);
            line-height: 1;
        }

        .bws-sidebar-badge-count {
            font-size: 0.68rem;
            font-weight: 800;
            padding: 2px 8px;
            border-radius: 12px;
            background: #ef4444;
            color: #ffffff;
            line-height: 1.2;
            box-shadow: 0 1px 4px rgba(239, 68, 68, 0.4);
        }

        /* Footer Sidebar (Profil User Ringkas & Logout Cepat) */
        .bws-sidebar-footer {
            padding: 12px 14px;
            background: rgba(0, 0, 0, 0.35);
            border-top: 1px solid rgba(255, 255, 255, 0.07);
            margin-top: auto;
        }

        .bws-sidebar-user-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            overflow: hidden;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #1e293b;
            border: 1.5px solid #fad605;
            color: #fad605;
            font-weight: 800;
            font-size: 0.78rem;
        }

        .bws-sidebar-user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .bws-sidebar-logout-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid rgba(239, 68, 68, 0.3);
            background: rgba(239, 68, 68, 0.12);
            color: #f87171;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 0.82rem;
        }

        .bws-sidebar-logout-btn:hover {
            background: #ef4444;
            color: #ffffff;
            border-color: #ef4444;
            transform: scale(1.05);
        }

        /* 2. Area Konten Utama Sebelah Kanan (Main Body) */
        .admin-main-body {
            margin-left: 285px;
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background: var(--bws-bg-page);
            transition: margin-left 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        /* Topbar Bersih Mewah Sejajar Sidebar */
        .bws-topbar-primary {
            background: #ffffff;
            min-height: 84px;
            height: 84px;
            padding: 0 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #0f172a;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
            position: sticky;
            top: 0;
            z-index: 1040;
            border-bottom: 2px solid #fad605;
        }

        .bws-topbar-breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
            color: #64748b;
            font-size: 0.82rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .bws-topbar-breadcrumb .separator {
            color: #cbd5e1;
            font-weight: 500;
        }

        .bws-topbar-breadcrumb .current {
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .dashboard-banner {
            align-items: center;
            background: linear-gradient(120deg, #10143a 0%, #202c69 100%);
            border: 1px solid rgba(250, 214, 5, 0.28);
            border-radius: 20px;
            box-shadow: 0 8px 24px rgba(16, 20, 58, 0.12);
            color: #ffffff;
            display: flex;
            justify-content: space-between;
            margin-bottom: 18px;
            min-height: 180px;
            overflow: hidden;
            padding: 28px 36px;
            position: relative;
        }

        .dashboard-banner::after {
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            content: "";
            height: 190px;
            position: absolute;
            right: 7%;
            top: -110px;
            width: 190px;
        }

        .dashboard-banner-copy,
        .dashboard-banner-meta {
            position: relative;
            z-index: 1;
        }

        .dashboard-banner-badge {
            align-items: center;
            background: rgba(255, 255, 255, 0.12);
            border-radius: 999px;
            color: #d1fae5;
            display: inline-flex;
            font-size: 0.75rem;
            font-weight: 800;
            gap: 7px;
            letter-spacing: 0.6px;
            margin-bottom: 11px;
            padding: 7px 13px;
        }

        .dashboard-banner-badge::before {
            background: #34d399;
            border-radius: 50%;
            content: "";
            height: 8px;
            width: 8px;
        }

        .dashboard-banner h2 {
            color: #ffffff;
            font-size: clamp(1.25rem, 1.8vw, 1.5rem);
            font-weight: 800;
            margin: 0 0 4px;
        }

        .dashboard-banner p {
            color: #cbd5e1;
            font-size: 0.92rem;
            margin: 0;
        }

        .admin-page-heading {
            align-items: center;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.035);
            display: flex;
            gap: 18px;
            justify-content: space-between;
            margin-bottom: 18px;
            min-height: 104px;
            overflow: hidden;
            padding: 17px 20px 17px 23px;
            position: relative;
        }

        .admin-page-heading::before {
            background: #10143a;
            bottom: 0;
            content: "";
            left: 0;
            position: absolute;
            top: 0;
            width: 4px;
        }

        .admin-page-heading-main {
            min-width: 0;
        }

        .admin-page-heading-copy {
            min-width: 0;
        }

        .admin-page-heading-eyebrow {
            color: #a16207;
            font-size: 0.62rem;
            font-weight: 800;
            letter-spacing: 0.75px;
            line-height: 1.25;
            margin-bottom: 4px;
            text-transform: uppercase;
        }

        .admin-page-heading-title {
            color: #10143a;
            font-size: clamp(1.08rem, 1.4vw, 1.3rem);
            font-weight: 800;
            letter-spacing: -0.3px;
            line-height: 1.3;
            margin: 0 0 3px;
        }

        .admin-page-heading-description {
            color: #64748b;
            font-size: 0.81rem;
            line-height: 1.5;
            margin: 0;
        }

        .admin-page-heading-actions {
            align-items: center;
            display: flex;
            flex: 0 0 auto;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: flex-end;
            position: relative;
            z-index: 1;
        }

        .dashboard-banner-meta {
            border-left: 1px solid rgba(255, 255, 255, 0.2);
            min-width: 260px;
            padding-left: 30px;
        }

        .dashboard-banner-meta span {
            color: #cbd5e1;
            display: block;
            font-size: 0.64rem;
            letter-spacing: 0.7px;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .dashboard-banner-meta strong {
            color: #ffffff;
            display: block;
            font-size: 0.88rem;
        }

        /* Tombol Hamburger Mobile (Presisi Sesuai Gambar 2) */
        .bws-mobile-toggle {
            display: none;
            width: 42px;
            height: 42px;
            border-radius: 11px;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            color: #0f172a;
            align-items: center;
            justify-content: center;
            font-size: 0.92rem;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
            margin-right: 8px;
            flex-shrink: 0;
        }

        .bws-mobile-toggle:hover {
            background: #f8fafc;
            color: #1d4ed8;
            border-color: #cbd5e1;
            box-shadow: 0 3px 8px rgba(15, 23, 42, 0.08);
            transform: translateY(-1px);
        }

        .bws-mobile-toggle:active {
            transform: scale(0.96);
        }

        /* Backdrop Gelap untuk Mobile Drawer */
        .bws-sidebar-backdrop {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(2px);
            z-index: 1045;
        }

        @media (max-width: 991.98px) {
            .bws-sidebar {
                transform: translateX(-100%);
            }
            .bws-sidebar.show {
                transform: translateX(0);
            }
            .admin-main-body {
                margin-left: 0 !important;
            }
            .bws-mobile-toggle {
                display: flex;
            }
            .bws-sidebar-backdrop.show {
                display: block;
            }
            .bws-topbar-primary {
                padding: 0 16px;
            }
        }

        @media (max-width: 575.98px) {
            .bws-topbar-breadcrumb {
                gap: 5px;
                font-size: 0.68rem;
            }
        }

        @media (max-width: 767.98px) {
            .dashboard-banner {
                align-items: flex-start;
                flex-direction: column;
                gap: 14px;
                padding: 18px;
            }

            .admin-page-heading {
                align-items: stretch;
                flex-direction: column;
                gap: 14px;
                min-height: 0;
                padding: 16px;
            }

            .admin-page-heading-actions {
                justify-content: flex-start;
            }

            .dashboard-banner-meta {
                border-left: 0;
                border-top: 1px solid rgba(255, 255, 255, 0.2);
                min-width: 0;
                padding: 12px 0 0;
                width: 100%;
            }
        }

        /* ── FITUR CIUTKAN / HIDE SIDEBAR (TOMBOL HAMBURGER ICON-ONLY SESUAI GAMBAR 2) ── */
        .bws-desktop-toggle {
            width: 42px;
            height: 42px;
            border-radius: 11px;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            color: #0f172a;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.92rem;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
            margin-right: 6px;
            flex-shrink: 0;
        }

        .bws-desktop-toggle:hover {
            background: #f8fafc;
            color: #1d4ed8;
            border-color: #cbd5e1;
            box-shadow: 0 3px 8px rgba(15, 23, 42, 0.08);
            transform: translateY(-1px);
        }

        .bws-desktop-toggle:active {
            transform: scale(0.96);
        }

        /* Saat Mode Collapsed (Icon-Only ~72px) Aktif */
        .bws-sidebar-collapsed .bws-sidebar {
            width: 72px;
        }

        .bws-sidebar-collapsed .admin-main-body {
            margin-left: 72px;
        }

        /* Brand Header saat Collapsed: Logo PU Terpusat Bersih */
        .bws-sidebar-collapsed .bws-sidebar-brand {
            padding: 0;
            justify-content: center;
        }

        .bws-sidebar-collapsed .bws-sidebar-brand .logo-frame {
            margin-right: 0;
        }

        .bws-sidebar-collapsed .bws-sidebar-brand-text,
        .bws-sidebar-collapsed .bws-sidebar-instansi-badge {
            display: none !important;
        }

        /* Garis Pemisah Halus Pengganti Label Kelompok saat Collapsed */
        .bws-sidebar-collapsed .bws-sidebar-section-title {
            height: 1px;
            margin: 14px 10px 8px;
            padding: 0;
            background: rgba(255, 255, 255, 0.08);
            font-size: 0;
            line-height: 0;
            color: transparent;
            overflow: hidden;
        }

        /* Item Navigasi saat Collapsed: Ikon Presisi di Tengah */
        .bws-sidebar-collapsed .bws-sidebar-nav-item {
            padding: 12px 0;
            margin: 4px 8px;
            justify-content: center;
            border-left: none;
            border-radius: 12px;
        }

        .bws-sidebar-collapsed .bws-sidebar-label,
        .bws-sidebar-collapsed .bws-sidebar-tag-gis {
            display: none !important;
        }

        .bws-sidebar-collapsed .bws-sidebar-icon {
            font-size: 1.15rem;
            width: auto;
            margin: 0;
        }

        /* Status Aktif saat Collapsed */
        .bws-sidebar-collapsed .bws-sidebar-nav-item.active {
            background: rgba(250, 214, 5, 0.18);
            box-shadow: 0 0 14px rgba(250, 214, 5, 0.2);
        }

        .bws-sidebar-collapsed .bws-sidebar-nav-item.active .bws-sidebar-icon {
            color: #fad605;
        }

        /* Dot Notifikasi Merah di Pojok Ikon saat Collapsed */
        .bws-sidebar-collapsed .bws-sidebar-badge-count {
            position: absolute;
            top: 6px;
            right: 12px;
            min-width: 8px;
            width: 8px;
            height: 8px;
            padding: 0;
            border-radius: 50%;
            font-size: 0;
            border: 1.5px solid #090c24;
        }

        /* Floating Tooltip Elegan saat Hover Ikon di Mode Collapsed */
        .bws-sidebar-collapsed .bws-sidebar-nav-item::after {
            content: attr(data-tooltip);
            position: absolute;
            left: calc(100% + 14px);
            top: 50%;
            transform: translateY(-50%) translateX(-6px);
            background: #090c24;
            color: #ffffff;
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 700;
            white-space: nowrap;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(250, 214, 5, 0.45);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.18s ease, transform 0.18s ease;
            z-index: 1099;
        }

        .bws-sidebar-collapsed .bws-sidebar-nav-item::before {
            content: '';
            position: absolute;
            left: calc(100% + 6px);
            top: 50%;
            transform: translateY(-50%) translateX(-6px);
            border-width: 5px;
            border-style: solid;
            border-color: transparent #090c24 transparent transparent;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.18s ease, transform 0.18s ease;
            z-index: 1099;
        }

        .bws-sidebar-collapsed .bws-sidebar-nav-item:hover::after,
        .bws-sidebar-collapsed .bws-sidebar-nav-item:hover::before {
            opacity: 1;
            transform: translateY(-50%) translateX(0);
        }

        /* Footer Sidebar saat Collapsed */
        .bws-sidebar-collapsed .bws-sidebar-footer {
            padding: 12px 4px;
            display: flex;
            justify-content: center;
        }

        .bws-sidebar-collapsed .bws-sidebar-footer .bws-user-meta,
        .bws-sidebar-collapsed .bws-sidebar-footer form {
            display: none !important;
        }

        .bws-sidebar-collapsed .bws-sidebar-user-avatar {
            margin: 0 auto;
        }

        /* ── PROFIL DROPDOWN MENU POJOK KANAN (PERSIS GAMBAR REFERENSI BWS) ── */
        .profile-popup-menu {
            width: 210px;
            border-radius: 12px;
            border: none;
            box-shadow: 0 12px 30px rgba(0,0,0,0.15);
            padding: 8px 0;
        }

        .profile-popup-item {
            display: flex;
            align-items: center;
            padding: 9px 20px;
            font-size: 0.88rem;
            color: #334155;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .profile-popup-item:hover {
            background-color: #f1f5f9;
            color: #0f172a;
        }

        .profile-popup-item i {
            width: 20px;
            font-size: 0.95rem;
            margin-right: 12px;
            color: #64748b;
        }

        .profile-popup-item.logout {
            color: #ef4444;
        }

        .profile-popup-item.logout i {
            color: #ef4444;
        }

        .profile-popup-item.logout:hover {
            background-color: #fef2f2;
        }

        /* ── KONTEN AREA ── */
        .admin-main-container {
            padding: 20px 24px 40px;
            width: 100%;
            max-width: 100%;
        }

        /* ── TEMA FLOATING PILL MINIMALIS (SESUAI REFERENSI USER) ── */
        :root {
            --bws-bg-page: #f2f2ee;
        }
        body,
        .bws-admin-wrapper,
        .admin-main-body {
            background-color: #f2f2ee !important;
        }
        .bws-sidebar-pill-footer {
            display: none;
        }

        @media (min-width: 992px) {
            .bws-sidebar {
                width: 74px !important;
                top: 16px;
                left: 16px;
                bottom: 16px;
                height: calc(100vh - 32px);
                background: #ffffff !important;
                border-radius: 999px;
                border: 1px solid #e7e5df !important;
                box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08) !important;
                padding: 14px 0 12px;
                align-items: center;
                overflow: hidden;
                transition: width 0.24s cubic-bezier(0.16, 1, 0.3, 1), border-radius 0.24s ease, box-shadow 0.24s ease !important;
            }
            .bws-sidebar:hover {
                width: 238px !important;
                border-radius: 26px;
                box-shadow: 0 18px 42px rgba(15, 23, 42, 0.14) !important;
                align-items: stretch;
                padding: 14px 12px 12px;
            }
            .bws-sidebar-brand {
                height: auto !important;
                padding: 0 0 10px !important;
                background: transparent !important;
                border-bottom: none !important;
                justify-content: center;
                gap: 10px;
            }
            .bws-sidebar:hover .bws-sidebar-brand {
                justify-content: flex-start;
                padding: 0 8px 12px !important;
            }
            .bws-sidebar-brand .logo-frame {
                margin-right: 0 !important;
                width: 40px !important;
                height: 40px !important;
            }
            .bws-sidebar-brand-text,
            .bws-sidebar-instansi-badge,
            .bws-sidebar-section-title,
            .bws-sidebar-label,
            .bws-sidebar-tag-gis {
                display: none !important;
            }
            .bws-sidebar:hover .bws-sidebar-brand-text {
                display: flex !important;
            }
            .bws-sidebar:hover .bws-sidebar-brand-title {
                color: #10143a !important;
                font-size: 1rem !important;
            }
            .bws-sidebar:hover .bws-sidebar-brand-sub {
                color: #d97706 !important;
                font-size: 0.65rem !important;
            }
            .bws-sidebar-nav-scroll {
                padding: 6px 0 !important;
                width: 100%;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 6px;
                overflow-y: auto;
                overflow-x: hidden;
            }
            .bws-sidebar:hover .bws-sidebar-nav-scroll {
                align-items: stretch;
            }
            .bws-sidebar-nav-item {
                width: 46px !important;
                height: 46px !important;
                min-height: 46px;
                padding: 0 !important;
                margin: 0 !important;
                border-radius: 50% !important;
                border-left: 0 !important;
                display: flex !important;
                align-items: center;
                justify-content: center;
                color: #334155 !important;
                background: transparent !important;
                position: relative;
                transition: background 0.18s ease, color 0.18s ease, width 0.22s ease, border-radius 0.22s ease;
            }
            .bws-sidebar:hover .bws-sidebar-nav-item {
                width: 100% !important;
                height: 44px !important;
                min-height: 44px;
                border-radius: 999px !important;
                justify-content: flex-start !important;
                padding: 0 14px !important;
                gap: 12px;
            }
            .bws-sidebar:hover .bws-sidebar-label {
                display: inline-block !important;
                font-size: 0.83rem;
                font-weight: 700;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                color: inherit !important;
            }
            .bws-sidebar-nav-item::before {
                display: none !important;
            }
            .bws-sidebar-nav-item:hover {
                background: #f1f5f9 !important;
                color: #181a1f !important;
            }
            .bws-sidebar-nav-item.active {
                background: #181a1f !important;
                color: #ffffff !important;
                border-left: 0 !important;
                box-shadow: 0 6px 16px rgba(24, 26, 31, 0.22);
            }
            .bws-sidebar-icon {
                width: 20px !important;
                text-align: center;
                flex-shrink: 0;
                margin: 0 !important;
                font-size: 1.02rem !important;
                color: inherit !important;
            }
            .bws-sidebar-badge-count {
                position: absolute;
                top: 4px;
                right: 4px;
                min-width: 16px;
                height: 16px;
                padding: 0 4px;
                font-size: 0.62rem;
                line-height: 16px;
                border-radius: 999px;
                background: #ef4444 !important;
                color: #fff !important;
            }
            .bws-sidebar:hover .bws-sidebar-badge-count {
                position: static;
                margin-left: auto;
            }
            .bws-sidebar-pill-footer {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 6px;
                padding-top: 8px;
                border-top: 1px solid #f1f5f9;
                width: 100%;
            }
            .bws-sidebar:hover .bws-sidebar-pill-footer {
                align-items: stretch;
            }
            .bws-pill-avatar {
                width: 40px;
                height: 40px;
                border-radius: 50%;
                overflow: hidden;
                border: 2px solid #e2e8f0;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #181a1f;
                color: #ffffff;
                font-weight: 800;
                font-size: 0.85rem;
                margin-top: 4px;
                text-decoration: none !important;
                flex-shrink: 0;
            }
            .bws-pill-avatar-wrap {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
                text-decoration: none !important;
                padding: 2px 4px;
            }
            .bws-sidebar:hover .bws-pill-avatar-wrap {
                justify-content: flex-start;
                padding: 4px 10px;
            }
            .bws-pill-avatar-name {
                display: none;
                font-size: 0.8rem;
                font-weight: 700;
                color: #1e293b;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .bws-sidebar:hover .bws-pill-avatar-name {
                display: block;
            }
            .admin-main-body,
            .bws-sidebar-collapsed .admin-main-body {
                margin-left: 106px !important;
            }
            .bws-desktop-toggle {
                display: none !important;
            }
            .bws-topbar-primary {
                margin: 16px 24px 0;
                border-radius: 20px;
                border: 1px solid #e7e5df !important;
                border-bottom: 1px solid #e7e5df !important;
                height: 68px !important;
                min-height: 68px !important;
                padding: 0 22px !important;
                box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04) !important;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="{{ request()->routeIs('admin.dashboard', 'dashboard', 'admin.index') ? 'dashboard-page' : '' }}">
    @php
        $topbarPageLabel = match (true) {
            request()->routeIs('admin.dashboard', 'dashboard', 'admin.index') => 'Ringkasan Spasial',
            request()->routeIs('admin.preview-peta') => 'Peta Spasial',
            request()->routeIs('admin.superadmin.precheck') => 'Cek File GIS',
            request()->routeIs('admin.kelola-gis', 'admin.data-gis') => 'Master Data GIS',
            request()->routeIs('admin.review.*') => 'Verifikasi File',
            request()->routeIs('admin.submissions.*') => 'Upload & Status File',
            request()->routeIs('admin.staff.precheck') => 'Cek File GIS',
            request()->routeIs('admin.staff.active-files') => 'Data Spasial Aktif',
            request()->routeIs('admin.staff.activities') => 'Aktivitas Saya',
            request()->routeIs('users.*') => 'Manajemen Pengguna',
            request()->routeIs('admin.activity-logs*') => 'Log Aktivitas',
            request()->routeIs('admin.notifications.*') => 'Notifikasi',
            request()->routeIs('profile*') => 'Pengaturan Akun',
            default => 'Panel Administrasi',
        };
    @endphp

    <div class="bws-admin-wrapper">
        <!-- Backdrop Gelap untuk Tampilan Mobile -->
        <div class="bws-sidebar-backdrop" id="bwsSidebarBackdrop"></div>

        <!-- ═══ 1. SIDEBAR FIXED DARK NAVY (OPSI 2: ELEGAN & BERWIBAWA) ═══ -->
        <aside class="bws-sidebar" id="bwsSidebar">
            <!-- Header Brand di Sidebar -->
            <a href="{{ route('admin.dashboard') }}" class="bws-sidebar-brand" title="SIPDIRA Spasial BWS Kalimantan I">
                <div class="logo-frame">
                    <img src="{{ asset('img/logo-pu.svg') }}" alt="Logo Kementerian PU" style="width: 38px; height: 38px; object-fit: contain;">
                </div>
                <div class="bws-sidebar-brand-text">
                    <span class="bws-sidebar-brand-title">SIPDIRA</span>
                    <span class="bws-sidebar-brand-sub">SPASIAL</span>
                </div>
            </a>

            <!-- Sub-label Instansi Resmi -->
            <div class="bws-sidebar-instansi-badge">
                <i class="fas fa-water text-warning"></i> BWS KALIMANTAN I
            </div>

            <!-- Scrollable Navigation Items -->
            <div class="bws-sidebar-nav-scroll">
                <!-- 1. NAVIGASI UTAMA -->
                <div class="bws-sidebar-section-title">Navigasi Utama</div>

                <!-- Dashboard -->
                <a href="{{ route('admin.dashboard') }}" class="bws-sidebar-nav-item {{ request()->routeIs('admin.dashboard', 'dashboard', 'admin.index') ? 'active' : '' }}" data-tooltip="Dashboard">
                    <div class="bws-sidebar-icon"><i class="fas fa-th-large"></i></div>
                    <span class="bws-sidebar-label">Dashboard</span>
                </a>

                <!-- Peta Spasial -->
                <a href="{{ route('admin.preview-peta') }}" class="bws-sidebar-nav-item {{ request()->routeIs('admin.preview-peta') ? 'active' : '' }}" data-tooltip="Peta Spasial (GIS)" title="Buka Halaman Peta Spasial Layar Penuh">
                    <div class="bws-sidebar-icon"><i class="fas fa-map-marked-alt"></i></div>
                    <span class="bws-sidebar-label">Peta Spasial</span>
                    <span class="bws-sidebar-tag-gis">GIS</span>
                </a>

                <!-- 2. MANAJEMEN DATA -->
                <div class="bws-sidebar-section-title">Manajemen Data</div>

                <!-- Master Data GIS (Khusus Super Admin) -->
                @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->role === 'superadmin'))
                <a href="{{ route('admin.kelola-gis') }}" class="bws-sidebar-nav-item {{ request()->routeIs('admin.kelola-gis', 'admin.data-gis') ? 'active' : '' }}" data-tooltip="Master Data GIS">
                    <div class="bws-sidebar-icon"><i class="fas fa-layer-group"></i></div>
                    <span class="bws-sidebar-label">Master Data GIS</span>
                </a>
                <a href="{{ route('admin.superadmin.precheck') }}"
                   class="bws-sidebar-nav-item {{ request()->routeIs('admin.superadmin.precheck') ? 'active' : '' }}"
                   data-tooltip="Cek File GIS">
                    <div class="bws-sidebar-icon"><i class="fas fa-vial"></i></div>
                    <span class="bws-sidebar-label">Cek File GIS</span>
                </a>
                @endif

                <!-- Verifikasi / Upload & Status File -->
                @php
                    $isSA = auth()->check() && auth()->user()->isSuperAdmin();
                    $pendingCount = auth()->check() ? \App\Models\FileSubmission::when(!$isSA, fn($q) => $q->where('user_id', auth()->id()))->where('status','pending')->count() : 0;
                    $subMenuLabel = $isSA ? 'Verifikasi File' : 'Upload & Status File';
                    $subMenuIcon  = $isSA ? 'fa-shield-alt' : 'fa-cloud-upload-alt';
                @endphp
                <a href="{{ $isSA ? route('admin.review.index') : route('admin.submissions.index') }}"
                   class="bws-sidebar-nav-item {{ request()->routeIs('admin.submissions.*', 'admin.review.*') ? 'active' : '' }}"
                   data-tooltip="{{ $subMenuLabel }}">
                    <div class="bws-sidebar-icon"><i class="fas {{ $subMenuIcon }}"></i></div>
                    <span class="bws-sidebar-label">{{ $subMenuLabel }}</span>
                    @if($pendingCount > 0)
                    <span class="bws-sidebar-badge-count">{{ $pendingCount }}</span>
                    @endif
                </a>

                @if(!$isSA)
                <!-- Alat Bantu & Riwayat Khusus Staff Admin -->
                <a href="{{ route('admin.staff.precheck') }}"
                   class="bws-sidebar-nav-item {{ request()->routeIs('admin.staff.precheck') ? 'active' : '' }}"
                   data-tooltip="Cek File GIS">
                    <div class="bws-sidebar-icon"><i class="fas fa-vial"></i></div>
                    <span class="bws-sidebar-label">Cek File GIS</span>
                </a>

                <a href="{{ route('admin.staff.active-files') }}"
                   class="bws-sidebar-nav-item {{ request()->routeIs('admin.staff.active-files') ? 'active' : '' }}"
                   data-tooltip="Data Spasial Aktif">
                    <div class="bws-sidebar-icon"><i class="fas fa-layer-group"></i></div>
                    <span class="bws-sidebar-label">Data Spasial Aktif</span>
                </a>

                <a href="{{ route('admin.staff.activities') }}"
                   class="bws-sidebar-nav-item {{ request()->routeIs('admin.staff.activities') ? 'active' : '' }}"
                   data-tooltip="Aktivitas Saya">
                    <div class="bws-sidebar-icon"><i class="fas fa-history"></i></div>
                    <span class="bws-sidebar-label">Aktivitas Saya</span>
                </a>
                @endif

                <!-- 3. ADMINISTRASI & SISTEM (SUPER ADMIN) -->
                @if(Auth::check() && (Auth::user()->isSuperAdmin() || Auth::user()->role === 'superadmin'))
                <div class="bws-sidebar-section-title">Pengaturan & Audit</div>

                <!-- Manajemen User -->
                <a href="{{ route('users.index') }}" class="bws-sidebar-nav-item {{ request()->routeIs('users.*') ? 'active' : '' }}" data-tooltip="Manajemen User">
                    <div class="bws-sidebar-icon"><i class="fas fa-user-friends"></i></div>
                    <span class="bws-sidebar-label">Manajemen User</span>
                </a>

                <!-- Log Aktivitas -->
                <a href="{{ route('admin.activity-logs') }}" class="bws-sidebar-nav-item {{ request()->routeIs('admin.activity-logs*') ? 'active' : '' }}" data-tooltip="Log Aktivitas">
                    <div class="bws-sidebar-icon"><i class="fas fa-history"></i></div>
                    <span class="bws-sidebar-label">Log Aktivitas</span>
                </a>
                @endif
            </div>

            <!-- Footer Pill (Pengaturan, Logout, Avatar Profil) -->
            @if(Auth::check())
            <div class="bws-sidebar-pill-footer">
                <a href="{{ route('profile') }}"
                   class="bws-sidebar-nav-item {{ request()->routeIs('profile*') ? 'active' : '' }}"
                   data-tooltip="Pengaturan Akun">
                    <div class="bws-sidebar-icon"><i class="fas fa-cog"></i></div>
                    <span class="bws-sidebar-label">Pengaturan Akun</span>
                </a>
                <a href="#logoutConfirmModal"
                   class="bws-sidebar-nav-item"
                   data-toggle="modal"
                   data-target="#logoutConfirmModal"
                   data-tooltip="Keluar (Logout)">
                    <div class="bws-sidebar-icon"><i class="fas fa-sign-out-alt"></i></div>
                    <span class="bws-sidebar-label">Keluar</span>
                </a>
                <a href="{{ route('profile') }}" class="bws-pill-avatar-wrap" title="{{ Auth::user()->name }}">
                    <span class="bws-pill-avatar">
                        @if(Auth::user()->avatar ?? false)
                            <img src="{{ asset('storage/' . Auth::user()->avatar) }}" alt="{{ Auth::user()->name }}" style="width:100%;height:100%;object-fit:cover;">
                        @else
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        @endif
                    </span>
                    <span class="bws-pill-avatar-name">{{ Auth::user()->name }}</span>
                </a>
            </div>
            @endif
        </aside>

        <!-- ═══ 2. KONTEN AREA KANAN (TOPBAR + MAIN CONTENT) ═══ -->
        <div class="admin-main-body">
            <!-- ═══ TOPBAR UTAMA ATAS (Desain Bersih, Elegan, Profesional) ═══ -->
            <header class="bws-topbar-primary">
                <div class="d-flex align-items-center" style="gap: 12px;">
                    <!-- Tombol Hamburger Mobile -->
                    <button type="button" class="bws-mobile-toggle" id="bwsMobileToggle" aria-label="Buka Menu Sidebar">
                        <i class="fas fa-bars"></i>
                    </button>

                    <!-- Tombol Ciutkan / Tampilkan Menu Desktop (Hide/Show Icon Only) -->
                    <button type="button" class="bws-desktop-toggle d-none d-lg-inline-flex" id="bwsDesktopToggle" title="Sembunyikan / Tampilkan Label Menu (Ciutkan Sidebar)">
                        <i class="fas fa-bars"></i>
                    </button>

                    <div class="bws-topbar-breadcrumb" aria-label="Lokasi halaman">
                        <span class="font-weight-bold text-dark">SIPDIRA</span>
                        <span class="separator">/</span>
                        <span class="current">{{ $topbarPageLabel }}</span>
                    </div>
                </div>

                <!-- Tombol Aksi & Profil Petugas -->
                <div class="bws-topbar-actions" style="flex-shrink: 0; gap: 10px;">
                    <!-- Tanggal & Jam Live (Tata Letak 2 Baris Profesional & Simetris) -->
                    <div id="adminLiveClockBadge" class="d-none d-lg-flex flex-column justify-content-center text-right pr-3 mr-1"
                         style="line-height: 1.25; white-space: nowrap; flex-shrink: 0; border-right: 1px solid #e2e8f0; font-variant-numeric: tabular-nums;">
                        <div class="font-weight-bold text-dark" style="font-size: 0.88rem; letter-spacing: 0.2px; font-family: 'Plus Jakarta Sans', sans-serif;">
                            <span id="adminLiveClockTime">--:--:--</span>
                            <span class="text-primary font-weight-bold" style="font-size: 0.72rem; margin-left: 2px;">WIB</span>
                        </div>
                        <div id="adminLiveClockDate" class="text-muted" style="font-size: 0.71rem; font-weight: 500;">
                            Memuat tanggal...
                        </div>
                    </div>

                    <!-- Fullscreen Toggle -->
                    <a href="#" class="bws-action-icon d-none d-sm-flex" onclick="toggleFullScreen(event)" title="Layar Penuh">
                        <i class="fas fa-expand"></i>
                    </a>

                    <!-- ═══ NOTIFIKASI TERPUSAT — SATU LONCENG UNTUK SEMUA ═══ -->
                    @if(Auth::check())
                    @php
                        // Notifikasi dari sistem verifikasi file (db)
                        $unreadNotifs = \App\Models\Notification::where('user_id', Auth::id())
                            ->where('is_read', false)
                            ->latest()
                            ->take(5)
                            ->get();
                        $unreadCount = \App\Models\Notification::where('user_id', Auth::id())->where('is_read', false)->count();

                        // Log aktivitas (hanya tampil di dropdown jika superadmin)
                        $recentLogs = Auth::user()->isSuperAdmin() ? \App\Helpers\ActivityLogger::getRecent(4) : [];
                        $countLogs  = count($recentLogs);

                        // Total badge = unread notif saja (lebih akurat)
                        $totalBadge = $unreadCount;
                    @endphp
                    <div class="dropdown no-arrow position-relative" id="bellDropdownWrapper">
                        <!-- Tombol Lonceng -->
                        <a class="bws-action-icon position-relative"
                           href="#"
                           id="bellDropdownToggle"
                           role="button"
                           data-toggle="dropdown"
                           aria-haspopup="true"
                           aria-expanded="false"
                           title="Pusat Notifikasi">
                            <i class="fas fa-bell"></i>
                            @if($totalBadge > 0)
                            <span class="bws-notif-badge" id="bellBadgeCount">{{ $totalBadge > 99 ? '99+' : $totalBadge }}</span>
                            @endif
                        </a>

                        <!-- Dropdown Panel Notifikasi -->
                        <div class="dropdown-menu dropdown-menu-right shadow-lg border-0 animated--grow-in mt-2 p-0"
                             aria-labelledby="bellDropdownToggle"
                             style="border-radius:16px;min-width:360px;max-width:400px;overflow:hidden;z-index:1060;box-shadow:0 12px 36px rgba(15,23,42,0.18)!important;">

                            <!-- Header -->
                            <div class="d-flex align-items-center justify-content-between px-4 py-3 border-bottom"
                                 style="background:linear-gradient(135deg,#10143a 0%,#1c2262 100%);">
                                <div class="d-flex align-items-center" style="gap:10px;">
                                    <div style="width:30px;height:30px;background:rgba(250,214,5,0.2);border-radius:8px;display:flex;align-items:center;justify-content:center;">
                                        <i class="fas fa-bell" style="color:#fad605;font-size:0.85rem;"></i>
                                    </div>
                                    <div>
                                        <div class="font-weight-bold text-white" style="font-size:0.88rem;line-height:1.1;">Pusat Notifikasi</div>
                                        <div style="font-size:0.68rem;color:rgba(255,255,255,0.6);">{{ Auth::user()->name }}</div>
                                    </div>
                                </div>
                                <div id="bellHeaderActions">
                                    @if($unreadCount > 0)
                                    <button type="button" onclick="markAllNotificationsAsRead(event)"
                                            class="btn btn-xs py-1 px-2 font-weight-bold shadow-sm"
                                            style="background:#ef4444;color:#fff;font-size:0.68rem;border-radius:10px;border:none;cursor:pointer;transition:all 0.15s ease;"
                                            title="Klik untuk tandai semua sudah dibaca & bersihkan daftar">
                                        <i class="fas fa-check-double mr-1"></i> <span id="bellUnreadText">{{ $unreadCount }} Tandai Dibaca</span>
                                    </button>
                                    @else
                                    <span style="background:rgba(255,255,255,0.1);color:rgba(255,255,255,0.7);font-size:0.68rem;font-weight:600;padding:3px 8px;border-radius:10px;">
                                        Semua terbaca
                                    </span>
                                    @endif
                                </div>
                            </div>

                            <div style="max-height:380px;overflow-y:auto;" id="bellDropdownBody">

                                <!-- Notifikasi Verifikasi File (HANYA YANG BELUM DIBACA / PENDING) -->
                                <div id="verifikasiFileSection" style="{{ $unreadNotifs->isEmpty() ? 'display:none;' : '' }}">
                                    <div class="px-3 pt-3 pb-1 d-flex align-items-center justify-content-between">
                                        <span style="font-size:0.68rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.8px;">Verifikasi File</span>
                                        <a href="javascript:void(0)" onclick="markAllNotificationsAsRead(event)" style="font-size:0.7rem;color:#3b82f6;text-decoration:none;">
                                            Tandai semua dibaca
                                        </a>
                                    </div>
                                    <div id="notifListContainer">
                                        @foreach($unreadNotifs as $notif)
                                        @php
                                            $nIcon  = match($notif->type) { 'new_upload'=>'fa-cloud-upload-alt','approved'=>'fa-check-circle','rejected'=>'fa-times-circle',default=>'fa-bell' };
                                            $nColor = match($notif->type) { 'new_upload'=>'#3b82f6','approved'=>'#059669','rejected'=>'#ef4444',default=>'#64748b' };
                                            $nBg    = match($notif->type) { 'new_upload'=>'#eff6ff','approved'=>'#ecfdf5','rejected'=>'#fef2f2',default=>'#f1f5f9' };
                                        @endphp
                                        <div id="notif-item-{{ $notif->id }}" class="notif-unread-item position-relative" style="border-bottom:1px solid #f1f5f9;transition:all 0.25s ease;">
                                            <div class="d-flex align-items-start px-3 py-2" style="gap:10px;background:#fafcff;">
                                                <a href="{{ route('admin.notifications.open', $notif->id) }}" class="d-flex align-items-start text-decoration-none flex-grow-1" style="gap:10px;">
                                                    <div style="width:34px;height:34px;background:{{ $nBg }};color:{{ $nColor }};border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:0.85rem;flex-shrink:0;margin-top:1px;">
                                                        <i class="fas {{ $nIcon }}"></i>
                                                    </div>
                                                    <div class="flex-grow-1" style="line-height:1.4;">
                                                        <div class="font-weight-bold text-dark" style="font-size:0.8rem;">
                                                            @if($notif->type==='new_upload') File Baru Menunggu Verifikasi
                                                            @elseif($notif->type==='approved') File Disetujui
                                                            @else File Ditolak
                                                            @endif
                                                        </div>
                                                        <div class="text-secondary" style="font-size:0.74rem;line-height:1.35;">{{ Str::limit($notif->message, 55) }}</div>
                                                        <div style="font-size:0.68rem;color:#94a3b8;margin-top:2px;">
                                                            <i class="far fa-clock mr-1"></i>{{ $notif->created_at->locale('id')->diffForHumans() }}
                                                            <span class="text-primary font-weight-bold ml-1">&bull; Klik untuk buka &raquo;</span>
                                                        </div>
                                                    </div>
                                                </a>
                                                <!-- Tombol Hapus/Tandai Dibaca Cepat -->
                                                <button type="button" class="btn btn-sm btn-light border-0 rounded-circle text-muted flex-shrink-0"
                                                        style="width:24px;height:24px;padding:0;display:flex;align-items:center;justify-content:center;font-size:0.75rem;margin-top:4px;"
                                                        onclick="dismissNotification(event, {{ $notif->id }})"
                                                        title="Tandai dibaca (hilangkan dari notifikasi)">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Empty state jika tidak ada unread notif dan tidak ada logs -->
                                <div id="notifEmptyState" class="text-center py-5 px-3" style="{{ ($unreadNotifs->isEmpty() && count($recentLogs) === 0) ? '' : 'display:none;' }}">
                                    <i class="fas fa-check-circle fa-2x mb-2 d-block" style="color:#10b981;opacity:0.5;"></i>
                                    <div class="font-weight-bold text-dark" style="font-size:0.85rem;">Tidak ada notifikasi baru</div>
                                    <div class="text-muted" style="font-size:0.74rem;">Semua sudah dibaca & sistem berjalan lancar.</div>
                                </div>

                                <!-- Log Aktivitas (hanya superadmin) -->
                                @if(Auth::user()->isSuperAdmin() && count($recentLogs) > 0)
                                <div class="px-3 pt-3 pb-1">
                                    <span style="font-size:0.68rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:0.8px;">Log Aktivitas Sistem</span>
                                </div>
                                @foreach($recentLogs as $log)
                                @php
                                    $act = strtolower($log['action'] ?? 'update');
                                    $lPalette = match($act) {
                                        'upload','upload_pending' => ['bg'=>'#ecfdf5','color'=>'#059669','icon'=>'fa-cloud-upload-alt'],
                                        'approve'   => ['bg'=>'#ecfdf5','color'=>'#059669','icon'=>'fa-check-circle'],
                                        'reject'    => ['bg'=>'#fef2f2','color'=>'#dc2626','icon'=>'fa-times-circle'],
                                        'delete'    => ['bg'=>'#fef2f2','color'=>'#dc2626','icon'=>'fa-trash-alt'],
                                        'restore'   => ['bg'=>'#eff6ff','color'=>'#1d4ed8','icon'=>'fa-undo'],
                                        'rename'    => ['bg'=>'#fffbeb','color'=>'#d97706','icon'=>'fa-pen'],
                                        'backup'    => ['bg'=>'#f0fdf4','color'=>'#15803d','icon'=>'fa-download'],
                                        default     => ['bg'=>'#f0fdf4','color'=>'#15803d','icon'=>'fa-database'],
                                    };
                                @endphp
                                <div class="d-flex align-items-start px-3 py-2" style="gap:10px;border-bottom:1px solid #f1f5f9;">
                                    <div style="width:34px;height:34px;background:{{ $lPalette['bg'] }};color:{{ $lPalette['color'] }};border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:0.82rem;flex-shrink:0;margin-top:1px;">
                                        <i class="fas {{ $lPalette['icon'] }}"></i>
                                    </div>
                                    <div class="flex-grow-1" style="line-height:1.4;">
                                        <div class="font-weight-bold text-dark" style="font-size:0.8rem;">{{ $log['user'] ?? 'Petugas' }}</div>
                                        <div class="text-muted" style="font-size:0.74rem;line-height:1.35;">{{ Str::limit($log['description'] ?? '-', 55) }}</div>
                                        <div style="font-size:0.68rem;color:#94a3b8;margin-top:2px;">
                                            {{ \Carbon\Carbon::parse($log['time'])->locale('id')->diffForHumans() }}
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                                @endif

                                <!-- Empty state -->
                                @if($unreadNotifs->isEmpty() && count($recentLogs) === 0)
                                <div class="text-center py-5 px-3">
                                    <i class="fas fa-check-circle fa-2x mb-2 d-block" style="color:#10b981;opacity:0.5;"></i>
                                    <div class="font-weight-bold text-dark" style="font-size:0.85rem;">Tidak ada notifikasi baru</div>
                                    <div class="text-muted" style="font-size:0.74rem;">Semua sudah terbaca & sistem berjalan normal.</div>
                                </div>
                                @endif
                            </div>

                            <!-- Footer -->
                            <div class="border-top" style="background:#f8fafc;">
                                <div class="d-flex" style="border-top:1px solid #e2e8f0;">
                                    <a href="{{ route('admin.notifications.index') }}"
                                       class="flex-fill text-center py-2 font-weight-bold text-primary text-decoration-none"
                                       style="font-size:0.78rem;border-right:1px solid #e2e8f0;transition:background 0.15s;"
                                       onmouseover="this.style.background='#eff6ff'" onmouseout="this.style.background='transparent'">
                                        <i class="fas fa-bell mr-1"></i> Semua Notifikasi
                                    </a>
                                    @if(Auth::user()->isSuperAdmin())
                                    <a href="{{ route('admin.activity-logs') }}"
                                       class="flex-fill text-center py-2 font-weight-bold text-secondary text-decoration-none"
                                       style="font-size:0.78rem;transition:background 0.15s;"
                                       onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='transparent'">
                                        <i class="fas fa-history mr-1"></i> Log Aktivitas
                                    </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Badge Info Profil (Non-Klik, karena Pengaturan & Logout sudah ada di Sidebar) -->
                    <div>
                        <div class="bws-user-trigger" style="cursor: default; pointer-events: none;" title="{{ Auth::user()->name ?? 'Petugas' }}">
                            <div class="position-relative">
                                <div class="bws-user-avatar-frame">
                                    @if(Auth::check() && Auth::user()->avatar_url)
                                        <img src="{{ Auth::user()->avatar_url }}" alt="Foto {{ Auth::user()->name }}" onerror="this.parentElement.classList.add('avatar-failed')">
                                        <span class="bws-avatar-fallback">{{ Auth::user()->initials ?? 'AB' }}</span>
                                    @else
                                        <span>{{ Auth::user()->initials ?? 'AB' }}</span>
                                    @endif
                                </div>
                                <span class="position-absolute" style="width: 9.5px; height: 9.5px; background: #10b981; border: 1.5px solid #ffffff; border-radius: 50%; bottom: -1px; right: -1px; box-shadow: 0 0 4px rgba(16, 185, 129, 0.6);" title="Status: Online / Aktif"></span>
                            </div>
                            <div class="bws-user-info justify-content-center">
                                <span class="bws-user-name" style="color: #d97706; font-weight: 800; font-size: 0.84rem; letter-spacing: 0.2px;">
                                    {{ Auth::user()->name ?? 'Petugas BWSK' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- ═══ 3. KONTEN UTAMA HALAMAN ═══ -->
            <main class="admin-main-container">
                @yield('content')
            </main>
        </div>
    </div>

    @if(Auth::check())
    <div class="modal fade" id="logoutConfirmModal" tabindex="-1" role="dialog" aria-labelledby="logoutConfirmTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered logout-confirm-dialog" role="document">
            <div class="modal-content logout-confirm-content">
                <div class="modal-header logout-confirm-header">
                    <span class="logout-confirm-icon" aria-hidden="true"><i class="fas fa-sign-out-alt"></i></span>
                    <div class="logout-confirm-copy">
                        <span class="logout-confirm-eyebrow">Konfirmasi keamanan</span>
                        <h5 class="logout-confirm-title" id="logoutConfirmTitle">Keluar dari akun?</h5>
                    </div>
                    <button type="button" class="close logout-confirm-close" data-dismiss="modal" aria-label="Tutup dialog">
                        <i class="fas fa-times" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="modal-body logout-confirm-body" id="logoutConfirmDescription">
                    <p class="logout-confirm-message">Apakah Anda yakin ingin keluar dari SIPDIRA Spasial?</p>
                    <div class="logout-confirm-note">
                        <i class="fas fa-info-circle" aria-hidden="true"></i>
                        <span>Sesi Anda akan diakhiri. Anda dapat masuk kembali kapan saja dengan akun Anda.</span>
                    </div>
                </div>
                <div class="modal-footer logout-confirm-footer">
                    <button type="button" class="btn logout-confirm-btn logout-confirm-stay" data-dismiss="modal">Tetap di sini</button>
                    <form action="{{ route('logout') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn logout-confirm-btn logout-confirm-submit"><i class="fas fa-sign-out-alt mr-2" aria-hidden="true"></i>Ya, keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Scripts -->
    <script src="{{ asset('sbadmin/vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('sbadmin/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <!-- shpjs: Otomatis membaca & mengekstrak file .zip Shapefile (ArcGIS/QGIS) ke GeoJSON -->
    <script src="https://cdn.jsdelivr.net/npm/shpjs@6.2.0/dist/shp.js"></script>
    <script>
        function toggleFullScreen(e) {
            if (e) e.preventDefault();
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {});
            } else {
                if (document.exitFullscreen) document.exitFullscreen();
            }
        }

        // Toggle Sidebar Navigasi (Desktop Hide/Show Icon-Only & Mobile Drawer)
        $(document).ready(function() {
            // Restore status preferensi collapsed dari LocalStorage
            var savedCollapsed = localStorage.getItem('bws_sidebar_collapsed');
            if (savedCollapsed === 'true' && window.innerWidth >= 992) {
                $('.bws-admin-wrapper').addClass('bws-sidebar-collapsed');
            }

            // Fungsi Toggle Desktop (Sembunyikan Label Teks, Tampilkan Hanya Ikon Fitur)
            function toggleDesktopSidebar() {
                var $wrapper = $('.bws-admin-wrapper');
                $wrapper.toggleClass('bws-sidebar-collapsed');
                var isCollapsed = $wrapper.hasClass('bws-sidebar-collapsed');
                localStorage.setItem('bws_sidebar_collapsed', isCollapsed ? 'true' : 'false');

                // Jika sedang membuka peta Leaflet, segarkan ukuran peta agar tidak terpotong
                if (window.leafletMap && typeof window.leafletMap.invalidateSize === 'function') {
                    setTimeout(function() { window.leafletMap.invalidateSize(); }, 320);
                }
            }

            $('#bwsDesktopToggle').on('click', function(e) {
                e.preventDefault();
                toggleDesktopSidebar();
            });

            // Mobile Sidebar Drawer Toggle
            $('#bwsMobileToggle').on('click', function(e) {
                e.preventDefault();
                $('#bwsSidebar').toggleClass('show');
                $('#bwsSidebarBackdrop').toggleClass('show');
            });

            $('#bwsSidebarBackdrop').on('click', function() {
                $('#bwsSidebar').removeClass('show');
                $(this).removeClass('show');
            });

            // Live Clock (WIB / Pontianak) di Topbar
            function updateAdminLiveClock() {
                var timeEl = document.getElementById('adminLiveClockTime');
                var dateEl = document.getElementById('adminLiveClockDate');
                if (!timeEl || !dateEl) return;
                var now = new Date();
                var tgl = now.toLocaleDateString('id-ID', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric',
                    timeZone: 'Asia/Pontianak'
                });
                var jam = now.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false,
                    timeZone: 'Asia/Pontianak'
                }).replace(/\./g, ':');
                timeEl.textContent = jam;
                dateEl.textContent = tgl;
            }
            updateAdminLiveClock();
            setInterval(updateAdminLiveClock, 1000);
        });

        // ─── Manajemen Notifikasi (Hilang saat dibaca) ───────────
        function updateNotifUI(remainingCount) {
            var $badge = $('#bellBadgeCount');
            if (remainingCount <= 0) {
                $badge.fadeOut(200, function() { $(this).remove(); });
                $('#bellHeaderActions').html('<span style="background:rgba(255,255,255,0.1);color:rgba(255,255,255,0.7);font-size:0.68rem;font-weight:600;padding:3px 8px;border-radius:10px;">Semua terbaca</span>');
                $('#verifikasiFileSection').slideUp(250);
                $('#notifEmptyState').fadeIn(250);
            } else {
                $badge.text(remainingCount > 99 ? '99+' : remainingCount);
                $('#bellUnreadText').text(remainingCount + ' Tandai Dibaca');
            }
        }

        function dismissNotification(e, notifId) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }

            var $item = $('#notif-item-' + notifId);
            $item.css({
                'transition': 'all 0.25s ease',
                'opacity': '0',
                'transform': 'translateX(30px)'
            });

            setTimeout(function() {
                $item.remove();
                var currentItems = $('#notifListContainer .notif-unread-item').length;
                updateNotifUI(currentItems);
            }, 250);

            var csrfToken = $('meta[name="csrf-token"]').attr('content');
            $.ajax({
                url: '/admin/notifications/' + notifId + '/read',
                type: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                dataType: 'json',
                success: function(res) {
                    if (res && typeof res.remaining !== 'undefined') {
                        updateNotifUI(res.remaining);
                    }
                }
            });
        }

        function markAllNotificationsAsRead(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }

            $('#notifListContainer .notif-unread-item').css({
                'transition': 'all 0.25s ease',
                'opacity': '0',
                'transform': 'translateX(30px)'
            });

            setTimeout(function() {
                $('#notifListContainer').empty();
                updateNotifUI(0);
            }, 250);

            var csrfToken = $('meta[name="csrf-token"]').attr('content');
            $.ajax({
                url: '{{ route("admin.notifications.read-all") }}',
                type: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                dataType: 'json',
                success: function() {
                    updateNotifUI(0);
                }
            });
        }
    </script>
    @stack('scripts')
</body>
</html>
