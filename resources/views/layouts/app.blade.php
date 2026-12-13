<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Scholar DTR')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous">
    <style>
        /* ============ Theme: charcoal + UST gold ============ */
        :root {
            --ust-gold: #FDB813;
            --ust-gold-dark: #E3A300;
            --ust-gold-soft: #FFF6DA;
            --ink: #121417;          /* top bar */
            --side: #2B2F36;         /* sidebar */
            --side-2: #353A42;
            --panel: #1E2126;        /* welcome strip */
            --page: #F3F4F6;
            --line: #E5E7EB;
            --bs-body-font-family: 'Poppins', system-ui, sans-serif;
            --bs-body-bg: var(--page);
            --bs-body-color: #1F2328;
            --bs-body-font-size: .925rem;
            --bs-link-color-rgb: 158, 108, 0;
            --bs-link-hover-color-rgb: 110, 76, 0;
            --bs-border-color: var(--line);
            --bs-border-radius: .5rem;
            --bs-border-radius-lg: .75rem;
            --topbar-h: 64px;
            --sidebar-w: 260px;
        }
        h1, h2, h3, .h1, .h2, .h3, .h4, .fw-800 { font-weight: 700; letter-spacing: -.01em; }
        .h5, .h6 { font-weight: 600; }
        .text-ust { color: #B07F00 !important; }
        .bg-ust { background-color: var(--ust-gold) !important; }
        .bg-ust-soft { background-color: var(--ust-gold-soft) !important; }
        thead th { white-space: nowrap; }

        /* Buttons */
        .btn { font-weight: 500; }
        .btn-ust {
            --bs-btn-color: #111; --bs-btn-bg: var(--ust-gold); --bs-btn-border-color: var(--ust-gold);
            --bs-btn-hover-color: #000; --bs-btn-hover-bg: var(--ust-gold-dark); --bs-btn-hover-border-color: var(--ust-gold-dark);
            --bs-btn-active-color: #000; --bs-btn-active-bg: #CF9500; --bs-btn-active-border-color: #CF9500;
            --bs-btn-disabled-bg: var(--ust-gold); --bs-btn-disabled-border-color: var(--ust-gold);
            --bs-btn-focus-shadow-rgb: 253, 184, 19; font-weight: 600;
        }
        .btn-outline-ust {
            --bs-btn-color: #8A6100; --bs-btn-border-color: var(--ust-gold);
            --bs-btn-hover-color: #111; --bs-btn-hover-bg: var(--ust-gold); --bs-btn-hover-border-color: var(--ust-gold);
            --bs-btn-active-color: #111; --bs-btn-active-bg: var(--ust-gold-dark); --bs-btn-active-border-color: var(--ust-gold-dark);
            --bs-btn-focus-shadow-rgb: 253, 184, 19;
        }
        .btn-white { --bs-btn-bg: #fff; --bs-btn-border-color: var(--line); --bs-btn-hover-bg: #F9FAFB; --bs-btn-hover-border-color: #D1D5DB; }

        /* Forms */
        .form-control, .form-select { background-color: #fff; }
        .form-control:focus, .form-select:focus, .form-check-input:focus {
            border-color: var(--ust-gold); box-shadow: 0 0 0 .2rem rgba(253, 184, 19, .28);
        }
        .form-check-input:checked { background-color: var(--ust-gold-dark); border-color: var(--ust-gold-dark); }
        .form-label { font-weight: 500; }

        /* ============ App shell ============ */
        .topbar { height: var(--topbar-h); background: var(--ink); border-bottom: 3px solid var(--ust-gold); z-index: 1040; }
        .brand { color: #fff; text-decoration: none; line-height: 1.05; }
        .brand:hover { color: #fff; }
        .brand-mark { width: 38px; height: 38px; border-radius: 10px; background: var(--ust-gold); color: #111;
                      display: inline-flex; align-items: center; justify-content: center; font-size: 1.2rem; }
        .brand-caption { font-size: .62rem; letter-spacing: .12em; text-transform: uppercase; color: #9CA3AF; }
        .brand-name { font-size: 1.2rem; font-weight: 700; }
        .brand-name span { color: var(--ust-gold); }
        .topbar .icon-btn { color: #E5E7EB; border: 1px solid #3A3F47; width: 40px; height: 40px; display: inline-flex;
                            align-items: center; justify-content: center; border-radius: 8px; background: transparent; }
        .topbar .icon-btn:hover { background: #22262C; color: #fff; }
        .avatar { width: 36px; height: 36px; border-radius: 50%; background: var(--ust-gold); color: #111; font-weight: 700;
                  display: inline-flex; align-items: center; justify-content: center; font-size: .95rem; }
        .user-toggle { color: #E5E7EB; text-decoration: none; }
        .user-toggle:hover { color: #fff; }

        .sidebar { --bs-offcanvas-bg: var(--side); --bs-offcanvas-width: var(--sidebar-w); color: #D1D5DB; }
        .sidebar .offcanvas-header { border-bottom: 1px solid var(--side-2); }
        .menu-label { font-size: .72rem; font-weight: 600; letter-spacing: .1em; color: #8B929C; text-transform: uppercase; padding: 0 1.25rem; margin: 1.25rem 0 .5rem; }
        .side-link { display: flex; align-items: center; gap: .85rem; padding: .7rem 1.25rem; color: #D1D5DB; text-decoration: none;
                     border-left: 3px solid transparent; font-weight: 500; }
        .side-link i { color: var(--ust-gold); font-size: 1.1rem; width: 1.2rem; text-align: center; }
        .side-link:hover { background: var(--side-2); color: #fff; }
        .side-link.active { background: rgba(253, 184, 19, .12); color: #fff; border-left-color: var(--ust-gold); }
        .side-foot { border-top: 1px solid var(--side-2); background: #252930; padding: 1rem 1.25rem; font-size: .8rem; }
        .side-foot .who { color: #fff; font-weight: 600; text-transform: uppercase; font-size: .8rem; }

        body.has-shell { padding-top: var(--topbar-h); }
        .app-main { min-height: calc(100vh - var(--topbar-h)); display: flex; flex-direction: column; }
        .app-content { flex: 1; padding: 1.5rem; }
        @media (min-width: 992px) {
            .sidebar-wrap { position: fixed; top: var(--topbar-h); bottom: 0; left: 0; width: var(--sidebar-w); background: var(--side); z-index: 1030; }
            .sidebar-wrap .offcanvas-lg { height: 100%; display: flex; flex-direction: column; }
            .sidebar-wrap .offcanvas-body { flex-grow: 1 !important; overflow-y: auto; }
            .app-main { margin-left: var(--sidebar-w); }
            .app-content { padding: 1.75rem 2rem; }
        }
        @media (max-width: 575.98px) { .app-content { padding: 1rem; } }

        /* ============ Building blocks ============ */
        .card { --bs-card-bg: #fff; border: 1px solid var(--line); box-shadow: 0 1px 2px rgba(16, 24, 40, .04); }
        .card-header { background: #fff; font-weight: 600; border-bottom-color: var(--line); }
        .card-accent { border-top: 4px solid var(--ust-gold); }
        .list-group { --bs-list-group-bg: #fff; }
        .dropdown-menu { --bs-dropdown-bg: #fff; border-color: var(--line); box-shadow: 0 10px 25px rgba(0,0,0,.08); }

        /* Section header: gold tile + title + subtitle */
        .section-head { display: flex; align-items: center; gap: 1rem; }
        .icon-tile { width: 48px; height: 48px; border-radius: 12px; background: var(--ust-gold); color: #111;
                     display: inline-flex; align-items: center; justify-content: center; font-size: 1.35rem; flex-shrink: 0; }
        .icon-tile.sm { width: 38px; height: 38px; border-radius: 10px; font-size: 1.05rem; }
        .icon-tile.dark { background: #2B2F36; color: var(--ust-gold); }
        .section-title { font-size: 1.35rem; font-weight: 700; margin: 0; }
        .section-sub { color: #6B7280; margin: 0; }

        /* Dark welcome strip */
        .welcome-strip { background: var(--panel); color: #fff; border-radius: .9rem; padding: 1.1rem 1.4rem; box-shadow: 0 6px 18px rgba(0,0,0,.12); }
        .welcome-strip .eyebrow { font-size: .7rem; font-weight: 600; letter-spacing: .1em; text-transform: uppercase; color: #D1D5DB; }
        .welcome-strip .big { font-weight: 600; font-size: 1.1rem; line-height: 1.3; }
        .welcome-strip .muted { color: #9CA3AF; font-size: .8rem; }
        .welcome-strip .gold { color: var(--ust-gold); }
        .welcome-strip .divide { border-left: 1px solid #3A3F47; }

        /* Stats */
        .stat-card { border-top: 4px solid var(--ust-gold); }
        .stat-card .stat-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; }
        .stat-card .stat-value { font-size: 1.6rem; font-weight: 700; line-height: 1.1; }
        .stat-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; color: #6B7280; font-weight: 600; }
        @media (max-width: 575.98px) {
            .stat-card .stat-icon { width: 34px; height: 34px; font-size: 1rem; }
            .stat-card .stat-value { font-size: 1.3rem; }
        }

        .step-num { width: 28px; height: 28px; border-radius: 8px; background: var(--ust-gold); color: #111;
                    font-weight: 700; display: inline-flex; align-items: center; justify-content: center; font-size: .85rem; }
        .brand-badge { width: 34px; height: 34px; border-radius: 50%; background: #2B2F36; color: var(--ust-gold);
                       display: inline-flex; align-items: center; justify-content: center; font-weight: 700; }

        /* Status colours */
        .badge { font-weight: 600; }
        .badge-regular { background: #E7F6EC; color: #1E7B45; }
        .badge-swap { background: #EFEAFB; color: #5A3FB0; }
        .badge-change_sched { background: #E3F1FA; color: #0B6A92; }
        .badge-absent { background: #FDE8EA; color: #B42335; }
        .badge-holiday { background: #EEF0F3; color: #4B5563; }
        .text-late { color: #C2410C !important; }
        .row-late { --bs-table-bg: #FFF8EB; }
        .row-absent { --bs-table-bg: #FEF2F3; }
        .needs-input { border-color: var(--ust-gold-dark) !important; background-color: var(--ust-gold-soft) !important; }

        .table > :not(caption) > * > * { vertical-align: middle; padding-top: .7rem; padding-bottom: .7rem; }
        .table thead th { font-size: .72rem; letter-spacing: .05em; color: #6B7280; font-weight: 600; background: #F9FAFB; }
        .empty-state i { font-size: 2.6rem; color: var(--ust-gold-dark); }
        .app-footer { color: #9CA3AF; font-size: .78rem; border-top: 1px solid var(--line); padding: 1rem 2rem; }

        @media print {
            .topbar, .sidebar-wrap, .app-footer, .no-print { display: none !important; }
            body.has-shell { padding-top: 0; background: #fff; }
            .app-main { margin-left: 0 !important; }
            .welcome-strip { background: #fff; color: #000; box-shadow: none; border: 1px solid #ddd; }
        }
    </style>
    @stack('head')
</head>
<body class="@auth has-shell @endauth">
@auth
    @php
        $authUser = auth()->user();
        $initial = strtoupper(mb_substr($authUser->name, 0, 1));
        $isStaff = $authUser->isStaff();
        if ($isStaff) {
            $pendingCount = $authUser->managedScholars()->whereNull('section_confirmed_at')->count();
            $menu = [['team.index', 'team.*', 'bi-people-fill', 'Scholars', $pendingCount]];
            if ($authUser->isCoordinator()) {
                $menu[] = ['heads.index', 'heads.*', 'bi-person-workspace', 'Head Librarians', 0];
            }
            $menu[] = ['profile', 'profile*', 'bi-person-badge-fill', 'Profile', 0];
        } else {
            $menu = [
                ['dashboard', 'dashboard', 'bi-grid-1x2-fill', 'DTR Summary', 0],
                ['entries.create', 'entries.*', 'bi-plus-square-fill', 'Add DTR', 0],
                ['schedule.edit', 'schedule.*', 'bi-calendar-week-fill', 'My Schedule', 0],
                ['profile', 'profile*', 'bi-person-badge-fill', 'Profile', 0],
            ];
        }
    @endphp

    {{-- Top bar --}}
    <header class="topbar fixed-top d-flex align-items-center px-3 px-lg-4 gap-3">
        <button class="icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Open menu">
            <i class="bi bi-list fs-5"></i>
        </button>
        <a href="{{ route('home') }}" class="brand d-flex align-items-center gap-2">
            <span class="brand-mark"><i class="bi bi-clock-history"></i></span>
            <span>
                <span class="brand-caption d-block">San Lorenzo Scholars</span>
                <span class="brand-name">Scholar <span>DTR</span></span>
            </span>
        </a>

        <div class="ms-auto dropdown">
            <a href="#" class="user-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="d-none d-md-block text-end lh-sm">
                    <span class="d-block small fw-semibold">{{ $authUser->name }}</span>
                    @if ($isStaff)<span class="d-block" style="font-size:.7rem;color:#9CA3AF">{{ $authUser->roleLabel() }}</span>
                    @elseif ($authUser->student_no)<span class="d-block" style="font-size:.7rem;color:#9CA3AF">{{ $authUser->student_no }}</span>@endif
                </span>
                <span class="avatar">{{ $initial }}</span>
                <i class="bi bi-caret-down-fill small"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-end mt-2">
                <li class="px-3 py-2 small text-muted d-md-none">{{ $authUser->name }}</li>
                <li><a class="dropdown-item" href="{{ route('profile') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
                @unless ($isStaff)
                    <li><a class="dropdown-item" href="{{ route('schedule.edit') }}"><i class="bi bi-calendar-week me-2"></i>My schedule</a></li>
                @endunless
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
                    </form>
                </li>
            </ul>
        </div>
    </header>

    {{-- Sidebar (fixed on large screens, slide-in menu on phones) --}}
    <div class="sidebar-wrap">
        <aside class="offcanvas-lg offcanvas-start sidebar" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
            <div class="offcanvas-header d-lg-none">
                <span id="sidebarLabel" class="brand-name text-white">Scholar <span class="text-ust" style="color:var(--ust-gold)!important">DTR</span></span>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body d-flex flex-column p-0 w-100">
                <div class="menu-label">Menu</div>
                <nav class="d-flex flex-column">
                    @foreach ($menu as [$route, $pattern, $icon, $text, $count])
                        <a href="{{ route($route) }}" class="side-link {{ request()->routeIs($pattern) ? 'active' : '' }}">
                            <i class="bi {{ $icon }}"></i> {{ $text }}
                            @if ($count)<span class="badge rounded-pill ms-auto" style="background:var(--ust-gold);color:#1F2328" title="Waiting for confirmation">{{ $count }}</span>@endif
                        </a>
                    @endforeach
                </nav>

                <div class="menu-label">Quick help</div>
                <div class="px-4 small" style="color:#9CA3AF">
                    @if ($isStaff)
                        <p class="mb-2"><i class="bi bi-dot text-warning"></i>Confirm scholars who chose your section.</p>
                        <p class="mb-2"><i class="bi bi-dot text-warning"></i>Click a name to see their DTR.</p>
                        <p class="mb-0"><i class="bi bi-dot text-warning"></i>Records are view only.</p>
                    @else
                        <p class="mb-2"><i class="bi bi-dot text-warning"></i>Set your weekly schedule first.</p>
                        <p class="mb-2"><i class="bi bi-dot text-warning"></i>Add days by typing or scanning.</p>
                        <p class="mb-0"><i class="bi bi-dot text-warning"></i>Late minutes are counted for you.</p>
                    @endif
                </div>

                <div class="side-foot mt-auto">
                    <div style="color:#9CA3AF">Logged in as:</div>
                    <div class="who text-truncate">{{ $authUser->name }}</div>
                    <div style="color:#9CA3AF">
                        {{ $authUser->roleLabel() }}@if ($authUser->isScholar() && $authUser->section) · {{ $authUser->section->name }}@endif
                    </div>
                </div>
            </div>
        </aside>
    </div>

    <div class="app-main">
        <div class="app-content">
            @include('partials.flash')
            @yield('content')
        </div>
        <footer class="app-footer d-flex flex-wrap justify-content-between gap-2 no-print">
            <span>Scholar DTR · Daily Time Record tracker for San Lorenzo scholars</span>
            <span>Times shown in Philippine Standard Time</span>
        </footer>
    </div>
@else
    <main>
        @yield('content')
    </main>
@endauth

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    @stack('scripts')
</body>
</html>
