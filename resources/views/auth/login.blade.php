@extends('layouts.app')
@section('title', 'Log in · Scholar DTR')
@section('content')
<div class="max-w-sm mx-auto mt-12 bg-white rounded-xl shadow-sm border border-slate-200 p-6">
    <h1 class="text-xl font-bold text-brand-700">Scholar DTR</h1>
    <p class="text-sm text-slate-500 mb-5">Log in to track your daily time record.</p>
    <form method="POST" action="{{ route('login') }}" class="space-y-4">@csrf
        <label class="block text-sm">Email
            <input type="email" name="email" value="{{ old('email') }}" required autofocus class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
        </label>
        <label class="block text-sm">Password
            <input type="password" name="password" required class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
        </label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember"> Remember me</label>
        <button class="w-full rounded-lg bg-brand-600 hover:bg-brand-700 text-white py-2 font-semibold">Log in</button>
    </form>
    <p class="text-sm text-center mt-4">No account yet? <a href="{{ route('register') }}" class="text-brand-600 font-semibold">Register</a></p>
</div>
@endsection
