@extends('layouts.app')
@section('title', 'My schedule · Scholar DTR')
@section('content')
<div class="max-w-md bg-white rounded-xl shadow-sm border border-slate-200 p-6">
    <h1 class="text-lg font-bold mb-1">My regular schedule</h1>
    <p class="text-sm text-slate-500 mb-5">New DTR rows start with this schedule. Swapped or changed days can use their own times.</p>
    <form method="POST" action="{{ route('profile') }}" class="space-y-4">@csrf @method('PUT')
        <label class="block text-sm">Full name
            <input name="name" value="{{ old('name', $user->name) }}" required class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
        </label>
        <label class="block text-sm">Student / scholar no.
            <input name="student_no" value="{{ old('student_no', $user->student_no) }}" class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
        </label>
        <div class="grid grid-cols-2 gap-3">
            <label class="block text-sm">Time in
                <input type="time" name="sched_in" value="{{ old('sched_in', $user->sched_in) }}" required class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
            </label>
            <label class="block text-sm">Time out
                <input type="time" name="sched_out" value="{{ old('sched_out', $user->sched_out) }}" required class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
            </label>
        </div>
        <button class="rounded-lg bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 font-semibold">Save</button>
    </form>
</div>
@endsection
