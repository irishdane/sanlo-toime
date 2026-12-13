@extends('layouts.app')
@section('title', 'Create account · Scholar DTR')
@include('partials.auth-style')

@section('content')
<div class="row g-0 min-vh-100">
    @include('partials.auth-side')

    <div class="col-lg-6 col-xl-7 d-flex align-items-center justify-content-center p-4 p-sm-5">
        <div class="auth-form">
            <div class="d-flex d-lg-none align-items-center gap-2 mb-4">
                <span class="brand-mark"><i class="bi bi-clock-history"></i></span>
                <span class="brand-name">Scholar <span style="color:var(--ust-gold-dark)">DTR</span></span>
            </div>

            <h1 class="h3 mb-1">Create your account</h1>
            <p class="text-muted mb-4">It takes a minute. You'll set your duty schedule next.</p>

            @include('partials.flash')

            <form method="POST" action="{{ route('register') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="name">Full name</label>
                    <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" placeholder="Juan Dela Cruz" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="student_no">Student / scholar no. <span class="text-muted fw-normal">(optional)</span></label>
                    <input class="form-control" id="student_no" name="student_no" value="{{ old('student_no') }}" placeholder="2026-00001">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="section_id">Library section</label>
                    <select class="form-select @error('section_id') is-invalid @enderror" id="section_id" name="section_id" required>
                        <option value="" disabled @selected(! old('section_id'))>Where do you render duty?</option>
                        @foreach ($sections as $sec)
                            <option value="{{ $sec->id }}" @selected(old('section_id') == $sec->id)>{{ $sec->name }}</option>
                        @endforeach
                    </select>
                    @error('section_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Your Head Librarian will confirm you before they can see your DTR.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email address</label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="you@ust.edu.ph" required>
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required minlength="8">
                            <button class="btn btn-white border toggle-pw" type="button" data-target="password" aria-label="Show password"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="password_confirmation">Confirm password</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required>
                    </div>
                    <div class="col-12 form-text mt-1">At least 8 characters, with both letters and numbers.</div>
                </div>
                <button class="btn btn-ust btn-lg w-100">Create account</button>
            </form>

            <hr class="my-4">
            <p class="text-center text-muted mb-0">Already have an account? <a href="{{ route('login') }}" class="fw-semibold">Sign in</a></p>
        </div>
    </div>
</div>
@endsection

@include('partials.password-toggle')
