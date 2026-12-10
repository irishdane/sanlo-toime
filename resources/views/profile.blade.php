@extends('layouts.app')
@section('title', 'Profile · Scholar DTR')
@section('content')
<div class="row justify-content-center">
<div class="col-lg-6">
    <div class="card">
        <div class="card-body p-4 text-center border-bottom bg-ust-soft rounded-top">
            <span class="brand-badge mb-2" style="width:72px;height:72px;font-size:2rem">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <h1 class="h4 mb-0">{{ $user->name }}</h1>
            <div class="text-muted small">{{ $user->email }}</div>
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
