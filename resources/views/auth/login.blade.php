@extends('layouts.app')
@section('title', 'Log in · Scholar DTR')
@section('main-class', 'auth-bg d-flex align-items-center py-5')
@include('partials.auth-style')

@section('content')
<div class="container">
    <div class="card auth-card mx-auto">
        <div class="card-body p-4 p-sm-5">
            <div class="text-center mb-4">
                <span class="auth-logo mb-3"><i class="bi bi-clock-history"></i></span>
                <h1 class="h3 mb-1">Welcome back, scholar!</h1>
                <p class="text-muted mb-0">Log in to check your daily time record.</p>
            </div>

            <form method="POST" action="{{ route('login') }}" novalidate>
                @csrf
                <div class="form-floating mb-3">
                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="you@ust.edu.ph" required autofocus>
                    <label for="email"><i class="bi bi-envelope me-1"></i> Email</label>
                </div>
                <div class="input-group mb-3">
                    <div class="form-floating">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                        <label for="password"><i class="bi bi-lock me-1"></i> Password</label>
                    </div>
                    <button class="btn btn-outline-secondary toggle-pw" type="button" data-target="password" aria-label="Show password"><i class="bi bi-eye"></i></button>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label" for="remember">Keep me logged in</label>
                </div>
                <button class="btn btn-ust btn-lg w-100">Log in <i class="bi bi-arrow-right ms-1"></i></button>
            </form>

            <p class="text-center mt-4 mb-0">New scholar? <a href="{{ route('register') }}" class="fw-bold">Create an account</a></p>
        </div>
    </div>
</div>
@endsection

@include('partials.password-toggle')
