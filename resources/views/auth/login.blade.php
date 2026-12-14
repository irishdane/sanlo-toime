@extends('layouts.app')
@section('title', 'Log in · Scholar DTR')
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

            <h1 class="h3 mb-1">Sign in</h1>
            <p class="text-muted mb-4">Welcome back! Sign in to view your DTR or your scholars' records.</p>

            @include('partials.flash')

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="email">Email address</label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="you@ust.edu.ph" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
                        <button class="btn btn-white border toggle-pw" type="button" data-target="password" aria-label="Show password"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label" for="remember">Keep me signed in</label>
                </div>
                <button class="btn btn-ust btn-lg w-100">Sign in</button>
            </form>

            <hr class="my-4">
            <p class="text-center text-muted mb-0">New scholar? <a href="{{ route('register') }}" class="fw-semibold">Create an account</a></p>
        </div>
    </div>
</div>
@endsection

@include('partials.password-toggle')
