@extends('layouts.app')
@section('title', 'Profile · Scholar DTR')
@section('content')
<div class="row justify-content-center">
<div class="col-lg-7">
    <x-page-header icon="bi-person-badge-fill" title="Profile" subtitle="Your details as they appear on your DTR summary." />
    <div class="card card-accent">
        <div class="card-body p-4 d-flex align-items-center gap-3 border-bottom">
            <span class="brand-badge flex-shrink-0" style="width:64px;height:64px;font-size:1.6rem">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <div>
                <div class="h5 mb-0">{{ $user->name }}</div>
                <div class="text-muted small">{{ $user->email }}@if($user->student_no) · {{ $user->student_no }}@endif</div>
            </div>
        </div>
        <form method="POST" action="{{ route('profile') }}" class="card-body p-4">
            @csrf @method('PUT')
            <p class="text-muted small">Your name and scholar number appear on your DTR summary.</p>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="name">Full name</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="form-control">
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold" for="student_no">Student / scholar no.</label>
                <input id="student_no" name="student_no" value="{{ old('student_no', $user->student_no) }}" class="form-control" placeholder="optional">
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <a href="{{ route('schedule.edit') }}" class="small"><i class="bi bi-calendar-week"></i> Edit my duty schedule</a>
                <button class="btn btn-ust px-4"><i class="bi bi-check2 me-1"></i> Save</button>
            </div>
        </form>
    </div>
</div>
</div>
@endsection
