@extends('layouts.app')
@section('title', 'Profile · Scholar DTR')
@section('content')
<div class="row justify-content-center">
<div class="col-lg-7">
    <x-page-header icon="bi-person-badge-fill" title="Profile"
        :subtitle="$user->isScholar() ? 'Your details as they appear on your DTR summary.' : 'Your account details.'" />

    <div class="card card-accent mb-4">
        <div class="card-body p-4 d-flex align-items-center gap-3 border-bottom">
            <span class="brand-badge flex-shrink-0" style="width:64px;height:64px;font-size:1.6rem">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <div>
                <div class="h5 mb-0">{{ $user->name }}</div>
                <div class="text-muted small">{{ $user->email }}@if($user->student_no) · {{ $user->student_no }}@endif</div>
                <div class="small mt-1">
                    <span class="badge rounded-pill bg-dark">{{ $user->roleLabel() }}</span>
                    @if ($user->isScholar() && $user->section)
                        <span class="ms-1">{{ $user->section->name }}</span>
                        @if ($user->section_confirmed_at)
                            <span class="badge rounded-pill badge-regular ms-1"><i class="bi bi-patch-check-fill"></i> Confirmed</span>
                        @else
                            <span class="badge rounded-pill bg-ust-soft text-dark ms-1"><i class="bi bi-hourglass-split"></i> Waiting for your Head Librarian</span>
                        @endif
                    @elseif ($user->isHead())
                        <span class="ms-1 text-muted">{{ $user->headSections->pluck('name')->join(', ') ?: 'No sections assigned yet' }}</span>
                    @endif
                </div>
            </div>
        </div>
        <form method="POST" action="{{ route('profile') }}" class="card-body p-4">
            @csrf @method('PUT')
            <div class="mb-3">
                <label class="form-label fw-semibold" for="name">Full name</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="form-control">
            </div>
            @if ($user->isScholar())
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="student_no">Student / scholar no.</label>
                    <input id="student_no" name="student_no" value="{{ old('student_no', $user->student_no) }}" class="form-control" placeholder="optional">
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold" for="section_id">Library section</label>
                    <select id="section_id" name="section_id" required class="form-select @error('section_id') is-invalid @enderror">
                        <option value="" disabled @selected(! old('section_id', $user->section_id))>Where do you render duty?</option>
                        @foreach ($sections as $sec)
                            <option value="{{ $sec->id }}" @selected(old('section_id', $user->section_id) == $sec->id)>{{ $sec->name }}</option>
                        @endforeach
                    </select>
                    @error('section_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Moving to another section? Change it here; the new Head Librarian will confirm you.</div>
                </div>
            @endif
            <div class="d-flex justify-content-between align-items-center">
                @if ($user->isScholar())
                    <a href="{{ route('schedule.edit') }}" class="small"><i class="bi bi-calendar-week"></i> Edit my duty schedule</a>
                @else
                    <span></span>
                @endif
                <button class="btn btn-ust px-4"><i class="bi bi-check2 me-1"></i> Save</button>
            </div>
        </form>
    </div>

    {{-- Change password --}}
    <div class="card">
        <div class="card-header py-3">
            <div class="section-head">
                <span class="icon-tile sm"><i class="bi bi-shield-lock"></i></span>
                <div>
                    <div class="fw-semibold">Change password</div>
                    <div class="small text-muted fw-normal">If someone gave you a temporary password, change it here.</div>
                </div>
            </div>
        </div>
        <form method="POST" action="{{ route('profile.password') }}" class="card-body p-4">
            @csrf @method('PUT')
            <div class="mb-3">
                <label class="form-label fw-semibold" for="current_password">Current password</label>
                <input type="password" id="current_password" name="current_password" required autocomplete="current-password"
                       class="form-control @error('current_password') is-invalid @enderror">
                @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="row g-3 mb-4">
                <div class="col-sm-6">
                    <label class="form-label fw-semibold" for="password">New password</label>
                    <input type="password" id="password" name="password" required autocomplete="new-password"
                           class="form-control @error('password') is-invalid @enderror">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-semibold" for="password_confirmation">Repeat new password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" class="form-control">
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <span class="small text-muted">At least 8 characters, with letters and numbers.</span>
                <button class="btn btn-dark px-4"><i class="bi bi-key me-1"></i> Change password</button>
            </div>
        </form>
    </div>
</div>
</div>
@endsection
