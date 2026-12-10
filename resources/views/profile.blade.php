@extends('layouts.app')
@section('title', 'Profile · Scholar DTR')
@section('content')
<div class="max-w-md bg-white rounded-xl shadow-sm border border-slate-200 p-6">
    <h1 class="text-lg font-bold mb-1">My profile</h1>
    <p class="text-sm text-slate-500 mb-5">Your name and scholar number appear on your DTR summary.</p>
    <form method="POST" action="{{ route('profile') }}" class="space-y-4">@csrf @method('PUT')
        <label class="block text-sm">Full name
            <input name="name" value="{{ old('name', $user->name) }}" required class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
        </label>
        <label class="block text-sm">Student / scholar no.
            <input name="student_no" value="{{ old('student_no', $user->student_no) }}" class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
        </label>
        <button class="rounded-lg bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 font-semibold">Save</button>
    </form>
</div>
@endsection
