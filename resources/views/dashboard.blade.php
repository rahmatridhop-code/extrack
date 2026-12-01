<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="EXCATRACK - Sistem monitoring ekskavator, GPS, BBM, dan deteksi pencurian solar.">
    <title>EXCATRACK · Monitoring Ekskavator Batam</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <style>
        html { scroll-behavior: smooth; }
        body {
            background-color: #020617;
            background-image:
                radial-gradient(circle at 12% 8%, rgba(249, 115, 22, .10), transparent 32%),
                radial-gradient(circle at 88% 2%, rgba(56, 189, 248, .08), transparent 28%),
                linear-gradient(rgba(148, 163, 184, .035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148, 163, 184, .035) 1px, transparent 1px);
            background-size: auto, auto, 44px 44px, 44px 44px;
        }
        ::selection { background: rgba(249, 115, 22, .35); color: #fff; }
        .section-anchor { scroll-margin-top: 5.5rem; }
        .glass { background: rgba(15, 23, 42, .72); backdrop-filter: blur(14px); }

        /* Sidebar */
        #appSidebar {
            transform: translateX(-100%);
            transition: transform .3s cubic-bezier(.4, 0, .2, 1);
        }
        #sidebarOverlay {
            opacity: 0;
            pointer-events: none;
            transition: opacity .3s ease;
        }
        body.sidebar-open #appSidebar { transform: translateX(0); }
        body.sidebar-open #sidebarOverlay { opacity: 1; pointer-events: auto; }

        @media (min-width: 1024px) {
            #appSidebar { transform: translateX(0); }
            body.sidebar-collapsed #appSidebar { transform: translateX(-100%); }
            #appWrapper { padding-left: 17rem; padding-right: 2rem; }
            body.sidebar-collapsed #appWrapper { padding-left: 2rem; }
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: .75rem;
            border-radius: .75rem;
            padding: .6rem .75rem;
            font-size: .8125rem;
            font-weight: 600;
            color: #94a3b8;
            transition: all .2s ease;
        }
        .sidebar-link:hover {
            background: rgba(30, 41, 59, .85);
            color: #f8fafc;
            transform: translateX(3px);
        }
        .sidebar-link.active {
            background: linear-gradient(90deg, rgba(249, 115, 22, .22), rgba(249, 115, 22, .04));
            color: #fff;
            box-shadow: inset 3px 0 0 #f97316;
        }
        .sidebar-scroll::-webkit-scrollbar { width: 5px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #334155; border-radius: 999px; }

        /* Leaflet */
        #exca-map { background: #0f172a; }
        .leaflet-container { font-family: inherit; }
        .leaflet-popup-content-wrapper,
        .leaflet-popup-tip { background: #0f172a; color: #e2e8f0; }
        .leaflet-popup-content { margin: 12px 14px; }
        .leaflet-bar a { background: #1e293b; color: #e2e8f0; border-bottom-color: #334155; }
        .leaflet-bar a:hover { background: #334155; }

        /* ===== Liquid Glass theme ===== */
        body.theme-liquid {
            background-color: #050814;
            background-image:
                radial-gradient(circle at 15% -10%, rgba(249, 115, 22, .22), transparent 38%),
                radial-gradient(circle at 95% 0%, rgba(56, 189, 248, .18), transparent 34%),
                radial-gradient(circle at 50% 100%, rgba(139, 92, 246, .14), transparent 45%);
            overflow-x: hidden;
        }
        body.theme-liquid::before,
        body.theme-liquid::after {
            content: '';
            position: fixed;
            z-index: -1;
            border-radius: 9999px;
            filter: blur(80px);
            pointer-events: none;
            animation: liquid-drift 18s ease-in-out infinite alternate;
        }
        body.theme-liquid::before {
            width: 520px; height: 520px; left: -140px; top: -180px;
            background: radial-gradient(circle at 35% 35%, rgba(249, 115, 22, .45), transparent 70%);
        }
        body.theme-liquid::after {
            width: 640px; height: 640px; right: -200px; top: 140px;
            background: radial-gradient(circle at 65% 35%, rgba(56, 189, 248, .38), transparent 70%);
            animation-delay: -7s;
        }
        @keyframes liquid-drift {
            from { transform: translate3d(0, 0, 0) scale(1); }
            to { transform: translate3d(45px, 65px, 0) scale(1.15); }
        }
        @media (prefers-reduced-motion: reduce) {
            body.theme-liquid::before,
            body.theme-liquid::after { animation: none; }
        }

        body.theme-liquid .glass-panel {
            position: relative;
            overflow: hidden;
            border-radius: 1.35rem;
            border: 1px solid rgba(255, 255, 255, .14);
            background: linear-gradient(135deg, rgba(255, 255, 255, .11), rgba(255, 255, 255, .025) 45%, rgba(255, 255, 255, .06));
            backdrop-filter: blur(24px) saturate(160%);
            -webkit-backdrop-filter: blur(24px) saturate(160%);
            box-shadow: 0 18px 50px rgba(2, 6, 23, .55), inset 0 1px 0 rgba(255, 255, 255, .22), inset 0 -1px 0 rgba(255, 255, 255, .05);
        }
        body.theme-liquid .glass-panel::before {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: radial-gradient(120% 80% at 0% 0%, rgba(255, 255, 255, .18), transparent 45%);
        }
        body.theme-liquid .glass-panel::after {
            content: '';
            position: absolute;
            top: -50%; left: -60%;
            width: 35%; height: 200%;
            pointer-events: none;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, .13), transparent);
            transform: rotate(18deg);
            transition: left .85s ease;
        }
        body.theme-liquid .glass-panel:hover::after { left: 125%; }

        body.theme-liquid #appSidebar {
            background: linear-gradient(160deg, rgba(15, 23, 42, .82), rgba(2, 6, 23, .72));
            backdrop-filter: blur(26px) saturate(160%);
            -webkit-backdrop-filter: blur(26px) saturate(160%);
            border-right: 1px solid rgba(255, 255, 255, .12);
            box-shadow: 18px 0 50px rgba(0, 0, 0, .45), inset -1px 0 0 rgba(255, 255, 255, .06);
        }
        body.theme-liquid #sidebarOverlay {
            background: rgba(2, 6, 23, .55);
            backdrop-filter: blur(6px);
        }
        body.theme-liquid #top { padding: 1rem 1.25rem; }

        body.theme-liquid .glass-btn {
            border: 1px solid rgba(255, 255, 255, .16);
            background: linear-gradient(135deg, rgba(255, 255, 255, .12), rgba(255, 255, 255, .03));
            box-shadow: 0 6px 18px rgba(2, 6, 23, .35), inset 0 1px 0 rgba(255, 255, 255, .2);
            backdrop-filter: blur(10px);
            transition: all .25s ease;
        }
        body.theme-liquid .glass-btn:hover {
            border-color: rgba(249, 115, 22, .55);
            background: linear-gradient(135deg, rgba(249, 115, 22, .22), rgba(249, 115, 22, .06));
            box-shadow: 0 10px 25px rgba(249, 115, 22, .18), inset 0 1px 0 rgba(255, 255, 255, .3);
            transform: translateY(-1px);
        }

        body.theme-liquid .sidebar-link {
            border: 1px solid transparent;
            background: rgba(255, 255, 255, .03);
        }
        body.theme-liquid .sidebar-link:hover {
            background: linear-gradient(90deg, rgba(255, 255, 255, .10), rgba(255, 255, 255, .03));
            border-color: rgba(255, 255, 255, .12);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .12);
        }
        body.theme-liquid .sidebar-link.active {
            background: linear-gradient(90deg, rgba(249, 115, 22, .25), rgba(249, 115, 22, .05));
            border-color: rgba(249, 115, 22, .35);
            box-shadow: inset 3px 0 0 #fb923c, 0 8px 20px rgba(249, 115, 22, .12);
        }

        body.theme-liquid table thead { background: rgba(255, 255, 255, .04); }
        body.theme-liquid tbody tr { transition: background .2s ease; }
        body.theme-liquid tbody tr:hover { background: rgba(255, 255, 255, .06); }

        body.theme-liquid .leaflet-tile-pane {
            filter: saturate(.75) brightness(.9) contrast(1.08) hue-rotate(-8deg);
        }
        body.theme-liquid .leaflet-popup-content-wrapper,
        body.theme-liquid .leaflet-popup-tip {
            background: linear-gradient(135deg, rgba(15, 23, 42, .94), rgba(2, 6, 23, .9));
            border: 1px solid rgba(255, 255, 255, .14);
            backdrop-filter: blur(14px);
        }
        body.theme-liquid .leaflet-bar a {
            background: rgba(15, 23, 42, .82);
            border-bottom-color: rgba(255, 255, 255, .1);
            backdrop-filter: blur(8px);
        }
        body.theme-liquid .leaflet-control-attribution {
            background: rgba(2, 6, 23, .6) !important;
            color: #64748b !important;
            backdrop-filter: blur(6px);
        }

        /* ===== Loading screen: Equalizer Bars ===== */
        #page-loader {
            position: fixed;
            inset: 0;
            z-index: 10000;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 1.5rem;
            background:
                radial-gradient(circle at 20% 10%, rgba(249, 115, 22, .18), transparent 38%),
                radial-gradient(circle at 80% 0%, rgba(56, 189, 248, .12), transparent 34%),
                #050814;
            transition: opacity .55s ease, visibility .55s ease;
        }
        #page-loader.is-hidden {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }
        .loader-brand {
            display: flex;
            align-items: center;
            gap: .75rem;
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: .04em;
            color: #fff;
        }
        .loader-brand .loader-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 3rem;
            height: 3rem;
            border-radius: 1rem;
            background: linear-gradient(135deg, #fbbf24, #ea580c);
            box-shadow: 0 12px 30px rgba(249, 115, 22, .35);
            font-size: 1.5rem;
        }
        .loader-brand .loader-badge {
            margin-left: .15rem;
            padding: .2rem .55rem;
            border-radius: 999px;
            font-size: .625rem;
            font-weight: 700;
            letter-spacing: .12em;
            color: #fdba74;
            background: rgba(249, 115, 22, .14);
            box-shadow: inset 0 0 0 1px rgba(249, 115, 22, .28);
        }
        .eq-bars {
            display: flex;
            align-items: flex-end;
            justify-content: center;
            gap: .45rem;
            height: 64px;
            padding: 1rem 1.25rem;
            border-radius: 1.25rem;
            border: 1px solid rgba(255, 255, 255, .1);
            background: linear-gradient(135deg, rgba(255, 255, 255, .1), rgba(255, 255, 255, .03));
            box-shadow: 0 18px 45px rgba(2, 6, 23, .45), inset 0 1px 0 rgba(255, 255, 255, .16);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }
        .eq-bars span {
            display: block;
            width: 10px;
            height: 100%;
            border-radius: 999px;
            transform-origin: bottom;
            animation: eq-bounce 1s ease-in-out infinite;
            box-shadow: 0 0 18px rgba(249, 115, 22, .25);
        }
        .eq-bars span:nth-child(1) { background: linear-gradient(to top, #ea580c, #fb923c); animation-delay: 0s;    animation-duration: .85s; }
        .eq-bars span:nth-child(2) { background: linear-gradient(to top, #f97316, #fbbf24); animation-delay: .12s;  animation-duration: .95s; }
        .eq-bars span:nth-child(3) { background: linear-gradient(to top, #fb923c, #fde68a); animation-delay: .24s;  animation-duration: .75s; }
        .eq-bars span:nth-child(4) { background: linear-gradient(to top, #38bdf8, #7dd3fc); animation-delay: .36s;  animation-duration: 1.05s; box-shadow: 0 0 18px rgba(56, 189, 248, .25); }
        .eq-bars span:nth-child(5) { background: linear-gradient(to top, #f97316, #fdba74); animation-delay: .48s;  animation-duration: .9s; }
        @keyframes eq-bounce {
            0%, 100% { transform: scaleY(.18); opacity: .55; }
            50%      { transform: scaleY(1);   opacity: 1; }
        }
        .loader-text {
            font-size: .8125rem;
            font-weight: 500;
            letter-spacing: .08em;
            color: #94a3b8;
            text-transform: uppercase;
        }
        .loader-text::after {
            content: '';
            display: inline-block;
            width: 1.5em;
            text-align: left;
            animation: loader-dots 1.5s steps(4, end) infinite;
        }
        @keyframes loader-dots {
            0%   { content: ''; }
            25%  { content: '.'; }
            50%  { content: '..'; }
            75%  { content: '...'; }
        }
        @media (prefers-reduced-motion: reduce) {
            .eq-bars span { animation: none; transform: scaleY(.55); opacity: .85; }
            .loader-text::after { animation: none; content: '...'; }
            #page-loader { transition: none; }
        }
    </style>
</head>
<body class="theme-liquid min-h-screen bg-slate-950 text-slate-100 antialiased">

{{-- Loading screen: Equalizer Bars --}}
<div id="page-loader" role="status" aria-live="polite" aria-label="Memuat EXCATRACK">
    <div class="loader-brand">
        <span class="loader-icon" aria-hidden="true">🚜</span>
        <span>EXCATRACK</span>
        <span class="loader-badge">BETA</span>
    </div>
    <div class="eq-bars" aria-hidden="true">
        <span></span><span></span><span></span><span></span><span></span>
    </div>
    <p class="loader-text">Memuat dashboard</p>
</div>

@php
    $primaryAlert = $openAlerts->first();
@endphp

    {{-- Sidebar navigasi --}}
    <aside id="appSidebar"
           class="fixed inset-y-0 left-0 z-[2000] flex w-[272px] flex-col border-r border-slate-800/80 bg-slate-950/95 shadow-2xl shadow-black/60 backdrop-blur-xl">
        <div class="flex items-center gap-3 border-b border-slate-800/80 px-5 py-5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-amber-400 to-orange-600 text-xl shadow-lg shadow-orange-900/40">
                🚜
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2">
                    <span class="truncate text-sm font-extrabold tracking-wide text-white">EXCATRACK</span>
                    <span class="rounded bg-orange-500/15 px-1.5 py-0.5 text-[9px] font-bold tracking-wider text-orange-300">BETA</span>
                </div>
                <p class="truncate text-[10px] text-slate-500">Fleet Monitoring System</p>
            </div>
            <button id="sidebarClose" type="button" aria-label="Tutup menu"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-800 hover:text-white lg:hidden">
                ✕
            </button>
        </div>

        <nav class="sidebar-scroll flex-1 overflow-y-auto px-3 py-4" aria-label="Navigasi utama">
            <p class="px-3 pb-2 pt-1 text-[10px] font-bold uppercase tracking-[.2em] text-slate-600">Menu Utama</p>

            <a href="#top" data-section class="sidebar-link {{ $package === 'ALL' ? 'active' : '' }}">
                <span class="w-5 text-center text-base">🏠</span><span>Dashboard</span>
            </a>
            <a href="#statistik" data-section class="sidebar-link">
                <span class="w-5 text-center text-base">📈</span><span>Ringkasan</span>
            </a>
            <a href="#peta" data-section class="sidebar-link">
                <span class="w-5 text-center text-base">🗺️</span><span>Peta Armada</span>
                <span class="ml-auto rounded-full bg-sky-500/15 px-1.5 py-0.5 text-[9px] text-sky-300">LIVE</span>
            </a>
            <a href="#grafik" data-section class="sidebar-link">
                <span class="w-5 text-center text-base">📊</span><span>Grafik BBM</span>
            </a>
            <a href="#visual3d" data-section class="sidebar-link">
                <span class="w-5 text-center text-base">🧊</span><span>Visualisasi 3D</span>
            </a>
            <a href="#armada" data-section class="sidebar-link">
                <span class="w-5 text-center text-base">📋</span><span>Status Armada</span>
            </a>
            <a href="#operator" data-section class="sidebar-link">
                <span class="w-5 text-center text-base">👷</span><span>Monitoring Operator</span>
                <span class="ml-auto rounded-full bg-cyan-500/15 px-1.5 py-0.5 text-[9px] text-cyan-300">SENSOR</span>
            </a>
            @if ($primaryAlert)
                <a href="#alert" data-section class="sidebar-link">
                    <span class="w-5 text-center text-base">⚠️</span><span>Alert Darurat</span>
                    <span class="ml-auto rounded-full bg-rose-500 px-1.5 py-0.5 text-[9px] font-bold text-white">{{ $openAlerts->count() }}</span>
                </a>
            @endif

            <p class="px-3 pb-2 pt-6 text-[10px] font-bold uppercase tracking-[.2em] text-slate-600">Filter Paket</p>
            <a href="{{ route('dashboard') }}" class="sidebar-link">
                <span class="w-5 text-center text-base">🌐</span><span>Semua Unit</span>
            </a>
            <a href="{{ route('dashboard', ['package' => 'PRO']) }}" class="sidebar-link {{ $package === 'PRO' ? 'active' : '' }}">
                <span class="w-5 text-center text-base">💎</span><span>Paket PRO</span>
            </a>
            <a href="{{ route('dashboard', ['package' => 'LITE']) }}" class="sidebar-link {{ $package === 'LITE' ? 'active' : '' }}">
                <span class="w-5 text-center text-base">🔹</span><span>Paket LITE</span>
            </a>

            <p class="px-3 pb-2 pt-6 text-[10px] font-bold uppercase tracking-[.2em] text-slate-600">Aksi & Dokumentasi</p>
            <a href="{{ route('excatrack.export', $package === 'ALL' ? [] : ['package' => $package]) }}" class="sidebar-link">
                <span class="w-5 text-center text-base">⬇️</span><span>Export CSV</span>
            </a>
            <a href="#telemetri" data-section class="sidebar-link">
                <span class="w-5 text-center text-base">🔌</span><span>Endpoint API</span>
            </a>
            <form method="POST" action="{{ route('excatrack.reset') }}" onsubmit="return confirm('Reset seluruh data demo ke kondisi awal?')">
                @csrf
                <input type="hidden" name="package" value="{{ $package }}">
                <button type="submit" class="sidebar-link w-full">
                    <span class="w-5 text-center text-base">⟲</span><span>Reset Demo</span>
                </button>
            </form>
        </nav>

        <div class="border-t border-slate-800/80 px-5 py-4">
            <div class="mb-2 flex items-center justify-between text-[10px] text-slate-500">
                <span>Status sistem</span>
                <span class="flex items-center gap-1.5 font-semibold text-emerald-400">
                    <i class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-400"></i> Online
                </span>
            </div>
            <p class="text-[10px] leading-relaxed text-slate-600">EXCATRACK · Laravel {{ app()->version() }}<br>MySQL <code class="text-slate-500">excatrack</code></p>
        </div>
    </aside>

    <div id="sidebarOverlay" class="fixed inset-0 z-[1990] bg-slate-950/75 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>

@php
    $statusStyles = [
        'ON' => 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/30',
        'IDLE' => 'bg-amber-500/15 text-amber-300 ring-amber-500/30',
        'OFF' => 'bg-rose-500/15 text-rose-300 ring-rose-500/30',
    ];

    $maintenanceStyles = [
        'safe' => 'bg-emerald-400',
        'soon' => 'bg-amber-400',
        'overdue' => 'bg-rose-500',
    ];

    $cards = [
        ['label' => 'Total Unit', 'value' => $stats['total'], 'hint' => "{$stats['pro']} PRO · {$stats['lite']} LITE", 'dot' => 'bg-sky-400', 'icon' => '🚜'],
        ['label' => 'Mesin ON', 'value' => $stats['online'], 'hint' => 'Telemetri aktif', 'dot' => 'bg-emerald-400', 'icon' => '🟢'],
        ['label' => 'Operator Aktif', 'value' => $stats['operator_active'], 'hint' => "{$stats['operator_missing']} ON tanpa operator", 'dot' => 'bg-cyan-400', 'icon' => '👷'],
        ['label' => 'Alert Aktif', 'value' => $stats['open_alerts'], 'hint' => 'BBM & operator', 'dot' => 'bg-rose-500', 'icon' => '⚠️'],
        ['label' => 'BBM Rendah', 'value' => $stats['low_fuel'], 'hint' => 'Di bawah 20%', 'dot' => 'bg-amber-400', 'icon' => '⛽'],
        ['label' => 'Maintenance', 'value' => $stats['maintenance_due'], 'hint' => 'Jatuh tempo ≤ 100 jam', 'dot' => 'bg-violet-400', 'icon' => '🔧'],
    ];
@endphp

<div id="appWrapper" class="mx-auto max-w-[1500px] px-4 py-6 transition-[padding] duration-300 sm:px-6">

    {{-- Header --}}
    <header id="top" class="section-anchor mb-6 flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex items-center gap-3 sm:gap-4">
            <button id="sidebarToggle" type="button" aria-label="Buka menu" aria-expanded="false"
                    class="group flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-700/80 bg-slate-900/80 text-slate-300 shadow-lg shadow-black/20 transition hover:border-orange-500/60 hover:text-orange-300">
                <span class="flex flex-col gap-[5px]">
                    <span class="block h-0.5 w-5 rounded bg-current transition group-hover:bg-orange-400"></span>
                    <span class="block h-0.5 w-5 rounded bg-current transition group-hover:bg-orange-400"></span>
                    <span class="block h-0.5 w-5 rounded bg-current transition group-hover:bg-orange-400"></span>
                </span>
            </button>
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-400 to-orange-600 text-2xl shadow-lg shadow-orange-900/40">
                🚜
            </div>
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">EXCATRACK</h1>
                    <span class="rounded-full bg-orange-500/15 px-2.5 py-1 text-[10px] font-bold tracking-widest text-orange-300 ring-1 ring-orange-500/30">BETA</span>
                </div>
                <p class="mt-0.5 text-sm text-slate-400">
                    Monitoring armada ekskavator · Area industri Batam · Deteksi pencurian BBM otomatis
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="glass rounded-xl border border-slate-800/80 px-3 py-2 text-xs text-slate-400">
                <span class="mr-2 inline-block h-2 w-2 animate-pulse rounded-full bg-emerald-400"></span>
                <span id="liveClock">--:--:--</span> WIB
            </div>

            <nav class="glass flex rounded-xl border border-slate-800/80 p-1" aria-label="Filter paket">
                @foreach (['ALL' => 'Semua', 'PRO' => 'PRO', 'LITE' => 'LITE'] as $key => $label)
                    <a href="{{ route('dashboard', $key === 'ALL' ? [] : ['package' => $key]) }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $package === $key ? 'bg-orange-500 text-white shadow' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            <a href="{{ route('excatrack.export', $package === 'ALL' ? [] : ['package' => $package]) }}"
               class="rounded-xl border border-slate-700 bg-slate-800/70 px-4 py-2 text-xs font-semibold text-slate-200 transition hover:border-slate-500 hover:bg-slate-700">
                ⬇ Export CSV
            </a>

            <form method="POST" action="{{ route('excatrack.reset') }}" onsubmit="return confirm('Reset seluruh data demo ke kondisi awal?')">
                @csrf
                <input type="hidden" name="package" value="{{ $package }}">
                <button type="submit"
                        class="rounded-xl border border-slate-700 bg-slate-900 px-4 py-2 text-xs font-semibold text-slate-300 transition hover:border-slate-500 hover:text-white">
                    ⟲ Reset
                </button>
            </form>
        </div>
    </header>

    {{-- Flash --}}
    @if (session('success'))
        <div class="mb-5 flex items-center gap-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">
            <span class="text-lg">✓</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Banner alert darurat --}}
    @if ($primaryAlert)
        <div id="alert" class="section-anchor mb-6 overflow-hidden rounded-2xl border border-rose-500/40 bg-gradient-to-r from-rose-950/90 via-rose-900/60 to-slate-950 shadow-lg shadow-rose-950/30">
            <div class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-4">
                    <div class="relative mt-0.5 flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-500/20 text-2xl text-rose-300">
                        ⚠
                        <span class="absolute -right-1 -top-1 h-3 w-3 animate-ping rounded-full bg-rose-400"></span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-bold uppercase tracking-widest text-rose-300">
                                {{ $primaryAlert->alert_type === 'FUEL_THEFT' ? 'Alert Darurat · Pencurian BBM' : 'Alert Darurat · Operator Tidak Terdeteksi' }}
                            </h2>
                            @if ($openAlerts->count() > 1)
                                <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[10px] font-bold text-white">+{{ $openAlerts->count() - 1 }} lainnya</span>
                            @endif
                        </div>
                        @if ($primaryAlert->alert_type === 'FUEL_THEFT')
                            <p class="mt-1 text-sm text-rose-100/90">
                                <strong class="text-white">{{ $primaryAlert->excavator->unit_code }}</strong>
                                ({{ $primaryAlert->excavator->area }}) kehilangan
                                <strong class="text-white">{{ number_format($primaryAlert->drop_liters, 2) }} liter</strong>
                                BBM saat mesin <strong>OFF</strong>.
                                Terdeteksi {{ $primaryAlert->detected_at?->diffForHumans() }}.
                            </p>
                            <p class="mt-1 text-xs text-rose-200/60">
                                {{ $primaryAlert->fuel_before }} L → {{ $primaryAlert->fuel_after }} L · Koordinat {{ $primaryAlert->latitude }}, {{ $primaryAlert->longitude }}
                            </p>
                        @else
                            <p class="mt-1 text-sm text-rose-100/90">
                                <strong class="text-white">{{ $primaryAlert->excavator->unit_code }}</strong>
                                ({{ $primaryAlert->excavator->area }}) dinyatakan <strong>ON</strong>, tetapi operator tidak terdeteksi
                                oleh sensor kursi &amp; kamera. Terdeteksi {{ $primaryAlert->detected_at?->diffForHumans() }}.
                            </p>
                            <p class="mt-1 text-xs text-rose-200/60">{{ $primaryAlert->notes }}</p>
                        @endif
                    </div>
                </div>
                <span class="shrink-0 rounded-full border border-rose-400/30 bg-rose-500/10 px-3 py-1.5 text-center text-[11px] font-bold uppercase tracking-wider text-rose-200">
                    Tindak lanjuti tim lapangan
                </span>
            </div>
        </div>
    @endif

    {{-- Statistik --}}
    <section id="statistik" class="section-anchor mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($cards as $card)
            <div class="group relative overflow-hidden rounded-2xl border border-slate-800/80 bg-slate-900/60 p-4 transition duration-300 hover:-translate-y-1 hover:border-orange-500/40 hover:shadow-xl hover:shadow-orange-950/20">
                <div class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-white/15 to-transparent"></div>
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 text-xs font-medium text-slate-400">
                            <span class="h-2 w-2 shrink-0 rounded-full {{ $card['dot'] }}"></span>
                            <span class="truncate">{{ $card['label'] }}</span>
                        </div>
                        <div class="mt-2 text-3xl font-bold tracking-tight text-white">{{ $card['value'] }}</div>
                        <div class="mt-1 truncate text-[11px] text-slate-500">{{ $card['hint'] }}</div>
                    </div>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-800/80 text-lg transition group-hover:bg-orange-500/15">
                        {{ $card['icon'] }}
                    </span>
                </div>
            </div>
        @endforeach
    </section>

    {{-- Peta & Grafik --}}
    <section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-5">
        <div id="peta" class="section-anchor rounded-2xl border border-slate-800 bg-slate-900/60 p-4 xl:col-span-3">
            <div class="mb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-white">Peta Posisi Armada</h2>
                    <p class="text-xs text-slate-500">Titik koordinat area industri Pulau Batam</p>
                </div>
                <span class="rounded-full bg-sky-500/10 px-2.5 py-1 text-[10px] font-semibold text-sky-300 ring-1 ring-sky-500/20">GPS LIVE</span>
            </div>

            <div class="relative overflow-hidden rounded-xl border border-slate-800">
                <div id="exca-map" class="h-[420px] w-full"></div>
                <div class="pointer-events-none absolute bottom-3 left-3 z-[1000] rounded-lg border border-slate-700/80 bg-slate-950/85 px-3 py-2 text-[10px] text-slate-300 backdrop-blur">
                    <div class="mb-1 font-semibold text-slate-200">Legenda status</div>
                    <div class="flex items-center gap-3">
                        <span><i class="mr-1 inline-block h-2 w-2 rounded-full bg-emerald-400"></i>ON</span>
                        <span><i class="mr-1 inline-block h-2 w-2 rounded-full bg-amber-400"></i>IDLE</span>
                        <span><i class="mr-1 inline-block h-2 w-2 rounded-full bg-rose-500"></i>OFF / Alert</span>
                    </div>
                </div>
            </div>
        </div>

        <div id="grafik" class="section-anchor rounded-2xl border border-slate-800 bg-slate-900/60 p-4 xl:col-span-2">
            <div class="mb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-white">Level Solar / BBM</h2>
                    <p class="text-xs text-slate-500">Riwayat 12 jam terakhir (liter)</p>
                </div>
                <span class="text-lg">📈</span>
            </div>
            <div class="h-[420px]">
                <canvas id="fuelChart"></canvas>
            </div>
        </div>
    </section>

    {{-- Monitoring operator --}}
    <section id="operator" class="section-anchor mb-6 rounded-2xl border border-slate-800 bg-slate-900/60 p-4">
        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-bold text-white">Monitoring Operator · Sensor Kursi + YOLO</h2>
                <p class="text-xs text-slate-500">Fusi dua sensor per unit · pembaruan terakhir dari gateway LoRa</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-[10px]">
                <span class="rounded-full bg-cyan-500/10 px-2.5 py-1 font-semibold text-cyan-300 ring-1 ring-cyan-500/20">AMBANG 30 kg</span>
                <span class="rounded-full bg-violet-500/10 px-2.5 py-1 font-semibold text-violet-300 ring-1 ring-violet-500/20">YOLO ≥ 0,5</span>
                <span class="rounded-full bg-sky-500/10 px-2.5 py-1 font-semibold text-sky-300 ring-1 ring-sky-500/20">LoRa LIVE</span>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            @forelse ($excavators as $excavator)
                @php
                    $opStyle = match ($excavator->operator_status) {
                        'present' => 'bg-cyan-500/15 text-cyan-300 ring-cyan-500/30',
                        'absent' => 'bg-rose-500/15 text-rose-300 ring-rose-500/30',
                        default => 'bg-slate-500/15 text-slate-400 ring-slate-500/30',
                    };
                    $opLabel = match ($excavator->operator_status) {
                        'present' => 'Ada operator',
                        'absent' => 'Tanpa operator',
                        default => 'Belum ada data',
                    };
                    $weightPct = min(100, (int) round((($excavator->seat_weight_kg ?? 0) / 30) * 100));
                    $confPct = min(100, (int) round(($excavator->vision_confidence ?? 0) * 100));
                    $agreeStyle = match ($excavator->operator_agreement) {
                        'both' => 'text-emerald-300',
                        'conflict' => 'text-rose-300',
                        'seat_only', 'vision_only' => 'text-amber-300',
                        default => 'text-slate-500',
                    };
                @endphp
                <article data-operator-unit="{{ $excavator->unit_code }}"
                         class="rounded-2xl border border-slate-800/80 bg-slate-950/40 p-4 transition hover:-translate-y-0.5 hover:border-cyan-500/40">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="truncate font-semibold text-white">{{ $excavator->unit_code }}</div>
                            <div class="truncate text-[11px] text-slate-500">{{ $excavator->area }} · {{ $excavator->name }}</div>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[9px] font-bold ring-1 {{ $statusStyles[$excavator->status] ?? $statusStyles['OFF'] }}">
                            {{ $excavator->status }}
                        </span>
                    </div>

                    <div class="mt-3">
                        <span data-op-status class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 {{ $opStyle }}">
                            <i class="h-1.5 w-1.5 rounded-full bg-current"></i>
                            {{ $opLabel }}
                        </span>
                    </div>

                    <div class="mt-4 space-y-3">
                        <div>
                            <div class="mb-1 flex justify-between text-[11px]">
                                <span class="text-slate-400">Berat kursi</span>
                                <span class="font-semibold text-white"><span data-op-weight>{{ $excavator->seat_weight_kg === null ? '-' : number_format($excavator->seat_weight_kg, 1) }}</span> kg</span>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-800">
                                <div data-op-weight-bar class="h-full rounded-full bg-cyan-400" style="width: {{ $weightPct }}%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="mb-1 flex justify-between text-[11px]">
                                <span class="text-slate-400">YOLO confidence</span>
                                <span class="font-semibold text-white"><span data-op-conf>{{ $excavator->vision_confidence === null ? '-' : number_format($excavator->vision_confidence * 100, 0) }}</span>%</span>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-800">
                                <div data-op-conf-bar class="h-full rounded-full bg-violet-400" style="width: {{ $confPct }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-2 text-[10px] text-slate-500">
                        <div>
                            <div class="uppercase tracking-wider">Fusi sensor</div>
                            <div data-op-agreement class="font-semibold {{ $agreeStyle }}">{{ $excavator->operator_agreement_label }}</div>
                        </div>
                        <div>
                            <div class="uppercase tracking-wider">LoRa</div>
                            <div data-op-lora class="font-semibold text-slate-300">
                                {{ $excavator->last_lora_rssi === null ? '-' : $excavator->last_lora_rssi.' dBm' }}
                                @if ($excavator->last_gateway_id)
                                    <span class="text-slate-600">· {{ $excavator->last_gateway_id }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 border-t border-slate-800/80 pt-2 text-[10px] text-slate-600">
                        Update <span data-op-time>{{ $excavator->operator_detected_at?->diffForHumans() ?? 'belum ada data' }}</span>
                    </div>
                </article>
            @empty
                <div class="col-span-full py-8 text-center text-sm text-slate-500">Tidak ada unit untuk paket {{ $package }}.</div>
            @endforelse
        </div>
    </section>

    {{-- Visualisasi 3D --}}
    <section id="visual3d" class="section-anchor mb-6 rounded-2xl border border-slate-800 bg-slate-900/60 p-4">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-bold text-white">Visualisasi 3D Unit</h2>
                <p class="text-xs text-slate-500">Model ekskavator interaktif · Orbit/zoom · sinkron status armada</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-[11px]">
                <span class="rounded-full bg-orange-500/10 px-2.5 py-1 font-semibold text-orange-300 ring-1 ring-orange-500/20">Three.js</span>
                <span class="rounded-full bg-slate-800 px-2.5 py-1 text-slate-300 ring-1 ring-slate-700">Drag: putar · Scroll: zoom</span>
            </div>
        </div>

        <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_320px]">
            <div class="relative overflow-hidden rounded-xl border border-slate-800 bg-slate-950/60">
                <div id="excavator3d" class="h-[420px] w-full"></div>
                <div id="excavator3d-fallback" class="hidden flex h-[420px] items-center justify-center p-8 text-center">
                    <div class="max-w-md rounded-2xl border border-slate-700 bg-slate-900/80 p-6">
                        <div class="mb-2 text-3xl">🧊</div>
                        <h3 class="text-sm font-bold text-white">WebGL tidak tersedia</h3>
                        <p class="mt-2 text-xs leading-relaxed text-slate-400">Browser/perangkat ini tidak mendukung WebGL, sehingga visualisasi 3D tidak dapat ditampilkan. Peta, grafik, dan data armada tetap berfungsi normal.</p>
                    </div>
                </div>
                <div class="pointer-events-none absolute bottom-3 left-3 z-10 rounded-lg border border-slate-700/80 bg-slate-950/85 px-3 py-2 text-[10px] text-slate-300 backdrop-blur">
                    <div class="font-semibold text-slate-200">Kontrol</div>
                    <div>Klik + drag untuk orbit · Scroll/pinch untuk zoom</div>
                </div>
            </div>

            <div class="rounded-xl border border-slate-800 bg-slate-950/40 p-4">
                <label for="unit3dSelect" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Pilih Unit Armada</label>
                <select id="unit3dSelect" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-200 outline-none transition focus:border-orange-500/60 focus:ring-2 focus:ring-orange-500/20">
                    @foreach ($excavators as $e)
                        <option value="{{ $e->unit_code }}">{{ $e->unit_code }} · {{ $e->name }}</option>
                    @endforeach
                </select>

                <div class="mt-4 grid grid-cols-2 gap-3">
                    <div class="rounded-lg border border-slate-800 bg-slate-900/70 p-3">
                        <div class="text-[10px] uppercase tracking-wider text-slate-500">Status Mesin</div>
                        <div class="mt-1"><span id="unit3dStatus" class="inline-flex items-center gap-1.5 rounded-full bg-slate-700/40 px-2.5 py-1 text-[11px] font-bold text-slate-300 ring-1 ring-slate-600">-</span></div>
                    </div>
                    <div class="rounded-lg border border-slate-800 bg-slate-900/70 p-3">
                        <div class="text-[10px] uppercase tracking-wider text-slate-500">Alert</div>
                        <div id="unit3dAlert" class="mt-1 text-xs font-bold text-slate-400">-</div>
                    </div>
                </div>

                <div class="mt-3 rounded-lg border border-slate-800 bg-slate-900/70 p-3">
                    <div class="text-[10px] uppercase tracking-wider text-slate-500">Level BBM</div>
                    <div id="unit3dFuel" class="mt-1 text-sm font-semibold text-white">-</div>
                </div>

                <div class="mt-4 space-y-4">
                    <label class="flex items-center justify-between gap-3 text-xs text-slate-300">
                        <span>Auto-rotate</span>
                        <input id="unit3dAutoRotate" type="checkbox" checked class="h-4 w-4 accent-orange-500">
                    </label>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between text-xs text-slate-300">
                            <label for="unit3dInspect">Inspeksi boom/arm/bucket</label>
                            <span class="text-[10px] text-slate-500">animasi</span>
                        </div>
                        <input id="unit3dInspect" type="range" min="0" max="100" value="35" class="w-full accent-orange-500">
                    </div>

                    <label class="flex items-center justify-between gap-3 text-xs text-slate-300">
                        <span>Highlight tangki/sensor BBM</span>
                        <input id="unit3dHighlightTank" type="checkbox" class="h-4 w-4 accent-sky-400">
                    </label>
                </div>

                <button id="unit3dReset" type="button" class="mt-4 w-full rounded-lg border border-slate-700 bg-slate-800/80 px-3 py-2 text-xs font-semibold text-slate-200 transition hover:border-orange-500/50 hover:text-orange-300">
                    Reset Kamera
                </button>

                <p class="mt-3 text-[10px] leading-relaxed text-slate-500">
                    Model .glb/.gltf opsional: letakkan di <code class="text-slate-400">public/models/excavators/</code> (mis. <code class="text-slate-400">exc-001.glb</code>) atau <code class="text-slate-400">public/models/excavator.glb</code>. Jika tidak ada, fallback model prosedural otomatis dipakai.
                </p>
            </div>
        </div>
    </section>

    {{-- Tabel armada & maintenance --}}
    <section id="armada" class="section-anchor rounded-2xl border border-slate-800 bg-slate-900/60">
        <div class="flex flex-col gap-2 border-b border-slate-800 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-bold text-white">Status Armada & preventive maintenance</h2>
                <p class="text-xs text-slate-500">Menampilkan {{ $excavators->count() }} unit · paket {{ $package }}</p>
            </div>
            <div class="text-[11px] text-slate-500">
                Ambang deteksi: <strong class="text-rose-300">OFF + penurunan &gt; 5 L</strong>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[1240px] text-left text-sm">
                <thead class="bg-slate-950/40 text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Unit</th>
                        <th class="px-4 py-3 font-semibold">Area / Paket</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Operator (Sensor)</th>
                        <th class="px-4 py-3 font-semibold">Level BBM</th>
                        <th class="px-4 py-3 font-semibold">Koordinat GPS</th>
                        <th class="px-4 py-3 font-semibold">Hour Meter</th>
                        <th class="px-4 py-3 font-semibold">Maintenance</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi Demo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80">
                    @forelse ($excavators as $excavator)
                        <tr class="transition hover:bg-slate-800/30">
                            <td class="px-5 py-4">
                                <div class="font-semibold text-white">{{ $excavator->unit_code }}</div>
                                <div class="text-xs text-slate-500">{{ $excavator->name }}</div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="text-slate-200">{{ $excavator->area }}</div>
                                <span class="mt-1 inline-block rounded px-1.5 py-0.5 text-[10px] font-bold {{ $excavator->is_pro ? 'bg-violet-500/15 text-violet-300' : 'bg-sky-500/15 text-sky-300' }}">
                                    {{ $excavator->package }}
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 {{ $statusStyles[$excavator->status] ?? $statusStyles['OFF'] }}">
                                    <i class="h-1.5 w-1.5 rounded-full bg-current"></i>
                                    {{ $excavator->status }}
                                </span>
                                @if ($excavator->fuelAlerts->isNotEmpty())
                                    <div class="mt-1 text-[10px] font-semibold text-rose-400">● ALERT AKTIF</div>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                @php
                                    $operatorStyle = match ($excavator->operator_status) {
                                        'present' => 'bg-cyan-500/15 text-cyan-300 ring-cyan-500/30',
                                        'absent' => 'bg-rose-500/15 text-rose-300 ring-rose-500/30',
                                        default => 'bg-slate-500/15 text-slate-400 ring-slate-500/30',
                                    };
                                    $operatorLabel = match ($excavator->operator_status) {
                                        'present' => 'Ada operator',
                                        'absent' => 'Tanpa operator',
                                        default => 'Belum ada data',
                                    };
                                @endphp
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 {{ $operatorStyle }}">
                                    <i class="h-1.5 w-1.5 rounded-full bg-current"></i>
                                    {{ $operatorLabel }}
                                </span>
                                <div class="mt-1 text-[10px] text-slate-500">
                                    Kursi {{ $excavator->seat_weight_kg === null ? '-' : number_format($excavator->seat_weight_kg, 1).' kg' }}
                                </div>
                                <div class="text-[10px] text-slate-500">
                                    YOLO {{ $excavator->vision_confidence === null ? '-' : number_format($excavator->vision_confidence, 2) }}
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="mb-1 flex justify-between text-xs">
                                    <span class="font-semibold text-white">{{ number_format($excavator->fuel_level, 1) }} L</span>
                                    <span class="text-slate-500">{{ $excavator->fuel_percent }}%</span>
                                </div>
                                <div class="h-1.5 w-32 overflow-hidden rounded-full bg-slate-800">
                                    <div class="h-full rounded-full {{ $excavator->fuel_percent < 20 ? 'bg-rose-500' : ($excavator->fuel_percent < 40 ? 'bg-amber-400' : 'bg-emerald-400') }}"
                                         style="width: {{ min(100, $excavator->fuel_percent) }}%"></div>
                                </div>
                                <div class="mt-1 text-[10px] text-slate-600">Kapasitas {{ number_format($excavator->fuel_capacity, 0) }} L</div>
                            </td>
                            <td class="px-4 py-4 font-mono text-[11px] text-slate-400">
                                {{ number_format($excavator->latitude, 4) }}<br>{{ number_format($excavator->longitude, 4) }}
                            </td>
                            <td class="px-4 py-4">
                                <div class="font-semibold text-slate-200">{{ number_format($excavator->hour_meter) }} jam</div>
                                <div class="text-[10px] text-slate-500">Update {{ $excavator->last_telemetry_at?->diffForHumans() ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="mb-1 flex justify-between text-[11px]">
                                    <span class="capitalize text-slate-400">{{ $excavator->maintenance_status }}</span>
                                    <span class="font-semibold {{ $excavator->maintenance_remaining_hours <= 0 ? 'text-rose-400' : 'text-slate-300' }}">
                                        {{ $excavator->maintenance_remaining_hours }} jam lagi
                                    </span>
                                </div>
                                <div class="h-1.5 w-32 overflow-hidden rounded-full bg-slate-800">
                                    <div class="h-full rounded-full {{ $maintenanceStyles[$excavator->maintenance_status] }}"
                                         style="width: {{ $excavator->maintenance_progress }}%"></div>
                                </div>
                                <div class="mt-1 text-[10px] text-slate-600">Service @ {{ number_format($excavator->last_maintenance_hour) }} jam</div>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <form method="POST" action="{{ route('excatrack.simulate-theft', $excavator) }}"
                                      onsubmit="return confirm('Simulasikan pencurian BBM -25 L pada {{ $excavator->unit_code }}?')">
                                    @csrf
                                    <input type="hidden" name="package" value="{{ $package }}">
                                    <button type="submit"
                                            class="rounded-lg bg-rose-500/15 px-3 py-2 text-[11px] font-bold text-rose-300 ring-1 ring-rose-500/30 transition hover:bg-rose-500 hover:text-white">
                                        ⚠ Simulasi -25 L
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-12 text-center text-sm text-slate-500">
                                Tidak ada unit untuk paket {{ $package }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Footer / dokumentasi endpoint --}}
    <footer id="telemetri" class="section-anchor mt-6 grid gap-4 rounded-2xl border border-slate-800 bg-slate-900/40 p-5 text-xs text-slate-500 lg:grid-cols-2">
        <div>
            <h3 class="mb-2 font-bold text-slate-300">Endpoint telemetri ESP32</h3>
            <pre class="overflow-x-auto rounded-xl bg-slate-950 p-3 font-mono text-[11px] leading-relaxed text-emerald-300"><code>POST /api/telemetry
X-Gateway-Token: &lt;LORA_GATEWAY_TOKEN&gt;
{
  "unit_code": "EXC-001",
  "status": "ON",
  "fuel_level": 120.5,
  "latitude": 1.1752,
  "longitude": 103.9915,
  "hour_meter": 12450,
  "seat_weight_kg": 78.4,
  "operator_detected": true,
  "vision_confidence": 0.87,
  "lora": { "rssi": -87, "snr": 9.2, "gateway_id": "GW-BATAM-01" }
}</code></pre>
        </div>
        <div class="space-y-2">
            <h3 class="font-bold text-slate-300">Logika deteksi pencurian</h3>
            <p>Jika <code class="text-rose-300">status = OFF</code> dan level BBM turun <strong class="text-white">&gt; 5 liter</strong> dibanding pembacaan sebelumnya, sistem otomatis membuat alert <code class="text-rose-300">FUEL_THEFT</code> berstatus <code>open</code> dan menampilkan banner darurat.</p>
            <p>Setiap payload juga disimpan ke tabel <code>fuel_readings</code> sebagai sumber grafik Chart.js.</p>
            <p class="pt-2">Fusi operator: berat kursi <strong class="text-white">≥ 30 kg</strong> <em>dan</em> YOLO <code>operator_detected = true</code> dengan confidence <strong class="text-white">≥ 0.5</strong>. Jika mesin <code>ON</code> tetapi fusi menyatakan tidak ada operator, sistem membuat alert <code class="text-rose-300">OPERATOR_MISSING</code> (maks. 1 alert per 30 menit). Riwayat bisa dilihat di <code>GET /api/operator-detections</code>.</p>
            <p class="pt-2 text-slate-600">EXCATRACK · Laravel {{ app()->version() }} · MySQL <code>excatrack</code></p>
        </div>
    </footer>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    const fleet = {!! Illuminate\Support\Js::from($mapData) !!};
    const chartData = {!! Illuminate\Support\Js::from($chartData) !!};
    const currentPackage = @json($package);
    const fleetEndpoint = @json(route('fleet.index'));

    function updateClock() {
        const el = document.getElementById('liveClock');
        if (el) {
            el.textContent = new Date().toLocaleTimeString('id-ID', {
                hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
            });
        }
    }
    updateClock();
    setInterval(updateClock, 1000);

    // Peta Leaflet
    if (typeof L !== 'undefined' && fleet.length) {
        const map = L.map('exca-map').setView([1.06, 103.95], 11);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 18
        }).addTo(map);

        const markers = new Map();
        const bounds = [];

        function markerColor(unit) {
            return unit.has_alert || unit.status === 'OFF'
                ? '#ef4444'
                : unit.status === 'IDLE' ? '#f59e0b' : '#22c55e';
        }

        function coordinateLabel(unit) {
            return `${Number(unit.latitude).toFixed(5)}, ${Number(unit.longitude).toFixed(5)}`;
        }

        function popupHtml(unit, color) {
            return `
                <div style="min-width:190px">
                    <div style="font-weight:700;color:#fff;font-size:13px">${unit.unit_code} · ${unit.area}</div>
                    <div style="color:#94a3b8;font-size:11px;margin-bottom:6px">${unit.name} · PAKET ${unit.package}</div>
                    <div style="font-size:12px;color:#e2e8f0">Status: <b style="color:${color}">${unit.status}</b>${unit.has_alert ? ' · ⚠ ALERT' : ''}</div>
                    <div style="font-size:12px;color:#e2e8f0">Operator: <b style="color:${unit.operator_status === 'present' ? '#22d3ee' : unit.operator_status === 'absent' ? '#fb7185' : '#94a3b8'}">${unit.operator_status === 'present' ? 'Ada' : unit.operator_status === 'absent' ? 'Tidak ada' : 'Unknown'}</b>${unit.seat_weight_kg !== null ? ' · ' + Number(unit.seat_weight_kg).toFixed(1) + ' kg' : ''}</div>
                    <div style="font-size:12px;color:#e2e8f0">BBM: <b>${unit.fuel_level.toLocaleString('id-ID')} L</b> (${unit.fuel_percent}%)</div>
                    <div style="font-size:12px;color:#e2e8f0">Hour meter: ${unit.hour_meter.toLocaleString('id-ID')} jam</div>
                    <div style="font-size:11px;color:#94a3b8;margin-top:4px">Service: ${unit.maintenance_remaining} jam lagi</div>
                    <div style="font-size:11px;color:#38bdf8;margin-top:4px">Koordinat: ${coordinateLabel(unit)}</div>
                </div>
            `;
        }

        function upsertMarker(unit) {
            const lat = Number(unit.latitude);
            const lng = Number(unit.longitude);

            if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                return;
            }

            const color = markerColor(unit);
            const latLng = [lat, lng];
            const tooltip = `${unit.unit_code} · ${coordinateLabel(unit)}`;
            let marker = markers.get(unit.unit_code);

            if (marker) {
                marker.setLatLng(latLng);
                marker.setStyle({ fillColor: color });
                marker.setPopupContent(popupHtml(unit, color));
                marker.setTooltipContent(tooltip);
                return;
            }

            marker = L.circleMarker(latLng, {
                radius: 11,
                color: '#0f172a',
                weight: 2,
                fillColor: color,
                fillOpacity: 0.9
            }).addTo(map);

            marker.bindTooltip(tooltip, { direction: 'top', offset: [0, -10] });
            marker.bindPopup(popupHtml(unit, color));
            markers.set(unit.unit_code, marker);
            bounds.push(latLng);
        }

        fleet.forEach(upsertMarker);

        if (bounds.length) {
            map.fitBounds(bounds, { padding: [45, 45], maxZoom: 18 });
        }

        // Panel operator ikut diperbarui oleh /api/fleet setiap 10 detik.
        function updateOperatorCard(unit) {
            const card = document.querySelector(`[data-operator-unit="${unit.unit_code}"]`);
            if (!card) {
                return;
            }

            const statusEl = card.querySelector('[data-op-status]');
            if (statusEl) {
                const unknown = unit.operator_status === 'unknown';
                const present = unit.operator_status === 'present';
                const style = unknown
                    ? 'bg-slate-500/15 text-slate-400 ring-slate-500/30'
                    : present
                        ? 'bg-cyan-500/15 text-cyan-300 ring-cyan-500/30'
                        : 'bg-rose-500/15 text-rose-300 ring-rose-500/30';
                const label = unknown ? 'Belum ada data' : present ? 'Ada operator' : 'Tanpa operator';

                statusEl.className = `inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ${style}`;
                statusEl.innerHTML = `<i class="h-1.5 w-1.5 rounded-full bg-current"></i> ${label}`;
            }

            const hasWeight = unit.seat_weight_kg !== null && unit.seat_weight_kg !== undefined;
            const weightEl = card.querySelector('[data-op-weight]');
            const weightBar = card.querySelector('[data-op-weight-bar]');
            if (hasWeight && weightEl) {
                weightEl.textContent = Number(unit.seat_weight_kg).toFixed(1);
            }
            if (hasWeight && weightBar) {
                weightBar.style.width = `${Math.min(100, Math.round((Number(unit.seat_weight_kg) / 30) * 100))}%`;
            }

            const hasConf = unit.vision_confidence !== null && unit.vision_confidence !== undefined;
            const confEl = card.querySelector('[data-op-conf]');
            const confBar = card.querySelector('[data-op-conf-bar]');
            if (hasConf && confEl) {
                confEl.textContent = Math.round(Number(unit.vision_confidence) * 100);
            }
            if (hasConf && confBar) {
                confBar.style.width = `${Math.min(100, Math.round(Number(unit.vision_confidence) * 100))}%`;
            }

            const agreeEl = card.querySelector('[data-op-agreement]');
            if (agreeEl && unit.operator_agreement_label) {
                const agreeStyle = {
                    both: 'text-emerald-300',
                    conflict: 'text-rose-300',
                    seat_only: 'text-amber-300',
                    vision_only: 'text-amber-300'
                }[unit.operator_agreement] || 'text-slate-500';

                agreeEl.textContent = unit.operator_agreement_label;
                agreeEl.className = `font-semibold ${agreeStyle}`;
            }

            const loraEl = card.querySelector('[data-op-lora]');
            if (loraEl) {
                const rssi = unit.last_lora_rssi === null || unit.last_lora_rssi === undefined
                    ? '-'
                    : `${unit.last_lora_rssi} dBm`;
                loraEl.textContent = rssi + (unit.last_gateway_id ? ` · ${unit.last_gateway_id}` : '');
            }

            const timeEl = card.querySelector('[data-op-time]');
            if (timeEl && unit.operator_detected_at) {
                timeEl.textContent = new Date(unit.operator_detected_at).toLocaleTimeString('id-ID', {
                    hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
                });
            }
        }

        // Segarkan posisi marker dari telemetry tanpa memuat ulang halaman.
        async function refreshFleet() {
            try {
                const url = `${fleetEndpoint}?package=${encodeURIComponent(currentPackage)}`;
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                });

                if (!response.ok) {
                    return;
                }

                const payload = await response.json();

                if (Array.isArray(payload.fleet)) {
                    payload.fleet.forEach((unit) => {
                        upsertMarker(unit);
                        updateOperatorCard(unit);
                    });
                    if (window.__exca3d && typeof window.__exca3d.refreshFleet === 'function') {
                        window.__exca3d.refreshFleet(payload.fleet);
                    }
                }
            } catch (error) {
                // Biarkan peta tetap tampil jika permintaan gagal.
            }
        }

        setInterval(refreshFleet, 10000);
        window.__excaFleetRefresh = refreshFleet;
        window.__excaSetFleet = (nextFleet) => { if (Array.isArray(nextFleet)) { fleet.splice(0, fleet.length, ...nextFleet); } };
    }

    // Grafik Chart.js
    if (typeof Chart !== 'undefined' && chartData.datasets.length) {
        new Chart(document.getElementById('fuelChart'), {
            type: 'line',
            data: {
                labels: chartData.labels,
                datasets: chartData.datasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#cbd5e1', boxWidth: 12, padding: 14, font: { size: 10 } }
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        borderColor: '#334155',
                        borderWidth: 1,
                        callbacks: { label: (ctx) => `${ctx.dataset.label}: ${ctx.parsed.y} L` }
                    }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(51,65,85,0.35)' },
                        ticks: { color: '#64748b', font: { size: 10 } }
                    },
                    y: {
                        beginAtZero: false,
                        grace: '10%',
                        grid: { color: 'rgba(51,65,85,0.35)' },
                        ticks: {
                            color: '#64748b',
                            font: { size: 10 },
                            callback: (value) => value + ' L'
                        },
                        title: { display: true, text: 'Level BBM (liter)', color: '#64748b', font: { size: 10 } }
                    }
                }
            }
        });
    }
</script>

<script>
    (function () {
        // Init 3D visualizer after Vite bundle is ready.
        const boot3D = () => {
            if (!window.initExcavator3D) { setTimeout(boot3D, 60); return; }
            const container = document.getElementById('excavator3d');
            if (!container) return;
            window.initExcavator3D({
                containerId: 'excavator3d',
                selectId: 'unit3dSelect',
                statusId: 'unit3dStatus',
                fuelId: 'unit3dFuel',
                alertId: 'unit3dAlert',
                autoRotateId: 'unit3dAutoRotate',
                inspectId: 'unit3dInspect',
                highlightId: 'unit3dHighlightTank',
                resetId: 'unit3dReset',
                fallbackId: 'excavator3d-fallback',
                fleet: {!! Illuminate\Support\Js::from($mapData) !!},
                initialUnit: @json($excavators->first()?->unit_code),
            });
            window.__exca3d = container._exca3d;
        };
        if (document.readyState === 'complete') boot3D();
        else window.addEventListener('load', boot3D, { once: true });
    })();
</script>

<script>
    (function () {
        const body = document.body;

        // Loading screen: sembunyikan setelah halaman siap.
        const pageLoader = document.getElementById('page-loader');
        const hideLoader = () => {
            if (!pageLoader || pageLoader.classList.contains('is-hidden')) return;
            pageLoader.classList.add('is-hidden');
            pageLoader.addEventListener('transitionend', () => pageLoader.remove(), { once: true });
        };
        window.addEventListener('load', () => setTimeout(hideLoader, 650), { once: true });
        // Fallback jika event load tertahan aset eksternal (CDN peta/grafik).
        setTimeout(hideLoader, 4000);

        // Terapkan permukaan kaca ke panel dan kontrol utama.
        document.querySelectorAll('#top, #statistik > div, #peta, #grafik, #visual3d, #armada, #telemetri')
            .forEach((el) => el.classList.add('glass-panel'));
        document.querySelectorAll('button, nav a, .sidebar-link, a[href*="export"]')
            .forEach((el) => el.classList.add('glass-btn'));

        const toggle = document.getElementById('sidebarToggle');
        const closeButton = document.getElementById('sidebarClose');
        const overlay = document.getElementById('sidebarOverlay');
        const links = Array.from(document.querySelectorAll('.sidebar-link[data-section]'));

        const isDesktop = () => window.matchMedia('(min-width: 1024px)').matches;

        function setSidebarOpen(open) {
            if (isDesktop()) {
                body.classList.toggle('sidebar-collapsed', !open);
            } else {
                body.classList.toggle('sidebar-open', open);
            }
            toggle.setAttribute('aria-expanded', String(open));
        }

        toggle.addEventListener('click', function () {
            const open = isDesktop()
                ? body.classList.contains('sidebar-collapsed')
                : !body.classList.contains('sidebar-open');
            setSidebarOpen(open);
        });

        closeButton?.addEventListener('click', () => setSidebarOpen(false));
        overlay?.addEventListener('click', () => setSidebarOpen(false));

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setSidebarOpen(false);
            }
        });

        links.forEach(function (link) {
            link.addEventListener('click', function () {
                if (!isDesktop()) {
                    setSidebarOpen(false);
                }
            });
        });

        // Sorot otomatis menu sesuai bagian yang sedang terlihat.
        const sections = links
            .map((link) => document.querySelector(link.getAttribute('href')))
            .filter(Boolean);

        if ('IntersectionObserver' in window && sections.length) {
            const observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) {
                        return;
                    }
                    links.forEach(function (link) {
                        link.classList.toggle('active', link.getAttribute('href') === '#' + entry.target.id);
                    });
                });
            }, { rootMargin: '-20% 0px -70% 0px' });

            sections.forEach((section) => observer.observe(section));
        }

        window.addEventListener('resize', function () {
            if (isDesktop()) {
                body.classList.remove('sidebar-open');
            } else {
                body.classList.remove('sidebar-collapsed');
            }
        });
    })();
</script>
</body>
</html>
