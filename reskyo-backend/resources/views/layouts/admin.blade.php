<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — RESKYO CDRRMO</title>

    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/brand/favicon-16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/brand/apple-touch-icon-180.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

    @livewireStyles
    @stack('styles')
</head>
<body>
<div class="rk-app">
    <button class="rk-menu-toggle" id="rk-menu-toggle" aria-label="Toggle navigation">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h18M3 6h18M3 18h18"/></svg>
    </button>
    <aside class="rk-sidebar" id="rk-sidebar">
        <div class="rk-sidebar-brand">
            <img src="{{ asset('images/brand/reskyo-logo-white.svg') }}" alt="RESKYO" class="rk-brand-mark">
            <div class="rk-brand-text">
                <span class="rk-brand-name">RESKYO</span>
                <span class="rk-brand-sub">CDRRMO Dashboard</span>
            </div>
        </div>

        <nav class="rk-nav">
            @php
                $nav = [
                    [route('dashboard'), 'dashboard', 'Dashboard', 'M5 3h4v4H5zM15 3h4v4h-4zM5 10h4v4H5zM15 10h4v4h-4zM5 17h4v4H5zM15 17h4v4h-4z'],
                    [route('incidents.index'), 'incidents.*', 'Incident Management', 'M3 5a2 2 0 0 1 2-2h3.28a1 1 0 0 1 .948.684l1.498 4.493a1 1 0 0 1-.502 1.21l-2.257 1.13a11.042 11.042 0 0 0 5.516 5.516l1.13-2.257a1 1 0 0 1 1.21-.502l4.493 1.498a1 1 0 0 1 .684.949V19a2 2 0 0 1-2 2h-1C9.716 21 3 14.284 3 6V5z'],

                    [route('prone-areas.index'), 'prone-areas.*', 'Prone Areas', 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z'],
                    [route('responders.index'), 'responders.*', 'Responder Management', 'M17 20h5v-2a4 4 0 0 0-3-3.87M9 20H4v-2a4 4 0 0 1 3-3.87m6-1.13a4 4 0 1 0-4 0m4 0c.4-.006.8 0 1.2.05M11 10a4 4 0 1 1-8 0 4 4 0 0 1 8 0zm10 1a3 3 0 1 1-6 0 3 3 0 0 1 6 0z'],
                    [route('vehicles.index'), 'vehicles.*', 'Vehicles', 'M9 17a2 2 0 1 1-4 0 2 2 0 0 1 4 0zm10 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0zM5 17H3v-5l2-5h9l3 5h2a2 2 0 0 1 2 2v3h-2M7 17h10'],
                    [route('dispatch.index'), 'dispatch.*', 'Volunteer Dispatch', 'M13 10V3L4 14h7v7l9-11h-7z'],
                    [route('monitoring.index'), 'monitoring', 'Incident Monitoring', 'M9 20l-5.447-2.724A1 1 0 0 1 3 16.382V5.618a1 1 0 0 1 1.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0 0 21 18.382V7.618a1 1 0 0 0-.553-.894L15 4m0 13V4m0 0L9 7'],
                    [route('agencies.index'), 'agencies', 'Partner Agency Coordination', 'M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16m14 0H5m14 0h3M5 21H2m8-12h4m-4 4h4m-4 4h4'],
                    [route('reports.index'), 'reports.index', 'Reports', 'M9 17v-6m0 6l-2-2m2 2l2-2m4 6h6M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z'],
                    [route('reports.narratives.index'), 'reports.narratives.*', 'Narrative Reports', 'M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2z'],
                    [route('users.index'), 'users', 'User Management', 'M12 4.354a4 4 0 1 1 0 5.292M15 21H3v-1a6 6 0 0 1 12 0v1zm0 0h6v-1a6 6 0 0 0-9-5.197M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0z'],
                    [route('notifications.index'), 'notifications', 'Notification Log', 'M15 17h5l-1.405-1.405A2.032 2.032 0 0 1 18 14.158V11a6.002 6.002 0 0 0-4-5.659V5a2 2 0 1 0-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9'],
                ];
            @endphp

            @foreach ($nav as [$href, $pattern, $label, $icon])
                <a href="{{ $href }}" class="rk-nav-item {{ request()->routeIs($pattern) ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="rk-nav-icon"><path d="{{ $icon }}"/></svg>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>

        <div class="rk-sidebar-footer">
            <div class="rk-sidebar-user">
                <div class="rk-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div>
                    <div class="rk-user-name">{{ auth()->user()->name }}</div>
                    <div class="rk-user-role">CDRRMO Personnel</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="rk-logout-form">
                @csrf
                <button type="submit" class="rk-btn-text rk-btn-signout">Sign out</button>
            </form>
        </div>
    </aside>

    <main class="rk-main">
        @if (session('status'))
            <div class="rk-alert rk-alert-success">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rk-alert rk-alert-error">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $slot }}
    </main>
</div>

@livewireScripts
<script>
document.getElementById('rk-menu-toggle')?.addEventListener('click', function() {
    document.getElementById('rk-sidebar')?.classList.toggle('rk-sidebar-open');
});
document.addEventListener('click', function(e) {
    var sidebar = document.getElementById('rk-sidebar');
    var toggle = document.getElementById('rk-menu-toggle');
    if (sidebar && toggle && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
        sidebar.classList.remove('rk-sidebar-open');
    }
});
</script>
@stack('scripts')
</body>
</html>
