@extends('layouts.app')
@section('title', 'Register · Scholar DTR')
@section('main-class', 'auth-bg d-flex align-items-center py-5')
@include('partials.auth-style')

@section('content')
<div class="container">
    <div class="card auth-card mx-auto">
        <div class="card-body p-4 p-sm-5">
            <div class="text-center mb-4">
                <span class="auth-logo mb-3"><i class="bi bi-mortarboard-fill"></i></span>
                <h1 class="h3 mb-1">Create your account</h1>
                <p class="text-muted mb-0">Takes a minute. You'll set your duty schedule next.</p>
            </div>

            <form method="POST" action="{{ route('register') }}">
                @csrf
                <div class="form-floating mb-3">
                    <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" placeholder="Juan Dela Cruz" required autofocus>
                    <label for="name"><i class="bi bi-person me-1"></i> Full name</label>
                </div>
                <div class="form-floating mb-3">
                    <input class="form-control" id="student_no" name="student_no" value="{{ old('student_no') }}" placeholder="2026-00001">
                    <label for="student_no"><i class="bi bi-person-vcard me-1"></i> Student / scholar no. (optional)</label>
                </div>
                <div class="form-floating mb-3">
                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="you@ust.edu.ph" required>
                    <label for="email"><i class="bi bi-envelope me-1"></i> Email</label>
                </div>
                <div class="input-group mb-1">
                    <div class="form-floating">
                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="Password" required minlength="8">
                        <label for="password"><i class="bi bi-lock me-1"></i> Password</label>
                    </div>
                    <button class="btn btn-outline-secondary toggle-pw" type="button" data-target="password" aria-label="Show password"><i class="bi bi-eye"></i></button>
                </div>
                <div class="form-text mb-3">At least 8 characters, with both letters and numbers.</div>
                <div class="form-floating mb-4">
                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Confirm password" required>
                    <label for="password_confirmation"><i class="bi bi-lock-fill me-1"></i> Confirm password</label>
                </div>
                <button class="btn btn-ust btn-lg w-100">Create account <i class="bi bi-arrow-right ms-1"></i></button>
            </form>

            <p class="text-center mt-4 mb-0">Already have an account? <a href="{{ route('login') }}" class="fw-bold">Log in</a></p>
        </div>
    </div>
</div>
@endsection

@include('partials.password-toggle')
