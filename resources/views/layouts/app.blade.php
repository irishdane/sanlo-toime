<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Scholar DTR')</title>
    <meta name="theme-color" content="#121417">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous">
    <link href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" rel="stylesheet">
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
                    @if ($authUser->isCoordinator())
                        <p class="mb-2"><i class="bi bi-dot text-warning"></i>Confirm new scholars in any section.</p>
                        <p class="mb-2"><i class="bi bi-dot text-warning"></i>Click a name to see their DTR.</p>
                        <p class="mb-0"><i class="bi bi-dot text-warning"></i>Use Manage to edit, archive or delete an account.</p>
                    @elseif ($isStaff)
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
