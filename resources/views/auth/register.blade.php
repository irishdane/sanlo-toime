@extends('layouts.app')
@section('title', 'Register · Scholar DTR')
@section('content')
<div class="max-w-md mx-auto mt-8 bg-white rounded-xl shadow-sm border border-slate-200 p-6">
    <h1 class="text-xl font-bold text-brand-700">Create your scholar account</h1>
    <p class="text-sm text-slate-500 mb-5">Your regular schedule is used to compute late and undertime minutes.</p>
    <form method="POST" action="{{ route('register') }}" class="space-y-4">@csrf
        <label class="block text-sm">Full name
            <input name="name" value="{{ old('name') }}" required class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
        </label>
        <label class="block text-sm">Student / scholar no. <span class="text-slate-400">(optional)</span>
            <input name="student_no" value="{{ old('student_no') }}" class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
        </label>
        <label class="block text-sm">Email
            <input type="email" name="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
        </label>
        <div class="grid grid-cols-2 gap-3">
            <label class="block text-sm">Regular time in
                <input type="time" name="sched_in" value="{{ old('sched_in', '08:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
            </label>
            <label class="block text-sm">Regular time out
                <input type="time" name="sched_out" value="{{ old('sched_out', '17:00') }}" required class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
            </label>
        </div>
        <label class="block text-sm">Password
            <input type="password" name="password" required class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
        </label>
        <label class="block text-sm">Confirm password
            <input type="password" name="password_confirmation" required class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
        </label>
        <button class="w-full rounded-lg bg-brand-600 hover:bg-brand-700 text-white py-2 font-semibold">Register</button>
    </form>
    <p class="text-sm text-center mt-4">Already registered? <a href="{{ route('login') }}" class="text-brand-600 font-semibold">Log in</a></p>
</div>
@endsection
