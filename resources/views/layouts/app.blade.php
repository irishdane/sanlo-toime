<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Scholar DTR')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous">
    <style>
        /* ---------- UST gold theme ---------- */
        :root {
            --ust-gold: #FDB813;
            --ust-gold-dark: #E3A300;
            --ust-gold-soft: #FFF4D1;
            --ust-cream: #FFFBF0;
            --ust-ink: #1E1E1E;
            --bs-body-font-family: 'Nunito', system-ui, sans-serif;
            --bs-body-bg: var(--ust-cream);
            --bs-body-color: #2b2b2b;
            --bs-link-color-rgb: 166, 116, 0;
            --bs-link-hover-color-rgb: 120, 84, 0;
            --bs-border-radius: .65rem;
            --bs-border-radius-lg: 1rem;
        }
        body { min-height: 100vh; display: flex; flex-direction: column; }
        main { flex: 1; }
        h1, h2, h3, .h1, .h2, .h3, .h4, .fw-800 { font-weight: 800; }
        .h5, .h6 { font-weight: 700; }
        thead th { white-space: nowrap; }

        .btn-ust {
            --bs-btn-color: var(--ust-ink); --bs-btn-bg: var(--ust-gold); --bs-btn-border-color: var(--ust-gold);
            --bs-btn-hover-color: #000; --bs-btn-hover-bg: var(--ust-gold-dark); --bs-btn-hover-border-color: var(--ust-gold-dark);
            --bs-btn-active-color: #000; --bs-btn-active-bg: #CF9500; --bs-btn-active-border-color: #CF9500;
            --bs-btn-disabled-bg: var(--ust-gold); --bs-btn-disabled-border-color: var(--ust-gold);
            --bs-btn-focus-shadow-rgb: 253, 184, 19; font-weight: 700;
        }
        .btn-outline-ust {
            --bs-btn-color: #8a6100; --bs-btn-border-color: var(--ust-gold);
            --bs-btn-hover-color: var(--ust-ink); --bs-btn-hover-bg: var(--ust-gold); --bs-btn-hover-border-color: var(--ust-gold);
            --bs-btn-active-color: var(--ust-ink); --bs-btn-active-bg: var(--ust-gold-dark); --bs-btn-active-border-color: var(--ust-gold-dark);
            --bs-btn-focus-shadow-rgb: 253, 184, 19; font-weight: 600;
        }
        .bg-ust { background-color: var(--ust-gold) !important; }
        .bg-ust-soft { background-color: var(--ust-gold-soft) !important; }
        .text-ust { color: #A67400 !important; }

        .form-control, .form-select { background-color: #fff; }
        .form-control:focus, .form-select:focus, .form-check-input:focus {
            border-color: var(--ust-gold); box-shadow: 0 0 0 .25rem rgba(253, 184, 19, .3);
        }
        .form-check-input:checked { background-color: var(--ust-gold-dark); border-color: var(--ust-gold-dark); }
        .progress-bar.bg-ust { color: var(--ust-ink); }

        /* Navbar */
        .navbar-ust { background: var(--ust-gold); box-shadow: 0 2px 0 rgba(0,0,0,.08); }
        .navbar-ust .navbar-brand { font-weight: 800; color: var(--ust-ink); }
        .navbar-ust .nav-link { color: rgba(0,0,0,.7); font-weight: 600; border-radius: .5rem; padding-inline: .8rem !important; }
        .navbar-ust .nav-link:hover { color: #000; background: rgba(255,255,255,.35); }
        .navbar-ust .nav-link.active { color: #000; background: #fff; }
        .brand-badge { width: 34px; height: 34px; border-radius: 50%; background: var(--ust-ink); color: var(--ust-gold);
                       display: inline-flex; align-items: center; justify-content: center; }

        /* Cards */
        .card, .list-group, .dropdown-menu { --bs-card-bg: #fff; --bs-list-group-bg: #fff; --bs-dropdown-bg: #fff; }
        .card { border: 1px solid rgba(0,0,0,.06); box-shadow: 0 1px 3px rgba(0,0,0,.04); }
        .card-header { background: #fff; font-weight: 700; }
        .stat-card .stat-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; }
        .stat-card .stat-value { font-size: 1.7rem; font-weight: 800; line-height: 1.1; }
        @media (max-width: 575.98px) {
            .stat-card .stat-icon { width: 36px; height: 36px; font-size: 1.1rem; }
            .stat-card .stat-value { font-size: 1.35rem; }
        }
        .stat-label { font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; color: #6c757d; font-weight: 700; }

        .step-num { width: 28px; height: 28px; border-radius: 50%; background: var(--ust-gold); color: var(--ust-ink);
                    font-weight: 800; display: inline-flex; align-items: center; justify-content: center; font-size: .9rem; }

        /* Status colours (regular / swap / change / absent / late) */
        .badge-regular { background: #E3F5EA; color: #157347; }
        .badge-swap { background: #EEE8FB; color: #5A3FB0; }
        .badge-change_sched { background: #E0F2FB; color: #0B6A92; }
        .badge-absent { background: #FDE5E7; color: #B02A37; }
        .text-late { color: #D9480F !important; }
        .row-late { --bs-table-bg: #FFF6E5; }
        .row-absent { --bs-table-bg: #FDF0F1; }
        .needs-input { border-color: var(--ust-gold-dark) !important; background-color: var(--ust-gold-soft) !important; }

        .table > :not(caption) > * > * { vertical-align: middle; }
        .empty-state i { font-size: 3rem; color: var(--ust-gold-dark); }
        footer { color: #8a7a55; }
        @media print { .navbar, footer, .no-print { display: none !important; } body { background: #fff; } }
    </style>
    @stack('head')
</head>
<body>
    @auth
    @php $firstName = explode(' ', trim(auth()->user()->name))[0]; @endphp
    <nav class="navbar navbar-expand-md navbar-ust sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('dashboard') }}">
                <span class="brand-badge"><i class="bi bi-clock-history"></i></span> Scholar DTR
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto gap-md-1 py-2 py-md-0">
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i class="bi bi-bar-chart-fill me-1"></i> Summary</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('entries.*') ? 'active' : '' }}" href="{{ route('entries.create') }}"><i class="bi bi-plus-circle-fill me-1"></i> Add DTR</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('schedule.*') ? 'active' : '' }}" href="{{ route('schedule.edit') }}"><i class="bi bi-calendar-week-fill me-1"></i> My schedule</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('profile') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1"></i> {{ $firstName }}
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('profile') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">@csrf
                                    <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    @endauth

    <main class="@yield('main-class', 'container py-4')">
        @if (session('status'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill"></i> <div>{{ session('status') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger shadow-sm" role="alert">
                <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Please check the following:</div>
                <ul class="mb-0 ps-4">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>

    @auth
    <footer class="text-center small py-4 no-print">
        <i class="bi bi-mortarboard-fill"></i> Made for UST San Lorenzo scholars
    </footer>
    @endauth

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    @stack('scripts')
</body>
</html>
