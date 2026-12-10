<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Scholar DTR')</title>
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { brand: { 50:'#eef6ff',100:'#d9eaff',500:'#2f6fed',600:'#1f58d0',700:'#1a47a6' } } } } };
    </script>
    @stack('head')
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
    @auth
    <nav class="bg-white border-b border-slate-200">
        <div class="max-w-6xl mx-auto px-4 h-14 flex items-center justify-between gap-4">
            <a href="{{ route('dashboard') }}" class="font-bold text-brand-700 text-lg">Scholar DTR</a>
            <div class="flex items-center gap-1 sm:gap-3 text-sm">
                <a href="{{ route('dashboard') }}" class="px-2 py-1 rounded hover:bg-slate-100 {{ request()->routeIs('dashboard') ? 'text-brand-600 font-semibold' : '' }}">Summary</a>
                <a href="{{ route('entries.create') }}" class="px-2 py-1 rounded hover:bg-slate-100 {{ request()->routeIs('entries.create') ? 'text-brand-600 font-semibold' : '' }}">Add DTR</a>
                <a href="{{ route('schedule.edit') }}" class="px-2 py-1 rounded hover:bg-slate-100 {{ request()->routeIs('schedule.*') ? 'text-brand-600 font-semibold' : '' }}">My schedule</a>
                <a href="{{ route('profile') }}" class="px-2 py-1 rounded hover:bg-slate-100 {{ request()->routeIs('profile') ? 'text-brand-600 font-semibold' : '' }}">Profile</a>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="px-2 py-1 rounded text-slate-500 hover:bg-slate-100">Log out</button>
                </form>
            </div>
        </div>
    </nav>
    @endauth

    <main class="max-w-6xl mx-auto px-4 py-6">
        @if (session('status'))
            <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
                <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
