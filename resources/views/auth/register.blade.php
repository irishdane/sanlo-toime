@extends('layouts.app')
@section('title', 'Register · Scholar DTR')
@section('content')
<div class="max-w-md mx-auto mt-8 bg-white rounded-xl shadow-sm border border-slate-200 p-6">
    <h1 class="text-xl font-bold text-brand-700">Create your scholar account</h1>
    <p class="text-sm text-slate-500 mb-5">You will set your weekly duty schedule right after this.</p>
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
