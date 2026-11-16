<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'CUKON Admin') — Panel Admin</title>
    <link rel="icon" href="/favicon.ico">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Leaflet.js for Maps -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.0/dist/echo.iife.min.js"></script>
    <script>
        // Shared admin fetch helper — transparent 401 handling
        window.adminFetch = async function (url, options = {}) {
            const res = await fetch(url, options);
            if (res.status === 401) {
                localStorage.removeItem('admin_token');
                window.location.href = '/admin/login';
                throw new Error('Unauthorized');
            }
            return res;
        };
    </script>
    <script>
        // Restore sidebar collapse state before render to prevent layout jump
        if (localStorage.getItem('admin_sidebar_collapsed') === 'true') {
            document.documentElement.classList.add('sidebar-collapsed');
        }
    </script>
    <script>
        window.Pusher = Pusher;
        window.Echo = new Echo({
            broadcaster: 'reverb',
            key: '{{ env('REVERB_APP_KEY') }}',
            wsHost: '{{ env('REVERB_HOST', '127.0.0.1') }}',
            wsPort: {{ env('REVERB_PORT', 8080) }},
            wssPort: {{ env('REVERB_PORT', 8080) }},
            forceTLS: ({{ env('REVERB_SCHEME', 'http') === 'https' ? 'true' : 'false' }}),
            enabledTransports: ['ws', 'wss'],
        });
    </script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Manrope', sans-serif;
            background: #F7F7F8;
            color: #1A1A1D;
            display: flex;
            min-height: 100vh;
        }
        /* Sidebar */
        .sidebar {
            width: 240px;
            height: 100vh;
            height: 100dvh;
            max-height: 100vh;
            max-height: 100dvh;
            background: #FFFFFF;
            border-right: 1px solid #E5E5E7;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 50;
            transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1), transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
        }
        .sidebar.collapsed, html.sidebar-collapsed .sidebar {
            width: 72px;
        }
        .sidebar-brand {
            padding: 8px 16px;
            border-bottom: 1px solid #E5E5E7;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            min-height: 72px;
            overflow: hidden;
            position: relative;
        }
        .sidebar.collapsed .sidebar-brand, html.sidebar-collapsed .sidebar-brand {
            justify-content: center;
            padding: 8px;
        }
        /* Logo penuh (expanded) */
        .sidebar-brand .brand-full {
            height: 56px;
            object-fit: contain;
            transition: opacity 0.2s ease;
            max-width: 170px;
            transform: scale(1.45);
            transform-origin: left center;
        }
        /* Ikon saja (collapsed) */
        .sidebar-brand .brand-icon {
            height: 44px;
            width: 44px;
            object-fit: contain;
            display: none;
            transition: opacity 0.2s ease;
            transform: scale(1.35);
        }
        .sidebar.collapsed .brand-full, html.sidebar-collapsed .brand-full { display: none; }
        .sidebar.collapsed .brand-icon, html.sidebar-collapsed .brand-icon { display: block; }
        
        .sidebar-collapse-btn {
            background: #FBF3E3;
            color: #B8862E;
            border: 1px solid #E0BB6E;
            min-width: 36px;
            min-height: 36px;
            padding: 4px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            flex-shrink: 0;
            z-index: 2;
        }
        .sidebar-collapse-btn:hover {
            background: #B8862E;
            color: #FFFFFF;
        }
        .sidebar.collapsed .sidebar-collapse-btn, html.sidebar-collapsed .sidebar-collapse-btn {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%) rotate(180deg);
            opacity: 0;
            pointer-events: none;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: #F7F7F8;
            border: 1px solid #E5E5E7;
            color: #1A1A1D;
        }
        .sidebar.collapsed .sidebar-brand:hover .sidebar-collapse-btn, html.sidebar-collapsed .sidebar-brand:hover .sidebar-collapse-btn {
            opacity: 1;
            pointer-events: auto;
            background: #FBF3E3;
            border-color: #B8862E;
            color: #B8862E;
        }
        .sidebar.collapsed .sidebar-brand:hover .brand-icon, html.sidebar-collapsed .sidebar-brand:hover .brand-icon {
            opacity: 0;
        }
        .sidebar-nav {
            flex: 1;
            padding: 12px 0;
            overflow-y: auto;
            overflow-x: hidden;
        }
        .sidebar-nav::-webkit-scrollbar {
            width: 5px;
        }
        .sidebar-nav::-webkit-scrollbar-track {
            background: transparent;
        }
        .sidebar-nav::-webkit-scrollbar-thumb {
            background: #E5E5E7;
            border-radius: 10px;
        }
        .sidebar-nav::-webkit-scrollbar-thumb:hover {
            background: #B8862E;
        }
        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 16px;
            font-family: 'Manrope', sans-serif;
            font-size: 14px;
            font-weight: 500;
            color: #9A9CA3;
            text-decoration: none;
            transition: all 0.15s ease;
            border-left: 2px solid transparent;
            position: relative;
            white-space: nowrap;
        }
        .sidebar.collapsed .sidebar-nav a, html.sidebar-collapsed .sidebar-nav a {
            justify-content: center;
            padding: 12px 0;
            border-left: none;
        }
        .sidebar.collapsed .sidebar-nav a.active, html.sidebar-collapsed .sidebar-nav a.active {
            border-left: none;
            border-right: 3px solid #B8862E;
        }
        .sidebar.collapsed .nav-label, html.sidebar-collapsed .nav-label {
            display: none;
        }
        .sidebar-nav a:hover {
            color: #6B6E76;
            background: #FBF3E3;
        }
        .sidebar-nav a.active {
            color: #B8862E;
            font-weight: 600;
            border-left-color: #B8862E;
            background: #FBF3E3;
        }
        .sidebar-nav a svg {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
        }
        .sidebar-nav .section-label {
            padding: 16px 16px 6px;
            font-family: 'Manrope', sans-serif;
            font-size: 11px;
            font-weight: 600;
            color: #9A9CA3;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            white-space: nowrap;
        }
        .sidebar.collapsed .section-label, html.sidebar-collapsed .section-label {
            display: none;
        }
        .sidebar-footer {
            padding: 12px 16px;
            border-top: 1px solid #E5E5E7;
            background: #FFFFFF;
        }
        .sidebar.collapsed .sidebar-footer, html.sidebar-collapsed .sidebar-footer {
            padding: 12px 8px;
        }
        .sidebar-footer .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            transition: all 0.15s ease;
            padding: 4px;
            border-radius: 8px;
        }
        .sidebar-footer .user-info:hover {
            background: #FBF3E3;
        }
        .sidebar.collapsed .sidebar-footer .user-info, html.sidebar-collapsed .sidebar-footer .user-info {
            justify-content: center;
        }
        .sidebar.collapsed .user-text, html.sidebar-collapsed .user-text {
            display: none;
        }
        .sidebar-footer .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #E0BB6E;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            font-size: 14px;
            font-weight: 600;
            flex-shrink: 0;
        }
        .sidebar-footer .user-name {
            font-family: 'Manrope', sans-serif;
            font-size: 13px;
            font-weight: 600;
            color: #1A1A1D;
            white-space: nowrap;
        }
        .sidebar-footer .user-role {
            font-family: 'Manrope', sans-serif;
            font-size: 11px;
            font-weight: 500;
            color: #9A9CA3;
            white-space: nowrap;
        }
        /* Main content */
        .main-content {
            margin-left: 240px;
            flex: 1;
            min-height: 100vh;
            transition: margin-left 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .main-content.collapsed, html.sidebar-collapsed .main-content {
            margin-left: 72px;
        }
        .topbar {
            background: #FFFFFF;
            border-bottom: 1px solid #E5E5E7;
            padding: 12px 32px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 40;
        }
        .topbar h2 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 20px;
            font-weight: 700;
            color: #1A1A1D;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }
        .topbar-actions .date-display {
            font-family: 'Manrope', sans-serif;
            font-size: 13px;
            font-weight: 500;
            color: #9A9CA3;
        }
        .content-wrapper {
            padding: 24px 32px;
        }
        /* KPI Grid */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .kpi-card {
            background: #FFFFFF;
            border: 1px solid #E5E5E7;
            border-radius: 12px;
            padding: 20px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
        }
        .kpi-card .kpi-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #FBF3E3;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .kpi-card .kpi-icon svg {
            width: 18px;
            height: 18px;
            color: #B8862E;
        }
        .kpi-card .kpi-value {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 28px;
            font-weight: 700;
            color: #1A1A1D;
            line-height: 1.2;
        }
        .kpi-card .kpi-label {
            font-family: 'Manrope', sans-serif;
            font-size: 13px;
            font-weight: 500;
            color: #9A9CA3;
            margin-top: 4px;
        }
        .kpi-card .kpi-danger .kpi-value {
            color: #D64545;
        }
        /* Card standar */
        .card {
            background: #FFFFFF;
            border: 1px solid #E5E5E7;
            border-radius: 12px;
            overflow: visible;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .card-header {
            padding: 16px 20px;
            border-bottom: 1px solid #E5E5E7;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .card-header h3 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 16px;
            font-weight: 600;
            color: #1A1A1D;
        }
        .card-body {
            padding: 20px;
        }
        /* Tables */
        .table-container {
            overflow-x: auto;
            overflow-y: visible;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        table th {
            font-family: 'Manrope', sans-serif;
            font-size: 12px;
            font-weight: 600;
            color: #9A9CA3;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-align: left;
            padding: 10px 16px;
            border-bottom: 1px solid #E5E5E7;
            background: #F7F7F8;
        }
        table td {
            font-family: 'Manrope', sans-serif;
            font-size: 14px;
            font-weight: 400;
            color: #1A1A1D;
            padding: 12px 16px;
            border-bottom: 1px solid #E5E5E7;
            transition: background-color 0.15s ease;
        }
        table tr:last-child td {
            border-bottom: none;
        }
        table tr:hover td {
            background: #FBF3E3;
        }
        /* Buttons with micro-interactions */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 10px;
            font-family: 'Manrope', sans-serif;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: all 0.15s ease-out;
            user-select: none;
        }
        .btn:active {
            transform: scale(0.97);
        }
        .btn-primary {
            background: #B8862E;
            color: #FFFFFF;
        }
        .btn-primary:hover {
            background: #8C6420;
        }
        .btn-secondary {
            background: transparent;
            color: #8C6420;
            border: 1px solid #B8862E;
        }
        .btn-secondary:hover {
            background: #FBF3E3;
        }
        .btn-danger {
            background: #D64545;
            color: #FFFFFF;
        }
        .btn-danger:hover {
            background: #b33a3a;
        }
        .btn-sm {
            padding: 5px 12px;
            font-size: 12px;
        }
        /* Status Badge */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 8px;
            border-radius: 9999px;
            font-family: 'Manrope', sans-serif;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .badge-success {
            background: rgba(46, 158, 91, 0.12);
            color: #2E9E5B;
        }
        .badge-warning {
            background: rgba(224, 138, 46, 0.12);
            color: #E08A2E;
        }
        .badge-progress {
            background: rgba(59, 125, 219, 0.12);
            color: #3B7DDB;
        }
        .badge-danger {
            background: rgba(214, 69, 69, 0.12);
            color: #D64545;
        }
        .badge-neutral {
            background: rgba(106, 110, 118, 0.12);
            color: #6B6E76;
        }
        /* Form elements */
        .form-group {
            margin-bottom: 16px;
        }
        .form-label {
            display: block;
            font-family: 'Manrope', sans-serif;
            font-size: 13px;
            font-weight: 600;
            color: #1A1A1D;
            margin-bottom: 6px;
        }
        .form-input, .form-select {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #E5E5E7;
            border-radius: 10px;
            font-family: 'Manrope', sans-serif;
            font-size: 14px;
            color: #1A1A1D;
            background: #FFFFFF;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .form-input:focus, .form-select:focus {
            border-color: #B8862E;
            border-width: 1.5px;
        }
        .form-input::placeholder {
            color: #9A9CA3;
        }
        /* Grid */
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .grid-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 16px;
        }
        /* Map placeholder */
        .map-placeholder {
            width: 100%;
            height: 200px;
            background: #E5E5E7;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9A9CA3;
            font-size: 13px;
        }
        /* Responsive */
        @media (max-width: 1024px) {
            .kpi-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
            .kpi-grid {
                grid-template-columns: 1fr;
            }
            .grid-2, .grid-3 {
                grid-template-columns: 1fr;
            }
            .content-wrapper {
                padding: 16px;
            }
            .topbar {
                padding: 12px 16px;
            }
            .hamburger {
                display: flex !important;
            }
            html.sidebar-collapsed .main-content {
                margin-left: 0;
            }
            html.sidebar-collapsed .sidebar {
                transform: translateX(-100%);
            }
        }
        .hamburger {
            display: none;
            background: none;
            border: none;
            cursor: pointer;
            padding: 4px;
            color: #1A1A1D;
        }
        .hamburger svg {
            width: 24px;
            height: 24px;
        }
        /* Overlay mobile */
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.3);
            z-index: 45;
        }
        .sidebar-overlay.show {
            display: block;
        }
        @media (max-width: 768px) {
            .sidebar-overlay.show {
                display: block;
            }
        }
        /* Strip aksen */
        .brand-strip {
            height: 3px;
            background: #B8862E;
            width: 100%;
        }
        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
        }
        .empty-state svg {
            width: 48px;
            height: 48px;
            color: #B8862E;
            margin-bottom: 12px;
        }
        .empty-state h4 {
            font-size: 16px;
            font-weight: 600;
            color: #1A1A1D;
            margin-bottom: 4px;
        }
        .empty-state p {
            font-size: 13px;
            color: #9A9CA3;
        }
    </style>
</head>
<body>
    <!-- Sidebar Overlay (mobile) -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            {{-- Logo penuh saat sidebar expanded --}}
            <img src="{{ asset('assets/logo_cukon.png') }}" alt="CUKON" class="brand-full">
            
            {{-- Ikon saja saat sidebar collapsed --}}
            <img src="{{ asset('assets/cukon.png') }}" alt="C" class="brand-icon">
            <button class="sidebar-collapse-btn" onclick="toggleSidebarCollapse()" title="Minimize / Expand Sidebar">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            </button>
        </div>

        <nav class="sidebar-nav">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                <span class="nav-label">Dashboard</span>
            </a>

            <div class="section-label">Manajemen</div>

            <a href="{{ route('admin.orders') }}" class="{{ request()->routeIs('admin.orders') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/></svg>
                <span class="nav-label">Pesanan</span>
            </a>

            <a href="{{ route('admin.barbers') }}" class="{{ request()->routeIs('admin.barbers') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span class="nav-label">Pegawai Barber</span>
            </a>

            <a href="{{ route('admin.customers') }}" class="{{ request()->routeIs('admin.customers') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span class="nav-label">Pelanggan</span>
            </a>

            <a href="{{ route('admin.services') }}" class="{{ request()->routeIs('admin.services') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                <span class="nav-label">Layanan</span>
            </a>

            <a href="{{ route('admin.products') }}" class="{{ request()->routeIs('admin.products') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                <span class="nav-label">Produk</span>
            </a>

            <a href="{{ route('admin.notifications') }}" class="{{ request()->routeIs('admin.notifications*') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                </svg>
                <span class="nav-label">Notifikasi</span>
            </a>

            <div class="section-label">Keuangan &amp; Laporan</div>

            <a href="{{ route('admin.fees') }}" class="{{ request()->routeIs('admin.fees') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/>
                    <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>
                </svg>
                <span class="nav-label">Setoran Kas</span>
            </a>

            <a href="{{ route('admin.reports') }}" class="{{ request()->routeIs('admin.reports') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16c0 1.1.9 2 2 2h12a2 2 0 0 0 2-2V8l-6-6z"/><path d="M14 3v5h5M16 13H8M16 17H8M10 9H8"/></svg>
                <span class="nav-label">Laporan</span>
            </a>

            <a href="{{ route('admin.settings') }}" class="{{ request()->routeIs('admin.settings') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                <span class="nav-label">Pengaturan</span>
            </a>

            <a href="{{ route('admin.cms') }}" class="{{ request()->routeIs('admin.cms*') ? 'active' : '' }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                </svg>
                <span class="nav-label">Konten Website</span>
            </a>

        </nav>

        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar">A</div>
                <div class="user-text">
                    <div class="user-name">Admin</div>
                    <div class="user-role">Administrator</div>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main -->
    <main class="main-content">
        <div class="brand-strip"></div>
        
        <div class="topbar">
            <div style="display:flex;align-items:center;gap:12px;">
                <button class="hamburger" onclick="toggleSidebar()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" x2="21" y1="6" y2="6"/><line x1="3" x2="21" y1="12" y2="12"/><line x1="3" x2="21" y1="18" y2="18"/></svg>
                </button>
                <h2>@yield('page-title', 'Dashboard')</h2>
            </div>
            <div class="topbar-actions">
                <span class="date-display" id="dateDisplay" style="margin-right:4px;"></span>
                <button type="button" id="adminSoundToggleBtn" onclick="window.AdminSound.toggle()" style="background:#FFFFFF;border:1px solid #E5E5E7;cursor:pointer;color:#1A1A1D;font-weight:600;font-size:13px;font-family:'Manrope',sans-serif;display:flex;align-items:center;gap:6px;padding:8px 12px;border-radius:8px;transition:all 0.2s;margin-right:4px;">
                    <span id="adminSoundIcon" style="display:flex;align-items:center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#A9782F" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>
                    </span>
                    <span id="adminSoundLabel" style="font-size:12px;color:#7C5A22;">Suara Aktif</span>
                </button>
                <form method="POST" action="{{ route('admin.logout') }}" style="margin:0;" onsubmit="localStorage.removeItem('admin_token'); localStorage.removeItem('admin_user');">
                    @csrf
                    <button type="submit" style="background:#FEF2F2;border:1px solid #FCA5A5;cursor:pointer;color:#DC2626;font-weight:600;font-size:13px;font-family:'Manrope',sans-serif;display:flex;align-items:center;gap:6px;padding:12px 12px;border-radius:8px;transition:all 0.2s;" onmouseover="this.style.backgroundColor='#FEE2E2'" onmouseout="this.style.backgroundColor='#FEF2F2'">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        Logout
                    </button>
                </form>
            </div>
        </div>

        <div class="content-wrapper">
            @yield('content')
        </div>
    </main>

    <script>
        // Date display
        const d = new Date();
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById('dateDisplay').textContent = d.toLocaleDateString('id-ID', options);

        // Sidebar toggle for mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        // Desktop Sidebar Collapse Toggle with persistence
        function toggleSidebarCollapse() {
            const isCollapsed = document.documentElement.classList.toggle('sidebar-collapsed');
            localStorage.setItem('admin_sidebar_collapsed', isCollapsed ? 'true' : 'false');
            
            // Dispatch window resize event so Leaflet maps / charts auto-adjust container dimensions smoothly
            setTimeout(() => {
                window.dispatchEvent(new Event('resize'));
            }, 250);
        }

        // Global Admin Sound Notification System (Web Audio API)
        window.AdminSound = {
            ctx: null,
            enabled: localStorage.getItem('admin_sound_enabled') !== 'false',
            lastPlayed: { newOrder: 0, completed: 0, cancelled: 0 },

            initContext() {
                if (!this.ctx) {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (AudioCtx) this.ctx = new AudioCtx();
                }
                if (this.ctx && this.ctx.state === 'suspended') {
                    this.ctx.resume();
                }
            },

            toggle() {
                this.initContext();
                this.enabled = !this.enabled;
                localStorage.setItem('admin_sound_enabled', this.enabled ? 'true' : 'false');
                this.updateUI();
                if (this.enabled) {
                    this.playTone(659.25, 0.15, 'triangle', 0.2); // subtle beep preview
                }
            },

            updateUI() {
                const btn = document.getElementById('adminSoundToggleBtn');
                const icon = document.getElementById('adminSoundIcon');
                const label = document.getElementById('adminSoundLabel');
                if (!btn) return;

                if (this.enabled) {
                    btn.style.borderColor = '#C59A3F';
                    btn.style.backgroundColor = '#FCF9F2';
                    btn.title = 'Notifikasi Suara: Aktif (Klik untuk Matikan)';
                    if (icon) {
                        icon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#A9782F" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>';
                    }
                    if (label) {
                        label.textContent = 'Suara Aktif';
                        label.style.color = '#7C5A22';
                    }
                } else {
                    btn.style.borderColor = '#E5E5E7';
                    btn.style.backgroundColor = '#F4F4F5';
                    btn.title = 'Notifikasi Suara: Hening (Klik untuk Aktifkan)';
                    if (icon) {
                        icon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#9A9CA3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/></svg>';
                    }
                    if (label) {
                        label.textContent = 'Suara Hening';
                        label.style.color = '#9A9CA3';
                    }
                }
            },

            playTone(freq, duration, type = 'sine', gainVal = 0.25, delay = 0) {
                if (!this.enabled) return;
                try {
                    this.initContext();
                    if (!this.ctx) return;
                    const osc = this.ctx.createOscillator();
                    const gain = this.ctx.createGain();
                    const now = this.ctx.currentTime + delay;

                    osc.type = type;
                    osc.frequency.setValueAtTime(freq, now);

                    gain.gain.setValueAtTime(gainVal, now);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);

                    osc.connect(gain);
                    gain.connect(this.ctx.destination);

                    osc.start(now);
                    osc.stop(now + duration);
                } catch (e) {
                    console.debug('Audio playTone error:', e);
                }
            },

            // 1. Pesanan Baru Masuk: Melodic ascending bright chime (E5 -> A5)
            playNewOrder() {
                const now = Date.now();
                if (now - this.lastPlayed.newOrder < 2000) return;
                this.lastPlayed.newOrder = now;
                if (!this.enabled) return;

                this.playTone(659.25, 0.35, 'triangle', 0.3, 0);       // E5
                this.playTone(880.00, 0.65, 'triangle', 0.35, 0.16);   // A5
            },

            // 2. Pesanan Selesai: Warm 3-step gentle harmonic chord (C5 -> E5 -> G5)
            playOrderCompleted() {
                const now = Date.now();
                if (now - this.lastPlayed.completed < 2000) return;
                this.lastPlayed.completed = now;
                if (!this.enabled) return;

                this.playTone(523.25, 0.25, 'sine', 0.18, 0);    // C5
                this.playTone(659.25, 0.25, 'sine', 0.18, 0.1);  // E5
                this.playTone(783.99, 0.45, 'sine', 0.22, 0.2);  // G5
            },

            // 3. Pesanan Dibatalkan: Descending alert (B4 -> F#4)
            playOrderCancelled() {
                const now = Date.now();
                if (now - this.lastPlayed.cancelled < 2000) return;
                this.lastPlayed.cancelled = now;
                if (!this.enabled) return;

                this.playTone(493.88, 0.22, 'sine', 0.22, 0);     // B4
                this.playTone(369.99, 0.45, 'triangle', 0.25, 0.14); // F#4
            }
        };

        // Unlock Web Audio Context on first user click anywhere on page (browser policy)
        window.addEventListener('click', () => {
            if (window.AdminSound) window.AdminSound.initContext();
        }, { once: true });

        // Initialize UI state
        window.AdminSound.updateUI();
    </script>
    @if(session('admin_token'))
    <script>
        localStorage.setItem('admin_token', '{{ session('admin_token') }}');
        localStorage.setItem('admin_user', JSON.stringify({!! json_encode(session('admin_user')) !!}));
    </script>
    @endif
    @stack('scripts')
</body>
</html>
