
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Admin - SIMASTA')</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>

        /* =====================================================
           SIMASTA ADMIN - BPS KOTA BATU
           MASTER DESIGN SYSTEM
        ===================================================== */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Reset di atas menghapus margin:auto bawaan <dialog>, yang membuat
           modal native tidak berada di tengah layar. Kembalikan di sini. */
        dialog:modal {
            margin: auto;
        }

        :root {

            /* WARNA UTAMA */

            --sa-primary: #2563eb;
            --sa-primary-hover: #1d4ed8;
            --sa-primary-soft: #eff6ff;

            --sa-heading: #163f71;
            --sa-text: #334155;
            --sa-text-dark: #1e293b;
            --sa-muted: #64748b;

            --sa-success: #059669;
            --sa-success-soft: #ecfdf5;

            --sa-warning: #ea580c;
            --sa-warning-soft: #fff1e1;

            --sa-danger: #dc2626;
            --sa-danger-soft: #fef2f2;

            --sa-purple: #7c3aed;
            --sa-purple-soft: #f0eaff;

            --sa-border: #e2e8f0;
            --sa-background: #f1f5f9;
            --sa-white: #ffffff;

            /* FONT DAN UKURAN */

            --sa-font: Arial, Helvetica, sans-serif;

            --sa-font-body: 13px;
            --sa-font-label: 12px;
            --sa-font-heading: 26px;
            --sa-font-panel: 17px;
            --sa-font-modal: 20px;

            --sa-radius-button: 9px;
            --sa-radius-card: 15px;
            --sa-radius-modal: 16px;

            /* SIDEBAR */

            --sb-w: 250px;

            --sb-blue: #1d5fa8;
            --sb-blue-dark: #12457f;

            --sb-green: #2fa266;

            --sb-orange: #f5a65b;
            --sb-orange-dark: #ee8a3a;

            /* KOMPATIBILITAS CSS LAMA */

            --neon: #34d399;
            --neon-dark: #10b981;
            --neon-soft: #d1fae5;

            --orange: #fb923c;
            --orange-dark: #f97316;
            --orange-soft: #ffedd5;

            --blue: #60a5fa;
            --blue-dark: #3b82f6;
            --blue-soft: #dbeafe;

            --navy: #1e293b;
            --navy-soft: #334155;

            --footer-bg: #1e3a5f;
        }

        html.sb-collapsed {
            --sb-w: 78px;
        }

        body {
            font-family: var(--sa-font);
            background: var(--sa-background);
            color: var(--sa-text);
            font-size: var(--sa-font-body);
            min-height: 100vh;
        }

        button,
        input,
        textarea,
        select {
            font-family: inherit;
        }

        button:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

        /* =====================================================
           SIDEBAR
        ===================================================== */

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;

            width: var(--sb-w);

            height: 100vh;

            z-index: 1000;

            display: flex;
            flex-direction: column;

            overflow: hidden;

            color: #ffffff;

            background:
                radial-gradient(
                    circle at 100% 0%,
                    rgba(47,162,102,.35) 0,
                    transparent 40%
                ),
                radial-gradient(
                    circle at 0% 100%,
                    rgba(245,166,91,.25) 0,
                    transparent 35%
                ),
                linear-gradient(
                    180deg,
                    var(--sb-blue) 0%,
                    var(--sb-blue-dark) 100%
                );

            transition: width .25s ease;
        }

        /* LOGO */

        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 12px;

            min-height: 80px;

            padding: 18px;

            border-bottom: 1px solid rgba(255,255,255,.15);

            flex-shrink: 0;

            white-space: nowrap;
        }

        .sidebar-logo img {
            width: 42px;
            height: 42px;

            object-fit: contain;

            flex-shrink: 0;

            filter: drop-shadow(
                0 2px 4px rgba(0,0,0,.25)
            );
        }

        .sidebar-logo-text {
            line-height: 1.3;
        }

        .sidebar-logo-text .name {
            font-size: 16px;
            font-weight: 700;
            color: #ffffff;
        }

        .sidebar-logo-text .sub {
            font-size: 10px;
            letter-spacing: .6px;

            color: rgba(255,255,255,.8);

            margin-top: 3px;
        }

        /* MENU */

        .sidebar-menu {
            list-style: none;

            padding: 12px;

            flex: 1;

            overflow-y: auto;
            overflow-x: hidden;

            scrollbar-width: thin;

            scrollbar-color:
                rgba(255,255,255,.28)
                transparent;
        }

        .sidebar-menu::-webkit-scrollbar {
            width: 5px;
        }

        .sidebar-menu::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,.28);
            border-radius: 10px;
        }

        .sidebar-menu li {
            margin-bottom: 4px;
        }

        .sidebar-menu a,
        .sb-toggle,
        .sb-submenu-toggle {

            display: flex;

            align-items: center;

            gap: 12px;

            width: 100%;

            min-height: 43px;

            padding: 11px 13px;

            color: #ffffff;

            text-decoration: none;

            border: 0;

            border-radius: 10px;

            background: transparent;

            font-size: 13px;

            font-weight: 500;

            font-family: inherit;

            white-space: nowrap;

            cursor: pointer;

            text-align: left;

            transition: background .2s ease;
        }

        .sidebar-menu i {

            width: 20px;

            text-align: center;

            font-size: 17px;

            flex-shrink: 0;
        }

        .sidebar-menu a:hover,
        .sb-toggle:hover,
        .sb-submenu-toggle:hover {

            background: rgba(255,255,255,.14);
        }

        .sidebar-menu a.active,
        .sb-submenu-toggle.active {

            background: linear-gradient(
                120deg,
                var(--sb-orange),
                var(--sb-orange-dark)
            );

            color: #ffffff;

            font-weight: 700;

            box-shadow:
                0 5px 14px rgba(238,138,58,.28);
        }

        .sidebar-menu a:focus-visible,
        .sidebar-menu button:focus-visible {

            outline: 2px solid #ffffff;

            outline-offset: -2px;
        }

        /* TOMBOL COLLAPSE */

        .sb-toggle {

            margin-bottom: 10px;

            border-bottom:
                1px solid rgba(255,255,255,.15);

            border-radius: 9px;
        }

        .sb-toggle i {

            transition: transform .25s ease;
        }

        /* SUBMENU MANAJEMEN MAGANG */

        .sb-submenu-chevron {

            margin-left: auto;

            font-size: 11px !important;

            transition: transform .2s ease;
        }

        .sb-submenu-toggle[aria-expanded="true"]
        .sb-submenu-chevron {

            transform: rotate(180deg);
        }

        .sb-submenu[hidden] {

            display: none !important;
        }

        .sidebar-menu .sb-submenu {

            list-style: none;

            padding: 6px 0 6px 15px;
        }

        .sidebar-menu .sb-submenu a {

            font-size: 12px;

            min-height: 39px;

            padding: 10px 9px;
        }

        .sidebar-menu .sb-submenu a i {

            font-size: 15px;
        }

        /* INFORMASI ADMIN */

        .sb-user {

            margin: 12px;

            padding: 14px;

            border-radius: 14px;

            background: rgba(255,255,255,.12);

            overflow: hidden;

            flex-shrink: 0;
        }

        .sb-user-top {

            display: flex;

            align-items: center;

            gap: 10px;

            margin-bottom: 12px;
        }

        .sb-avatar {

            width: 38px;

            height: 38px;

            display: grid;

            place-items: center;

            flex-shrink: 0;

            border-radius: 50%;

            background: var(--sb-green);

            overflow: hidden;

            color: #ffffff;

            font-size: 14px;

            font-weight: 700;
        }

        .sb-avatar img,
        .admin-top-avatar img {

            width: 100%;

            height: 100%;

            object-fit: cover;

            border-radius: 50%;
        }

        .sb-avatar img[hidden],
        .sb-avatar span[hidden],
        .admin-top-avatar img[hidden],
        .admin-top-avatar span[hidden] {

            display: none;
        }

        .sb-user-info {

            min-width: 0;
        }

        .sb-user-info b {

            display: block;

            font-size: 13px;

            overflow-wrap: anywhere;
        }

        .sb-user-info small {

            font-size: 10px;

            opacity: .85;

            overflow-wrap: anywhere;
        }

        .sb-badge {

            display: inline-block;

            padding: 3px 8px;

            margin-top: 5px;

            border-radius: 20px;

            background: var(--sb-orange);

            color: #5a3200;

            font-size: 10px;

            font-weight: 700;
        }

        /* LOGOUT */

        .logout-btn {

            width: 100%;

            display: flex;

            align-items: center;

            justify-content: center;

            gap: 8px;

            padding: 10px;

            border: 0;

            border-radius: 9px;

            background: rgba(255,255,255,.18);

            color: #ffffff;

            font-family: inherit;

            font-weight: 600;

            font-size: 12px;

            cursor: pointer;

            transition: .2s ease;
        }

        .logout-btn:hover {

            background: var(--sb-orange);

            color: #5a3200;
        }

        /* SIDEBAR COLLAPSED */

        html.sb-collapsed .sidebar-logo {

            justify-content: center;

            padding: 18px 0;
        }

        html.sb-collapsed .sidebar-logo-text,
        html.sb-collapsed .sidebar-menu span,
        html.sb-collapsed .sb-user-info,
        html.sb-collapsed .logout-btn span,
        html.sb-collapsed .sb-submenu-chevron {

            display: none;
        }

        html.sb-collapsed .sidebar-menu {

            padding: 12px 10px;
        }

        html.sb-collapsed .sidebar-menu a,
        html.sb-collapsed .sb-toggle,
        html.sb-collapsed .sb-submenu-toggle {

            justify-content: center;

            padding: 11px 0;
        }

        html.sb-collapsed .sb-submenu {

            display: none !important;
        }

        html.sb-collapsed .sb-toggle i {

            transform: rotate(180deg);
        }

        html.sb-collapsed .sb-user {

            padding: 10px;

            margin: 10px;
        }

        html.sb-collapsed .sb-user-top {

            justify-content: center;

            margin-bottom: 10px;
        }

        /* =====================================================
           MAIN CONTENT
        ===================================================== */

        .main {

            margin-left: var(--sb-w);

            min-width: 0;

            min-height: 100vh;

            transition: margin-left .25s ease;
        }

        .content {

            padding: 30px;

            min-width: 0;
        }

        /* =====================================================
           TOPBAR
        ===================================================== */

        .topbar {

            min-height: 75px;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 16px;

            padding: 12px 30px;

            border-bottom: 1px solid var(--sa-border);

            background: #ffffff;
        }

        .topbar-title {

            color: var(--sa-text-dark);

            font-size: 20px;

            font-weight: 700;

            line-height: 1.4;
        }

        .user-info {

            display: flex;

            align-items: center;

            gap: 12px;
        }

        .user-role {

            font-size: 13px;

            color: var(--sa-text);
        }

        .avatar {

            width: 40px;

            height: 40px;

            display: grid;

            place-items: center;

            overflow: hidden;

            border-radius: 50%;

            background: linear-gradient(
                120deg,
                var(--blue-dark),
                var(--neon-dark)
            );

            color: #ffffff;

            font-weight: 700;
        }

        .admin-top-controls {

            gap: 14px;

            flex-shrink: 0;
        }

        .admin-dropdown-container {

            position: relative;
        }

        .admin-icon-btn {

            width: 43px;

            height: 43px;

            display: grid;

            place-items: center;

            position: relative;

            border: 1px solid var(--sa-border);

            border-radius: 50%;

            background: #f8fafc;

            color: #1d5fa8;

            cursor: pointer;

            font-size: 19px;
        }

        .admin-icon-btn:hover,
        .admin-profile-button:hover {

            background: #eff6ff;
        }

        .admin-notif-count {

            position: absolute;

            right: -5px;

            top: -5px;

            min-width: 19px;

            height: 19px;

            display: grid;

            place-items: center;

            padding: 0 4px;

            border-radius: 12px;

            background: #ef4444;

            color: #ffffff;

            font-size: 10px;

            font-weight: 700;
        }

        .admin-profile-button {

            display: flex;

            align-items: center;

            gap: 11px;

            padding: 5px 7px;

            border: 0;

            border-radius: 12px;

            background: transparent;

            color: #193c63;

            cursor: pointer;

            font-family: inherit;
        }

        .admin-profile-name {

            max-width: 160px;

            overflow: hidden;

            text-overflow: ellipsis;

            white-space: nowrap;

            font-size: 13px;

            font-weight: 700;

            text-align: right;
        }

        .admin-profile-name small {

            display: block;

            font-size: 10px;

            font-weight: 500;

            color: #8494a6;

            margin-top: 3px;
        }

        .admin-top-avatar {

            flex-shrink: 0;

            width: 42px;

            height: 42px;

            background: #dbeafe;

            color: #1e5fa8;
        }

        .admin-chevron {

            font-size: 12px;

            color: #71839b;
        }

        /* =====================================================
           NOTIFIKASI DAN PROFIL
        ===================================================== */

        .admin-dropdown[hidden] {

            display: none !important;
        }

        .admin-dropdown {

            position: absolute;

            right: 0;

            top: calc(100% + 13px);

            width: min(355px, calc(100vw - 30px));

            background: #ffffff;

            border: 1px solid var(--sa-border);

            border-radius: 14px;

            box-shadow: 0 17px 50px rgba(26,52,84,.16);

            z-index: 1200;

            overflow: hidden;
        }

        .admin-dropdown-title {

            display: flex;

            flex-direction: column;

            gap: 5px;

            padding: 16px;

            border-bottom: 1px solid #edf2f6;
        }

        .admin-dropdown-title strong {

            font-size: 13px;

            color: #193c63;
        }

        .admin-dropdown-title small {

            font-size: 11px;

            color: #71839b;

            overflow-wrap: anywhere;
        }

        .admin-notif-list {

            max-height: 310px;

            overflow: auto;
        }

        .admin-notif-item {

            display: flex;

            align-items: flex-start;

            gap: 11px;

            padding: 12px 15px;

            border-bottom: 1px solid #f1f5f9;

            text-decoration: none;

            color: var(--sa-text);
        }

        .admin-notif-item:hover {

            background: #f4f9ff;
        }

        .admin-notif-mark {

            width: 32px;

            height: 32px;

            display: grid;

            place-items: center;

            flex-shrink: 0;

            background: #eff6ff;

            color: #245fa6;

            border-radius: 10px;
        }

        .admin-notif-detail {

            display: flex;

            flex-direction: column;

            flex: 1;

            gap: 4px;

            min-width: 0;
        }

        .admin-notif-detail strong {

            font-size: 12px;

            color: #193c63;
        }

        .admin-notif-detail small {

            font-size: 11px;

            color: #64748b;

            line-height: 1.5;

            overflow-wrap: anywhere;
        }

        .admin-notif-empty {

            text-align: center;

            padding: 25px 15px;

            color: #71839b;

            font-size: 12px;
        }

        .admin-notif-form {

            margin: 0;
        }

        .admin-notif-action {

            width: 100%;

            background: #ffffff;

            border: 0;

            text-align: left;

            font-family: inherit;

            cursor: pointer;
        }

        .admin-notif-action.is-unread {

            background: #eff6ff;
        }

        .admin-notif-action:focus-visible {

            outline: 2px solid #245fa6;

            outline-offset: -2px;
        }

        .admin-notif-unread-dot {

            width: 8px;

            height: 8px;

            background: var(--sa-primary);

            border-radius: 50%;

            flex-shrink: 0;

            margin-top: 5px;
        }

        .admin-notif-bottom {

            display: flex;

            align-items: center;

            justify-content: space-around;

            flex-wrap: wrap;

            gap: 6px;

            padding: 6px;

            border-top: 1px solid #edf2f6;
        }

        .admin-notif-bottom form {

            margin: 0;
        }

        .admin-notif-all {

            padding: 12px;

            border: 0;

            color: #245fa6;

            background: transparent;

            font-family: inherit;

            font-size: 11px;

            font-weight: 700;

            cursor: pointer;
        }

        .admin-notif-all:hover {

            text-decoration: underline;
        }

        .admin-dropdown-footer {

            display: flex;

            align-items: center;

            justify-content: center;

            gap: 8px;

            padding: 13px;

            color: #245fa6;

            font-size: 12px;

            font-weight: 700;

            text-decoration: none;

            background: #f8fbff;
        }

        .admin-profile-link {

            display: flex;

            align-items: center;

            gap: 10px;

            padding: 13px 16px;

            width: 100%;

            border: 0;

            background: #ffffff;

            color: var(--sa-text);

            font-size: 12px;

            font-weight: 600;

            text-align: left;

            text-decoration: none;

            cursor: pointer;
        }

        .admin-profile-link:hover {

            background: #f1f7ff;
        }

        .admin-profile-logout {

            color: #b91c1c;
        }

        .admin-mobile-trigger {

            display: none;

            width: 41px;

            height: 41px;

            place-items: center;

            background: #ffffff;

            border: 1px solid #dbe5ef;

            border-radius: 9px;

            color: #245fa6;

            font-size: 21px;

            cursor: pointer;

            flex-shrink: 0;
        }

        .admin-mobile-scrim {

            display: none;
        }

        .admin-dropdown-container button:focus-visible,
        .admin-mobile-trigger:focus-visible {

            outline: 2px solid #245fa6;

            outline-offset: 2px;
        }

        /* =====================================================
           DESIGN SYSTEM SIMASTA ADMIN
           DIGUNAKAN SELURUH NAVBAR
        ===================================================== */

        .sa-page,
        .sa-page * {

            box-sizing: border-box;
        }

        .sa-page {

            width: 100%;

            min-width: 0;

            font-family: var(--sa-font);

            font-size: var(--sa-font-body);

            color: var(--sa-text);

            line-height: 1.6;
        }

        .sa-page a {

            text-decoration: none;
        }

        /* HERO */

        .sa-hero {

            display: flex;

            align-items: center;

            justify-content: space-between;

            flex-wrap: wrap;

            gap: 16px;

            padding: 28px;

            margin-bottom: 20px;

            border: 1px solid #dce8f4;

            border-radius: 16px;

            background: linear-gradient(
                115deg,
                #ffffff 0%,
                #eef6ff 65%,
                #eaf8f0 100%
            );
        }

        .sa-hero h1 {

            margin: 0 0 9px;

            font-size: var(--sa-font-heading);

            font-weight: 700;

            line-height: 1.35;

            color: var(--sa-heading);
        }

        .sa-hero p {

            margin: 0;

            font-size: 13px;

            line-height: 1.7;

            color: var(--sa-muted);
        }

        .sa-hero-label {

            display: inline-flex;

            align-items: center;

            gap: 6px;

            margin-bottom: 10px;

            padding: 5px 11px;

            border: 1px solid #cce9da;

            border-radius: 20px;

            background: #f0fdf4;

            color: #047857;

            font-size: 10px;

            font-weight: 700;

            letter-spacing: .35px;
        }

        /* STATISTIK */

        .sa-stats {

            display: grid;

            grid-template-columns:
                repeat(4,minmax(0,1fr));

            gap: 15px;

            margin-bottom: 22px;
        }

        .sa-stat {

            display: flex;

            align-items: center;

            gap: 15px;

            min-width: 0;

            padding: 21px 18px;

            background: #ffffff;

            border: 1px solid var(--sa-border);

            border-radius: 14px;

            color: var(--sa-text);

            transition: .2s ease;
        }

        a.sa-stat:hover {

            border-color: #bfdbfe;

            transform: translateY(-2px);

            box-shadow:
                0 8px 20px rgba(15,23,42,.06);
        }

        .sa-stat-icon {

            width: 46px;

            height: 46px;

            display: grid;

            place-items: center;

            border-radius: 12px;

            flex-shrink: 0;

            font-size: 23px;
        }

        .sa-stat-content {

            min-width: 0;

            flex: 1;
        }

        .sa-stat-label {

            color: var(--sa-muted);

            font-size: 12px;

            line-height: 1.5;

            margin-bottom: 7px;
        }

        .sa-stat-value {

            color: var(--sa-text-dark);

            font-size: 26px;

            font-weight: 700;

            line-height: 1.1;
        }

        .sa-stat-description {

            margin-top: 7px;

            color: var(--sa-muted);

            font-size: 11px;

            line-height: 1.5;
        }

        .sa-icon-blue {
            background: #e8f0ff;
            color: #2563eb;
        }

        .sa-icon-green {
            background: #dff8eb;
            color: #059669;
        }

        .sa-icon-orange {
            background: #fff1e1;
            color: #ea580c;
        }

        .sa-icon-purple {
            background: #f0eaff;
            color: #7c3aed;
        }

        .sa-icon-red {
            background: #fef2f2;
            color: #dc2626;
        }

        /* GRID DAN PANEL */

        .sa-grid-2 {

            display: grid;

            grid-template-columns:
                minmax(0,1.4fr)
                minmax(0,1fr);

            gap: 20px;

            margin-bottom: 20px;
        }

        .sa-grid-equal {

            grid-template-columns:
                repeat(2,minmax(0,1fr));
        }

        .sa-panel {

            min-width: 0;

            padding: 24px;

            margin-bottom: 20px;

            background: #ffffff;

            border: 1px solid var(--sa-border);

            border-radius: var(--sa-radius-card);
        }

        .sa-grid-2 > .sa-panel {

            margin-bottom: 0;
        }

        .sa-panel-head {

            display: flex;

            align-items: flex-start;

            justify-content: space-between;

            flex-wrap: wrap;

            gap: 15px;

            margin-bottom: 20px;
        }

        .sa-panel h2 {

            color: var(--sa-heading);

            font-size: var(--sa-font-panel);

            font-weight: 700;

            line-height: 1.4;

            margin: 0 0 6px;
        }

        .sa-panel h2 i {

            color: var(--sa-primary);

            margin-right: 6px;
        }

        .sa-panel-description {

            color: var(--sa-muted);

            font-size: 12px;

            line-height: 1.6;

            margin: 0;
        }

        .sa-muted {

            color: var(--sa-muted);

            font-size: 11px;
        }

        .sa-link {

            color: var(--sa-primary);

            font-size: 12px;

            font-weight: 700;
        }

        .sa-link:hover {

            color: var(--sa-primary-hover);

            text-decoration: underline;
        }

        /* BUTTON */

        .sa-btn {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            min-height: 38px;

            padding: 10px 16px;

            border: 1px solid transparent;

            border-radius: var(--sa-radius-button);

            font-size: 12px;

            font-weight: 700;

            line-height: 1.4;

            white-space: nowrap;

            text-decoration: none;

            cursor: pointer;

            transition: .2s ease;
        }

        .sa-btn i {

            font-size: 14px;

            flex-shrink: 0;
        }

        .sa-btn-primary {

            background: var(--sa-primary);

            color: #ffffff;
        }

        .sa-btn-primary:hover:not(:disabled) {

            background: var(--sa-primary-hover);

            color: #ffffff;
        }

        .sa-btn-light {

            background: #ffffff;

            border-color: var(--sa-border);

            color: #475569;
        }

        .sa-btn-light:hover:not(:disabled) {

            background: #f8fafc;
        }

        .sa-btn-soft {

            background: var(--sa-primary-soft);

            color: var(--sa-primary);
        }

        .sa-btn-soft:hover:not(:disabled) {

            background: #dbeafe;
        }

        .sa-btn-success {

            background: #ecfdf5;

            border-color: #a7f3d0;

            color: #047857;
        }

        .sa-btn-success:hover:not(:disabled) {

            background: #dff8eb;
        }

        .sa-btn-danger {

            background: #fef2f2;

            border-color: #fecaca;

            color: #dc2626;
        }

        .sa-btn-danger:hover:not(:disabled) {

            background: #fee2e2;
        }

        .sa-btn-small {

            min-height: 34px;

            padding: 8px 11px;

            font-size: 11px;
        }

        .sa-btn:disabled {

            opacity: .45;

            cursor: not-allowed;
        }

        .sa-actions {

            display: flex;

            align-items: center;

            flex-wrap: wrap;

            gap: 8px;
        }

        /* FORM */

        .sa-input,
        .sa-select,
        .sa-textarea {

            display: block;

            width: 100%;

            min-height: 43px;

            padding: 11px 13px;

            background: #ffffff;

            color: var(--sa-text);

            border: 1px solid var(--sa-border);

            border-radius: 9px;

            font-size: 13px;

            font-family: inherit;

            outline: none;
        }

        .sa-input:focus,
        .sa-select:focus,
        .sa-textarea:focus {

            border-color: var(--sa-primary);

            box-shadow:
                0 0 0 3px rgba(37,99,235,.09);
        }

        .sa-textarea {

            min-height: 110px;

            resize: vertical;

            line-height: 1.7;
        }

        .sa-label {

            display: block;

            margin-bottom: 8px;

            color: #475569;

            font-size: 13px;

            font-weight: 600;
        }

        .sa-field {

            margin-bottom: 20px;
        }

        .sa-required {

            color: var(--sa-danger);
        }

        .sa-year-filter,
        .sa-filter {

            display: flex;

            align-items: center;

            gap: 10px;

            flex-wrap: wrap;
        }

        .sa-year-filter .sa-select {

            width: auto;

            min-width: 92px;

            min-height: 34px;

            padding: 7px 10px;

            font-size: 12px;
        }

        /* TABLE */

        .sa-table-wrap {

            width: 100%;

            overflow-x: auto;
        }

        .sa-table {

            width: 100%;

            min-width: 650px;

            border-collapse: collapse;
        }

        .sa-table th {

            padding: 14px 15px;

            background: #f8fafc;

            border-top: 1px solid var(--sa-border);

            border-bottom: 1px solid var(--sa-border);

            font-size: 11px;

            font-weight: 700;

            text-transform: uppercase;

            letter-spacing: .4px;

            text-align: left;

            color: var(--sa-muted);

            white-space: nowrap;
        }

        .sa-table td {

            padding: 16px 15px;

            border-bottom: 1px solid #f1f5f9;

            color: var(--sa-text);

            font-size: 12px;

            vertical-align: middle;
        }

        .sa-table tbody tr:hover {

            background: #f8fbff;
        }

        .sa-table tbody tr:last-child td {

            border-bottom: 0;
        }

        .sa-table-title {

            color: var(--sa-text-dark);

            font-size: 13px;

            font-weight: 700;
        }

        .sa-student {

            display: flex;

            align-items: center;

            gap: 12px;
        }

        .sa-avatar {

            display: grid;

            place-items: center;

            width: 41px;

            height: 41px;

            border-radius: 11px;

            flex-shrink: 0;

            background: #e8f0ff;

            color: #1d5fa8;

            font-size: 13px;

            font-weight: 700;
        }

        /* TABEL RINGKAS (Verifikasi Magang & Data Mahasiswa memakai ukuran yang sama) */

        .sa-table.sa-table-ringkas th { padding: 9px 10px; font-size: 10px; }
        .sa-table.sa-table-ringkas td { padding: 8px 10px; font-size: 11.5px; line-height: 1.4; }
        .sa-table.sa-table-ringkas .sa-table-title { font-size: 12px; line-height: 1.3; }
        .sa-table.sa-table-ringkas .sa-muted { font-size: 10.5px; line-height: 1.35; }
        .sa-table.sa-table-ringkas .sa-student { gap: 9px; }
        .sa-table.sa-table-ringkas .sa-avatar { width: 32px; height: 32px; border-radius: 9px; font-size: 11px; }
        .sa-table.sa-table-ringkas .sa-badge { padding: 3px 8px; font-size: 10.5px; }
        .sa-table.sa-table-ringkas .sa-btn-small { min-height: 30px; padding: 5px 10px; font-size: 11px; gap: 5px; }
        .sa-table.sa-table-ringkas .sa-actions { gap: 6px; }

        /* STATUS */

        .sa-badge {

            display: inline-flex;

            align-items: center;

            gap: 6px;

            padding: 7px 10px;

            border-radius: 7px;

            font-size: 11px;

            font-weight: 700;

            white-space: nowrap;
        }

        .sa-badge::before {

            content: "";

            width: 6px;

            height: 6px;

            border-radius: 50%;

            background: currentColor;

            flex-shrink: 0;
        }

        .sa-status-diproses,
        .sa-status-perlu_revisi,
        .sa-status-belum_mulai {

            color: #b45309;

            background: #fff1e1;
        }

        .sa-status-diverifikasi,
        .sa-status-berlangsung {

            color: #2563eb;

            background: #eff6ff;
        }

        .sa-status-diterima,
        .sa-status-selesai {

            color: #047857;

            background: #ecfdf5;
        }

        .sa-status-ditolak {

            color: #dc2626;

            background: #fef2f2;
        }

        .sa-status-default {

            color: #64748b;

            background: #f1f5f9;
        }

        /* RINGKASAN */

        .sa-summary-row {

            display: flex;

            align-items: center;

            gap: 10px;

            min-height: 42px;

            padding: 10px 0;

            color: var(--sa-text);

            border-bottom: 1px solid #f1f5f9;

            font-size: 13px;
        }

        a.sa-summary-row:hover {

            color: var(--sa-primary);
        }

        .sa-summary-row:last-child {

            border-bottom: 0;
        }

        .sa-summary-row span {

            flex: 1;
        }

        .sa-summary-row strong {

            color: var(--sa-text-dark);

            font-size: 13px;
        }

        .sa-dot {

            width: 9px;

            height: 9px;

            border-radius: 50%;

            flex-shrink: 0;
        }

        .sa-progress {

            height: 8px;

            background: #f1f5f9;

            border-radius: 20px;

            overflow: hidden;
        }

        .sa-progress-fill {

            height: 100%;

            background: var(--sa-primary);

            border-radius: 20px;
        }

        /* GRAFIK */

        .sa-chart-scroll {

            overflow-x: auto;
        }

        .sa-chart {

            display: flex;

            align-items: flex-end;

            gap: 8px;

            height: 180px;

            min-width: 320px;

            padding: 20px 0 4px;
        }

        .sa-chart-column {

            flex: 1;

            min-width: 0;

            display: flex;

            flex-direction: column;

            align-items: center;

            gap: 8px;
        }

        .sa-chart-track {

            height: 130px;

            width: 100%;

            display: flex;

            align-items: flex-end;

            justify-content: center;

            border-bottom: 1px solid var(--sa-border);
        }

        .sa-chart-bar {

            position: relative;

            width: 65%;

            max-width: 34px;

            min-width: 8px;

            border-radius: 7px 7px 0 0;

            background: linear-gradient(
                180deg,
                #60a5fa,
                #2563eb
            );
        }

        .sa-chart-bar.is-current {

            background: linear-gradient(
                180deg,
                #34d399,
                #059669
            );
        }

        .sa-chart-bar.is-zero {

            background: #e2e8f0;
        }

        .sa-chart-value {

            position: absolute;

            top: -20px;

            left: 50%;

            transform: translateX(-50%);

            color: var(--sa-text-dark);

            font-size: 11px;

            font-weight: 700;
        }

        .sa-chart-label {

            color: var(--sa-muted);

            font-size: 10px;
        }

        .sa-campus-row {

            margin-bottom: 15px;
        }

        .sa-campus-row:last-child {

            margin-bottom: 0;
        }

        .sa-campus-label {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 12px;

            font-size: 12px;

            margin-bottom: 7px;
        }

        .sa-campus-label span {

            overflow-wrap: anywhere;
        }

        .sa-campus-label strong {

            flex-shrink: 0;
        }

        /* ALERT */

        .sa-empty {

            padding: 30px 15px;

            text-align: center;

            color: var(--sa-muted);

            font-size: 12px;
        }

        .sa-empty i {

            display: block;

            font-size: 28px;

            color: #94a3b8;

            margin-bottom: 9px;
        }

        .sa-alert {

            padding: 14px 17px;

            border-radius: 10px;

            font-size: 13px;

            line-height: 1.6;

            margin-bottom: 18px;
        }

        .sa-alert-info {

            background: #eff6ff;

            border: 1px solid #bfdbfe;

            color: #1d4ed8;
        }

        .sa-alert-success {

            background: #ecfdf5;

            border: 1px solid #a7f3d0;

            color: #047857;
        }

        .sa-alert-error {

            background: #fef2f2;

            border: 1px solid #fecaca;

            color: #b91c1c;
        }

        /* MODAL DESIGN SYSTEM */

        .sa-modal {

            position: fixed;

            inset: 0;

            z-index: 9999;

            display: none;

            align-items: center;

            justify-content: center;

            padding: 20px;

            background: rgba(15,23,42,.54);
        }

        .sa-modal.is-open {

            display: flex;
        }

        .sa-dialog {

            width: 100%;

            max-width: 580px;

            max-height: calc(100vh - 40px);

            overflow-y: auto;

            background: #ffffff;

            border-radius: var(--sa-radius-modal);

            box-shadow:
                0 22px 65px rgba(15,23,42,.25);
        }

        .sa-dialog-wide {

            max-width: 720px;
        }

        .sa-dialog-head {

            display: flex;

            align-items: flex-start;

            justify-content: space-between;

            gap: 14px;

            padding: 22px 24px;

            border-bottom: 1px solid var(--sa-border);
        }

        .sa-dialog-head h3 {

            font-size: var(--sa-font-modal);

            font-weight: 700;

            color: var(--sa-heading);

            margin: 0 0 6px;
        }

        .sa-dialog-head p {

            font-size: 12px;

            line-height: 1.6;

            color: var(--sa-muted);
        }

        .sa-dialog-body {

            padding: 23px 24px;
        }

        .sa-dialog-footer {

            display: flex;

            align-items: center;

            justify-content: flex-end;

            flex-wrap: wrap;

            gap: 10px;

            padding: 17px 24px;

            border-top: 1px solid var(--sa-border);
        }

        .sa-close {

            width: 34px;

            height: 34px;

            display: grid;

            place-items: center;

            border: 0;

            border-radius: 8px;

            background: #f1f5f9;

            color: #64748b;

            font-size: 20px;

            cursor: pointer;

            flex-shrink: 0;
        }

        /* =====================================================
           KOMPATIBILITAS HALAMAN ADMIN LAMA

           Bagian ini dipertahankan agar halaman yang
           belum direvisi tidak mengalami kerusakan UI.
        ===================================================== */

        .welcome {

            margin-bottom: 25px;
        }

        .welcome h1 {

            font-size: 26px;

            margin-bottom: 8px;

            color: var(--navy);
        }

        .welcome p {

            color: #64748b;
        }

        .card {

            background: #ffffff;

            border: 1px solid #e5e7eb;

            border-radius: 14px;

            padding: 25px;

            margin-bottom: 20px;

            box-shadow:
                0 2px 10px rgba(15,23,42,.03);
        }

        .card h2 {

            font-size: 19px;

            margin-bottom: 8px;

            color: var(--navy);
        }

        .card-grid {

            display: grid;

            grid-template-columns:
                repeat(4,minmax(0,1fr));

            gap: 20px;
        }

        .stat-card {

            border-top: 3px solid var(--blue-dark);
        }

        .card-grid .stat-card:nth-child(1) {

            border-top-color: var(--blue-dark);
        }

        .card-grid .stat-card:nth-child(2) {

            border-top-color: var(--neon-dark);
        }

        .card-grid .stat-card:nth-child(3) {

            border-top-color: var(--orange-dark);
        }

        .card-grid .stat-card:nth-child(4) {

            border-top-color: var(--blue-dark);
        }

        .stat-card h3 {

            font-size: 13px;

            color: #64748b;

            margin-bottom: 14px;

            font-weight: 600;
        }

        .number {

            font-size: 30px;

            font-weight: 800;

            color: var(--navy);

            margin-bottom: 8px;
        }

        .card-grid .stat-card:nth-child(1) .number {

            color: var(--blue-dark);
        }

        .card-grid .stat-card:nth-child(2) .number {

            color: var(--neon-dark);
        }

        .card-grid .stat-card:nth-child(3) .number {

            color: var(--orange-dark);
        }

        .card-grid .stat-card:nth-child(4) .number {

            color: var(--blue-dark);
        }

        .stat-card p {

            color: #94a3b8;

            font-size: 12.5px;
        }

        .grid-2 {

            display: grid;

            grid-template-columns: 1fr;

            gap: 20px;
        }

        .panel-head {

            display: flex;

            align-items: baseline;

            justify-content: space-between;

            gap: 12px;

            margin-bottom: 18px;
        }

        .panel-head .total {

            color: var(--blue-dark);

            font-size: 20px;

            font-weight: 800;
        }

        .trend-chart {

            display: flex;

            align-items: flex-end;

            gap: 10px;

            height: 120px;

            padding-top: 22px;
        }

        .trend-bar-wrap {

            flex: 1;

            display: flex;

            flex-direction: column;

            align-items: center;

            gap: 8px;
        }

        .trend-bar {

            width: 100%;

            max-width: 36px;

            border-radius: 8px 8px 0 0;

            background: linear-gradient(
                180deg,
                var(--blue),
                var(--blue-dark)
            );

            position: relative;
        }

        .trend-bar.is-current {

            background: linear-gradient(
                180deg,
                var(--neon),
                var(--neon-dark)
            );
        }

        .trend-bar .val {

            position: absolute;

            top: -20px;

            left: 50%;

            transform: translateX(-50%);

            font-size: 11px;

            font-weight: 700;

            color: var(--navy);

            white-space: nowrap;
        }

        .trend-year {

            font-size: 11px;

            color: #94a3b8;
        }

        .campus-row {

            display: grid;

            grid-template-columns:
                130px 1fr 32px;

            align-items: center;

            gap: 10px;

            margin-bottom: 12px;

            font-size: 12.5px;
        }

        .campus-row .campus-name {

            color: var(--navy-soft);

            white-space: nowrap;

            overflow: hidden;

            text-overflow: ellipsis;
        }

        .campus-bar-track {

            background: #f1f5f9;

            border-radius: 20px;

            height: 10px;

            overflow: hidden;
        }

        .campus-bar-fill {

            height: 100%;

            border-radius: 20px;

            background: linear-gradient(
                90deg,
                var(--neon-dark),
                var(--blue-dark)
            );
        }

        .campus-row .campus-count {

            text-align: right;

            font-weight: 700;

            color: var(--navy);
        }

        .activity-list {

            display: flex;

            flex-direction: column;

            gap: 14px;
        }

        .activity-item {

            display: flex;

            gap: 12px;
        }

        .activity-icon {

            width: 32px;

            height: 32px;

            border-radius: 50%;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 14px;

            flex-shrink: 0;
        }

        .activity-icon.info {

            background: var(--blue-soft);

            color: var(--blue-dark);
        }

        .activity-icon.success {

            background: var(--neon-soft);

            color: var(--neon-dark);
        }

        .activity-icon.warning {

            background: var(--orange-soft);

            color: var(--orange-dark);
        }

        .activity-text p {

            font-size: 13.5px;

            color: var(--navy);
        }

        .activity-text span {

            font-size: 11.5px;

            color: #94a3b8;
        }

        .table-container {

            width: 100%;

            overflow-x: auto;
        }

        table {

            width: 100%;

            border-collapse: collapse;
        }

        table th {

            background: #f8fafc;

            text-align: left;

            padding: 13px 14px;

            font-size: 11.5px;

            text-transform: uppercase;

            letter-spacing: .4px;

            color: #64748b;

            border-bottom: 1px solid #e5e7eb;
        }

        table td {

            padding: 14px;

            font-size: 14px;

            border-bottom: 1px solid #f1f5f9;
        }

        .btn {

            display: inline-block;

            padding: 9px 15px;

            border: 0;

            border-radius: 7px;

            text-decoration: none;

            cursor: pointer;

            font-size: 14px;
        }

        .btn-primary {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            padding: 14px 24px;

            background: linear-gradient(
                120deg,
                var(--blue-dark),
                var(--neon-dark)
            );

            color: #ffffff;

            text-decoration: none;

            border-radius: 11px;

            font-size: 13px;

            font-weight: 600;

            border: 0;

            cursor: pointer;

            white-space: nowrap;

            box-shadow:
                0 8px 18px rgba(59,130,246,.2);
        }

        .btn-primary:hover {

            opacity: .92;
        }

        .btn-reset:hover {

            background: #d9dce1;
        }

        .btn-secondary {

            background: #e5e7eb;

            color: #374151;
        }

        .btn-secondary:disabled {

            opacity: .5;

            cursor: not-allowed;
        }

        .btn-danger {

            background: #dc2626;

            color: #ffffff;
        }

        .badge {

            display: inline-block;

            padding: 5px 11px;

            border-radius: 20px;

            font-size: 12px;

            font-weight: 700;
        }

        .badge-warning {

            background: var(--orange-soft);

            color: var(--orange-dark);
        }

        .badge-success {

            background: var(--neon-soft);

            color: var(--neon-dark);
        }

        .badge-info {

            background: var(--blue-soft);

            color: var(--blue-dark);
        }

        .badge-danger {

            background: #fee2e2;

            color: #991b1b;
        }

        .info-list {

            display: flex;

            flex-direction: column;

            gap: 15px;
        }

        .info-item {

            display: flex;

            justify-content: space-between;

            padding-bottom: 12px;

            border-bottom: 1px solid #f1f5f9;
        }

        .empty-state {

            text-align: center;

            padding: 50px 20px;

            color: #6b7280;
        }

        .empty-state h3 {

            margin-bottom: 8px;

            color: #374151;
        }

        .form-group {

            margin-bottom: 18px;
        }

        .form-group label {

            display: block;

            margin-bottom: 7px;

            font-weight: 600;

            color: var(--navy);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {

            width: 100%;

            padding: 11px 13px;

            border: 1px solid #d1d5db;

            border-radius: 8px;

            outline: none;

            font-family: inherit;

            background: #f8fafc;

            transition: .2s;
        }

        .form-group textarea {

            min-height: 120px;

            resize: vertical;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {

            border-color: var(--blue);

            background: #ffffff;

            box-shadow:
                0 0 0 3px rgba(96,165,250,.15);
        }

        .form-actions {

            display: flex;

            gap: 10px;

            margin-top: 20px;
        }

        /* =====================================================
           ACCESSIBILITY
        ===================================================== */

        .sa-page a:focus-visible,
        .sa-page button:focus-visible {

            outline: 2px solid var(--sa-primary);

            outline-offset: 3px;
        }

        /* =====================================================
           RESPONSIVE DESKTOP DAN TABLET
        ===================================================== */

        @media(min-width:900px) {

            .grid-2 {

                grid-template-columns: 1.3fr 1fr;
            }
        }

        @media(max-width:1200px) {

            .sa-stats {

                grid-template-columns:
                    repeat(2,minmax(0,1fr));
            }
        }

        @media(max-width:1000px) {

            .sa-grid-2 {

                grid-template-columns: 1fr;
            }

            .content {

                padding: 24px;
            }
        }

        @media(max-width:900px) {

            :root {

                --sb-w: 210px;
            }

            html.sb-collapsed {

                --sb-w: 78px;
            }

            .card-grid {

                grid-template-columns:
                    repeat(2,minmax(0,1fr));
            }

            .sidebar-menu a,
            .sb-submenu-toggle {

                font-size: 12px;

                gap: 9px;

                padding-left: 9px;

                padding-right: 9px;
            }

            .sidebar-menu .sb-submenu a {

                font-size: 11px;
            }
        }

        /* =====================================================
           RESPONSIVE MOBILE
        ===================================================== */

        @media(max-width:650px) {

            .sa-hero {

                padding: 20px;
            }

            .sa-hero h1 {

                font-size: 22px;
            }

            .sa-stats {

                grid-template-columns: 1fr;
            }

            .sa-panel {

                padding: 18px;
            }

            .sa-stat {

                padding: 18px;
            }

            .sa-panel-head {

                gap: 12px;
            }

            .sa-year-filter {

                width: 100%;
            }

            .sa-dialog {

                max-height: calc(100vh - 20px);
            }

            .sa-modal {

                padding: 10px;
            }

            .sa-dialog-head,
            .sa-dialog-body {

                padding: 18px;
            }

            .sa-dialog-footer {

                padding: 15px 18px;
            }
        }

        @media(max-width:600px) {

            .sidebar {

                display: flex !important;

                width: 260px !important;

                transform: translateX(-100%);

                visibility: hidden;

                transition:
                    transform .25s ease,
                    visibility .25s ease;

                z-index: 1300;
            }

            .sidebar.admin-mobile-visible {

                transform: translateX(0);

                visibility: visible;
            }

            .main,
            html.sb-collapsed .main {

                margin-left: 0;
            }

            .admin-mobile-trigger {

                display: grid;
            }

            .admin-mobile-scrim:not([hidden]) {

                display: block;

                position: fixed;

                inset: 0;

                background: rgba(15,23,42,.48);

                z-index: 1250;
            }

            html.sb-collapsed .sidebar-logo {

                justify-content: flex-start;

                padding: 18px;
            }

            html.sb-collapsed .sidebar-logo-text,
            html.sb-collapsed .sidebar-menu span,
            html.sb-collapsed .sb-user-info,
            html.sb-collapsed .logout-btn span {

                display: initial;
            }

            html.sb-collapsed .sidebar-menu {

                padding: 12px;
            }

            html.sb-collapsed .sidebar-menu a,
            html.sb-collapsed .sb-toggle,
            html.sb-collapsed .sb-submenu-toggle {

                justify-content: flex-start;

                padding: 10px 14px;
            }

            html.sb-collapsed .sb-submenu:not([hidden]) {

                display: block !important;
            }

            html.sb-collapsed .sb-submenu-chevron {

                display: inline !important;
            }

            html.sb-collapsed .sb-user-top {

                justify-content: flex-start;
            }

            .topbar {

                min-height: 65px;

                gap: 12px;

                padding: 10px 14px;
            }

            .topbar-title {

                flex: 1;

                font-size: 16px;
            }

            .admin-profile-name,
            .admin-chevron {

                display: none;
            }

            .admin-top-controls {

                gap: 8px;
            }

            .admin-dropdown {

                position: fixed;

                top: 72px;

                right: 12px;

                width: min(
                    355px,
                    calc(100vw - 24px)
                );
            }

            .content {

                padding: 15px;
            }

            .card-grid {

                grid-template-columns: 1fr;
            }
        }

        @media(prefers-reduced-motion:reduce) {

            .sidebar,
            .main,
            .sa-page *,
            .sa-stat {

                transition: none !important;
            }

            .sa-stat:hover {

                transform: none;
            }
        }

    </style>

    {{-- Memulihkan kondisi sidebar sebelumnya --}}

    <script>
        try {
            if (
                localStorage.getItem(
                    'simasta_sidebar_collapsed'
                ) === '1'
            ) {
                document.documentElement.classList.add(
                    'sb-collapsed'
                );
            }
        } catch (error) {}
    </script>

    @stack('styles')

</head>

<body>

@php

    /*
    |--------------------------------------------------------------------------
    | INFORMASI AKUN ADMIN
    |--------------------------------------------------------------------------
    */

    $adminAccount = auth()->user();

    $adminName = $adminAccount?->name
        ?? 'Administrator';

    $adminEmail = $adminAccount?->email
        ?? '';

    $adminInitial = mb_strtoupper(
        mb_substr($adminName, 0, 1)
    );

    /*
    |--------------------------------------------------------------------------
    | FOTO ADMIN
    |--------------------------------------------------------------------------
    */

    $adminPhotoPath = data_get(
        $adminAccount,
        'foto'
    ) ?: data_get(
        $adminAccount,
        'foto_profil'
    );

    $adminPhotoUrl = null;

    if (filled($adminPhotoPath)) {

        $path = ltrim(
            str_replace(
                '\\',
                '/',
                (string) $adminPhotoPath
            ),
            '/'
        );

        if (str_starts_with($path, 'storage/')) {

            $path = substr($path, 8);

        }

        if (
            filled($path)
            && !str_contains($path, '..')
            && !str_contains($path, "\0")
            && \Illuminate\Support\Facades\Storage::disk('public')
                ->exists($path)
        ) {

            // asset() memakai host permintaan, bukan APP_URL.
            $adminPhotoUrl = asset('storage/' . $path);

        }
    }

    /*
    |--------------------------------------------------------------------------
    | NOTIFIKASI ADMIN
    |--------------------------------------------------------------------------
    */

    $adminUnreadCount = $adminAccount
        ? $adminAccount->unreadNotifications()->count()
        : 0;

    $adminNotifications = $adminAccount
        ? $adminAccount->notifications()
            ->latest('created_at')
            ->limit(8)
            ->get()
        : collect();

    /*
    |--------------------------------------------------------------------------
    | MENU ADMIN
    |--------------------------------------------------------------------------
    */

    $adminMenusAwal = [

        [
            'label' => 'Dashboard',
            'route' => 'admin.dashboard',
            'active' => 'admin.dashboard',
            'icon' => 'bi-grid-1x2',
        ],

        [
            'label' => 'Verifikasi Magang',
            'route' => 'admin.pengajuan.index',
            'active' => 'admin.pengajuan.*',
            'icon' => 'bi-inbox',
        ],

        [
            'label' => 'Data Mahasiswa',
            'route' => 'admin.mahasiswa.index',
            'active' => 'admin.mahasiswa.*',
            'icon' => 'bi-people',
        ],

    ];

    $pembimbingMenus = [

        [
            'label' => 'Tim Kerja',
            'route' => 'admin.tim-kerja.index',
            'active' => 'admin.tim-kerja.*',
            'icon' => 'bi-diagram-3',
        ],

        [
            'label' => 'Kelola Data Pembimbing',
            'route' => 'admin.pembimbing.index',
            'active' => 'admin.pembimbing.*',
            'icon' => 'bi-person-badge',
        ],

        [
            'label' => 'Penempatan Magang',
            'route' => 'admin.penempatan.index',
            'active' => 'admin.penempatan.*',
            'icon' => 'bi-geo-alt',
        ],

    ];

    $adminMenusAkhir = [

        [
            'label' => 'Monitoring Logbook',
            'route' => 'admin.logbook.index',
            'active' => 'admin.logbook.*',
            'icon' => 'bi-journal-text',
        ],

        [
            'label' => 'Penilaian & Sertifikat',
            'route' => 'admin.penilaian.index',
            'active' => [
                'admin.penilaian.*',
                'admin.sertifikat.*',
                'admin.surat.*',
            ],
            'icon' => 'bi-award',
        ],

    ];

    $pembimbingAktif = request()->routeIs(

        'admin.tim-kerja.*',

        'admin.divisi.*',

        'admin.pembimbing.*',

        'admin.penempatan.*'

    );

@endphp

{{-- =====================================================
     SIDEBAR MOBILE
===================================================== --}}

<div class="admin-mobile-scrim"
     id="adminMobileScrim"
     hidden>
</div>

{{-- =====================================================
     SIDEBAR ADMIN
===================================================== --}}

<aside class="sidebar"
       id="adminSidebar"
       aria-label="Navigasi Admin">

    {{-- LOGO --}}

    <div class="sidebar-logo">

        <img src="{{ asset('images/logo-bps.png') }}"
             alt="Logo BPS">

        <div class="sidebar-logo-text">

            <div class="name">

                SIMASTA

            </div>

            <div class="sub">

                ADMIN · BPS KOTA BATU

            </div>

        </div>

    </div>

    {{-- MENU --}}

    <nav class="sidebar-menu"
         aria-label="Menu utama">

        <ul style="list-style:none">

            {{-- TOMBOL SIDEBAR --}}

            <li>

                <button type="button"
                        class="sb-toggle"
                        id="sbToggle"
                        title="Tutup atau buka sidebar"
                        aria-label="Tutup atau buka sidebar"
                        aria-controls="adminSidebar"
                        aria-expanded="true">

                    <i class="bi bi-chevron-double-left"
                       aria-hidden="true"></i>

                </button>

            </li>

            {{-- DASHBOARD, VERIFIKASI DAN MAHASISWA --}}

            @foreach($adminMenusAwal as $menu)

                <li>

                    <a href="{{ route($menu['route']) }}"

                       title="{{ $menu['label'] }}"

                       class="{{ request()->routeIs($menu['active']) ? 'active' : '' }}"

                       @if(request()->routeIs($menu['active']))
                           aria-current="page"
                       @endif>

                        <i class="bi {{ $menu['icon'] }}"
                           aria-hidden="true"></i>

                        <span>

                            {{ $menu['label'] }}

                        </span>

                    </a>

                </li>

            @endforeach

            {{-- MANAJEMEN MAGANG --}}

            <li>

                <button type="button"

                        class="sb-submenu-toggle {{ $pembimbingAktif ? 'active' : '' }}"

                        id="pembimbingToggle"

                        aria-expanded="true"

                        aria-controls="pembimbingSubmenu"

                        title="Manajemen Magang">

                    <i class="bi bi-briefcase"
                       aria-hidden="true"></i>

                    <span>

                        Manajemen Magang

                    </span>

                    <i class="bi bi-chevron-down sb-submenu-chevron"
                       aria-hidden="true"></i>

                </button>

                <ul id="pembimbingSubmenu"
                    class="sb-submenu">

                    @foreach($pembimbingMenus as $menu)

                        <li>

                            <a href="{{ route($menu['route']) }}"

                               title="{{ $menu['label'] }}"

                               class="{{ request()->routeIs($menu['active']) ? 'active' : '' }}"

                               @if(request()->routeIs($menu['active']))
                                   aria-current="page"
                               @endif>

                                <i class="bi {{ $menu['icon'] }}"
                                   aria-hidden="true"></i>

                                <span>

                                    {{ $menu['label'] }}

                                </span>

                            </a>

                        </li>

                    @endforeach

                </ul>

            </li>

            {{-- LOGBOOK DAN PENILAIAN --}}

            @foreach($adminMenusAkhir as $menu)

                @php

                    $menuAktif = request()->routeIs(
                        ...(array) $menu['active']
                    );

                @endphp

                <li>

                    <a href="{{ route($menu['route']) }}"

                       title="{{ $menu['label'] }}"

                       class="{{ $menuAktif ? 'active' : '' }}"

                       @if($menuAktif)
                           aria-current="page"
                       @endif>

                        <i class="bi {{ $menu['icon'] }}"
                           aria-hidden="true"></i>

                        <span>

                            {{ $menu['label'] }}

                        </span>

                    </a>

                </li>

            @endforeach

        </ul>

    </nav>

    {{-- INFORMASI AKUN --}}

    <div class="sb-user">

        <div class="sb-user-top">

            <div class="sb-avatar"
                 title="{{ $adminName }}">

                @if($adminPhotoUrl)

                    <img src="{{ $adminPhotoUrl }}"

                         alt="Foto profil Admin"

                         onerror="this.hidden=true;this.nextElementSibling.hidden=false">

                    <span hidden>

                        {{ $adminInitial }}

                    </span>

                @else

                    <span>

                        {{ $adminInitial }}

                    </span>

                @endif

            </div>

            <div class="sb-user-info">

                <b>

                    {{ $adminName }}

                </b>

                <small>

                    {{ $adminEmail }}

                </small>

                <br>

                <span class="sb-badge">

                    Administrator

                </span>

            </div>

        </div>

        <form method="POST"
              action="{{ route('logout') }}">

            @csrf

            <button type="submit"
                    class="logout-btn"
                    title="Keluar">

                <i class="bi bi-box-arrow-right"></i>

                <span>

                    Keluar

                </span>

            </button>

        </form>

    </div>

</aside>

{{-- =====================================================
     MAIN CONTENT
===================================================== --}}

<main class="main">

    {{-- TOPBAR --}}

    <header class="topbar">

        <button type="button"

                id="adminMobileOpen"

                class="admin-mobile-trigger"

                aria-label="Buka menu Admin"

                aria-expanded="false"

                aria-controls="adminSidebar">

            <i class="bi bi-list"></i>

        </button>

        <div class="topbar-title">

            @yield('page-title', 'Dashboard Admin')

        </div>

        <div class="user-info admin-top-controls">

            {{-- NOTIFIKASI --}}

            <div class="admin-dropdown-container"
                 id="adminNotifRoot">

                <button type="button"

                        class="admin-icon-btn"

                        id="adminNotifButton"

                        aria-label="Notifikasi Admin, {{ $adminUnreadCount }} belum dibaca"

                        aria-expanded="false"

                        aria-controls="adminNotifMenu">

                    <i class="bi bi-bell"
                       aria-hidden="true"></i>

                    @if($adminUnreadCount > 0)

                        <span class="admin-notif-count">

                            {{ $adminUnreadCount > 99
                                ? '99+'
                                : $adminUnreadCount }}

                        </span>

                    @endif

                </button>

                <div class="admin-dropdown admin-notif-menu"

                     id="adminNotifMenu"

                     hidden>

                    <div class="admin-dropdown-title">

                        <strong>

                            Notifikasi SIMASTA

                        </strong>

                        <small>

                            {{ $adminUnreadCount }}
                            notifikasi belum dibaca

                        </small>

                    </div>

                    <div class="admin-notif-list">

                        @forelse($adminNotifications as $notif)

                            @php

                                $isiNotif = is_array($notif->data)
                                    ? $notif->data
                                    : [];

                                $notifTitle =
                                    $isiNotif['title']
                                    ?? $isiNotif['judul']
                                    ?? 'Informasi SIMASTA';

                                $notifMessage =
                                    $isiNotif['message']
                                    ?? $isiNotif['pesan']
                                    ?? 'Ada pembaruan pengajuan magang.';

                            @endphp

                            <form method="POST"

                                  action="{{ route('admin.notifikasi.buka', $notif->id) }}"

                                  class="admin-notif-form">

                                @csrf

                                <button type="submit"

                                        class="admin-notif-item admin-notif-action {{ is_null($notif->read_at) ? 'is-unread' : '' }}">

                                    <span class="admin-notif-mark">

                                        <i class="bi bi-file-earmark-text"></i>

                                    </span>

                                    <span class="admin-notif-detail">

                                        <strong>

                                            {{ $notifTitle }}

                                        </strong>

                                        <small>

                                            {{ $notifMessage }}

                                        </small>

                                        <small>

                                            {{ $notif->created_at?->locale('id')->diffForHumans() }}

                                        </small>

                                    </span>

                                    @if(is_null($notif->read_at))

                                        <span class="admin-notif-unread-dot"

                                              aria-label="Belum dibaca">

                                        </span>

                                    @endif

                                </button>

                            </form>

                        @empty

                            <div class="admin-notif-empty">

                                <i class="bi bi-bell-slash"
                                   style="font-size:24px;display:block;margin-bottom:10px"></i>

                                Belum ada notifikasi untuk
                                akun Admin ini.

                            </div>

                        @endforelse

                    </div>

                    <div class="admin-notif-bottom">

                        <a class="admin-dropdown-footer"

                           href="{{ route('admin.pengajuan.index') }}">

                            Lihat pengajuan

                            <i class="bi bi-arrow-right"></i>

                        </a>

                        @if($adminUnreadCount > 0)

                            <form method="POST"

                                  action="{{ route('admin.notifikasi.baca-semua') }}">

                                @csrf

                                <button type="submit"
                                        class="admin-notif-all">

                                    <i class="bi bi-check2-all"></i>

                                    Tandai semua dibaca

                                </button>

                            </form>

                        @endif

                    </div>

                </div>

            </div>

            {{-- PROFIL ADMIN --}}

            <div class="admin-dropdown-container"
                 id="adminProfileRoot">

                <button type="button"

                        class="admin-profile-button"

                        id="adminProfileButton"

                        aria-label="Profil Administrator"

                        aria-expanded="false"

                        aria-controls="adminProfileMenu">

                    <span class="admin-profile-name">

                        {{ $adminName }}

                        <small>

                            Administrator

                        </small>

                    </span>

                    <span class="avatar admin-top-avatar">

                        @if($adminPhotoUrl)

                            <img src="{{ $adminPhotoUrl }}"

                                 alt="Foto profil Admin"

                                 onerror="this.hidden=true;this.nextElementSibling.hidden=false">

                            <span hidden>

                                {{ $adminInitial }}

                            </span>

                        @else

                            <span>

                                {{ $adminInitial }}

                            </span>

                        @endif

                    </span>

                    <i class="bi bi-chevron-down admin-chevron"></i>

                </button>

                <div class="admin-dropdown admin-profile-menu"

                     id="adminProfileMenu"

                     hidden>

                    <div class="admin-dropdown-title admin-profile-heading">

                        <strong>

                            {{ $adminName }}

                        </strong>

                        <small>

                            {{ $adminEmail }}

                        </small>

                        <small>

                            Administrator · SIMASTA

                        </small>

                    </div>

                    @if(\Illuminate\Support\Facades\Route::has('admin.profil'))

                        <a href="{{ route('admin.profil') }}"

                           class="admin-profile-link">

                            <i class="bi bi-person"></i>

                            Profil Saya

                        </a>

                    @elseif(\Illuminate\Support\Facades\Route::has('profile.edit'))

                        <a href="{{ route('profile.edit') }}"

                           class="admin-profile-link">

                            <i class="bi bi-person"></i>

                            Profil Saya

                        </a>

                    @endif

                    <form method="POST"

                          action="{{ route('logout') }}">

                        @csrf

                        <button type="submit"

                                class="admin-profile-link admin-profile-logout">

                            <i class="bi bi-box-arrow-right"></i>

                            Keluar

                        </button>

                    </form>

                </div>

            </div>

        </div>

    </header>

    {{-- ISI HALAMAN SETIAP NAVBAR --}}

    <section class="content">

        @yield('content')

    </section>

</main>

{{-- =====================================================
     JAVASCRIPT MASTER LAYOUT
===================================================== --}}

<script>
(function () {

    'use strict';

    const html = document.documentElement;

    const sidebar = document.getElementById(
        'adminSidebar'
    );

    const sidebarToggle = document.getElementById(
        'sbToggle'
    );

    const pembimbingToggle = document.getElementById(
        'pembimbingToggle'
    );

    const pembimbingSubmenu = document.getElementById(
        'pembimbingSubmenu'
    );

    const mobileTrigger = document.getElementById(
        'adminMobileOpen'
    );

    const mobileScrim = document.getElementById(
        'adminMobileScrim'
    );

    const mobileQuery = window.matchMedia(
        '(max-width:600px)'
    );

    const menuManajemenAktif = @json($pembimbingAktif);

    /*
    |--------------------------------------------------------------------------
    | SIDEBAR COLLAPSE
    |--------------------------------------------------------------------------
    */

    function saveSidebar(collapsed) {

        try {

            localStorage.setItem(

                'simasta_sidebar_collapsed',

                collapsed ? '1' : '0'

            );

        } catch (error) {}

    }

    function isMobile() {

        return mobileQuery.matches;

    }

    function syncSidebar() {

        const collapsed =
            html.classList.contains('sb-collapsed');

        sidebarToggle?.setAttribute(

            'aria-expanded',

            String(
                isMobile()
                    ? sidebar.classList.contains(
                        'admin-mobile-visible'
                    )
                    : !collapsed
            )

        );

        const icon = sidebarToggle?.querySelector('i');

        if (icon) {

            icon.className = isMobile()
                ? 'bi bi-x-lg'
                : 'bi bi-chevron-double-left';

        }

    }

    sidebarToggle?.addEventListener('click', function () {

        if (isMobile()) {

            openMobile(false, true);

            return;

        }

        const collapsed = html.classList.toggle(
            'sb-collapsed'
        );

        saveSidebar(collapsed);

        syncSidebar();

        syncSubmenuAria();

    });

    /*
    |--------------------------------------------------------------------------
    | SUBMENU MANAJEMEN MAGANG
    |--------------------------------------------------------------------------
    */

    function syncSubmenuAria() {

        const desktopCollapsed =
            !isMobile()
            && html.classList.contains('sb-collapsed');

        pembimbingToggle?.setAttribute(

            'aria-expanded',

            String(
                !desktopCollapsed
                && !pembimbingSubmenu.hidden
            )

        );

    }

    function setSubmenu(open, save = true) {

        if (!pembimbingSubmenu) return;

        pembimbingSubmenu.hidden = !open;

        syncSubmenuAria();

        if (save) {

            try {

                localStorage.setItem(

                    'simasta_manajemen_magang_open',

                    open ? '1' : '0'

                );

            } catch (error) {}

        }

    }

    let submenuAwal = true;

    try {

        const submenuTersimpan = localStorage.getItem(

            'simasta_manajemen_magang_open'

        );

        if (submenuTersimpan !== null) {

            submenuAwal = submenuTersimpan === '1';

        }

    } catch (error) {}

    if (menuManajemenAktif) {

        submenuAwal = true;

    }

    setSubmenu(submenuAwal, false);

    pembimbingToggle?.addEventListener(

        'click',

        function () {

            /*
             * Ketika sidebar sedang icon-only,
             * buka sidebar sekaligus submenu.
             */

            if (

                !isMobile()

                && html.classList.contains('sb-collapsed')

            ) {

                html.classList.remove(
                    'sb-collapsed'
                );

                saveSidebar(false);

                setSubmenu(true);

                syncSidebar();

                return;

            }

            setSubmenu(
                pembimbingSubmenu.hidden
            );

        }

    );

    /*
    |--------------------------------------------------------------------------
    | DROPDOWN PROFIL DAN NOTIFIKASI
    |--------------------------------------------------------------------------
    */

    const dropdowns = [

        {

            button: document.getElementById(
                'adminNotifButton'
            ),

            menu: document.getElementById(
                'adminNotifMenu'
            ),

        },

        {

            button: document.getElementById(
                'adminProfileButton'
            ),

            menu: document.getElementById(
                'adminProfileMenu'
            ),

        },

    ];

    function closeDropdowns(restoreFocus = false) {

        dropdowns.forEach(function (item) {

            if (!item.button || !item.menu) return;

            const wasOpen = !item.menu.hidden;

            item.menu.hidden = true;

            item.button.setAttribute(

                'aria-expanded',

                'false'

            );

            if (restoreFocus && wasOpen) {

                item.button.focus();

            }

        });

    }

    dropdowns.forEach(function (item) {

        if (!item.button || !item.menu) return;

        item.button.addEventListener(

            'click',

            function (event) {

                event.stopPropagation();

                const opening = item.menu.hidden;

                closeDropdowns();

                item.menu.hidden = !opening;

                item.button.setAttribute(

                    'aria-expanded',

                    String(opening)

                );

            }

        );

        item.menu.addEventListener(

            'click',

            function (event) {

                event.stopPropagation();

            }

        );

    });

    document.addEventListener(

        'click',

        function () {

            closeDropdowns();

        }

    );

    /*
    |--------------------------------------------------------------------------
    | SIDEBAR MOBILE
    |--------------------------------------------------------------------------
    */

    let previousBodyOverflow = null;

    function openMobile(open, restoreFocus = false) {

        if (!sidebar || !mobileScrim) return;

        if (open && !isMobile()) return;

        const wasOpen = sidebar.classList.contains(

            'admin-mobile-visible'

        );

        sidebar.classList.toggle(

            'admin-mobile-visible',

            open

        );

        mobileScrim.hidden = !open;

        mobileTrigger?.setAttribute(

            'aria-expanded',

            String(open)

        );

        if (open) {

            if (!wasOpen) {

                previousBodyOverflow =
                    document.body.style.overflow;

            }

            document.body.style.overflow = 'hidden';

            closeDropdowns();

            sidebarToggle?.focus();

        } else if (wasOpen) {

            document.body.style.overflow =
                previousBodyOverflow ?? '';

            previousBodyOverflow = null;

            if (restoreFocus) {

                mobileTrigger?.focus();

            }

        }

        syncSidebar();

        syncSubmenuAria();

    }

    mobileTrigger?.addEventListener(

        'click',

        function () {

            openMobile(

                !sidebar.classList.contains(

                    'admin-mobile-visible'

                ),

                true

            );

        }

    );

    mobileScrim?.addEventListener(

        'click',

        function () {

            openMobile(false, true);

        }

    );

    /*
    |--------------------------------------------------------------------------
    | KEYBOARD DAN ACCESSIBILITY
    |--------------------------------------------------------------------------
    */

    document.addEventListener(

        'keydown',

        function (event) {

            if (event.key === 'Escape') {

                closeDropdowns(true);

                if (

                    isMobile()

                    && sidebar.classList.contains(

                        'admin-mobile-visible'

                    )

                ) {

                    openMobile(false, true);

                }

                return;

            }

            if (

                event.key !== 'Tab'

                || !isMobile()

                || !sidebar.classList.contains(

                    'admin-mobile-visible'

                )

            ) {

                return;

            }

            const focusable = [

                ...sidebar.querySelectorAll(

                    'a[href], button:not(:disabled)'

                )

            ].filter(function (element) {

                return element.getClientRects().length > 0;

            });

            if (!focusable.length) return;

            const first = focusable[0];

            const last = focusable[focusable.length - 1];

            if (!sidebar.contains(document.activeElement)) {

                event.preventDefault();

                first.focus();

            } else if (

                event.shiftKey

                && document.activeElement === first

            ) {

                event.preventDefault();

                last.focus();

            } else if (

                !event.shiftKey

                && document.activeElement === last

            ) {

                event.preventDefault();

                first.focus();

            }

        }

    );

    mobileQuery.addEventListener(

        'change',

        function () {

            if (!isMobile()) {

                openMobile(false);

            }

            closeDropdowns();

            syncSidebar();

            syncSubmenuAria();

        }

    );

    /*
    |--------------------------------------------------------------------------
    | INITIALIZATION
    |--------------------------------------------------------------------------
    */

    syncSidebar();

    syncSubmenuAria();

})();
</script>

@stack('scripts')

</body>

</html>
