@extends('layouts.guest')
@section('title', 'Login')

@section('content')
    <h2 data-testid="login-heading">Welcome back</h2>
    <p class="sub">Log in to QA Nexus net banking</p>

    @if (session('status'))
        <div class="alert alert-success" data-testid="login-status">{{ session('status') }}</div>
    @endif
    @if (request()->boolean('expired') && ! $errors->any() && ! session('status'))
        <div class="alert alert-error" data-testid="login-session-expired" role="alert">Your session has ended. Please log in again.</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-error" data-testid="login-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="/login" data-testid="login-form" novalidate>
        @csrf
        <div class="form-group">
            <label for="email">Email / User ID</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username"
                   placeholder="you@example.com" data-testid="login-email" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <div class="input-icon">
                <input type="password" id="password" name="password" autocomplete="current-password"
                       placeholder="Enter your password" data-testid="login-password" required>
                <button type="button" data-toggle-password="#password" aria-label="Show password" data-testid="login-password-toggle">
                    <svg class="ic"><use href="#i-eye"/></svg>
                </button>
            </div>
        </div>
        <div class="auth-row">
            <label class="checkbox">
                <input type="checkbox" name="remember" value="1" data-testid="login-remember"> Keep me signed in
            </label>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" data-testid="login-submit">
            <svg class="ic"><use href="#i-lock"/></svg> Secure login
        </button>
    </form>

    <p class="muted center" style="margin-top:20px">New to QA Nexus? <a href="/register" data-testid="register-link"><strong>Open an account</strong></a></p>

    <div class="demo-box" data-testid="demo-credentials">
        <strong>Practice environment.</strong> Seeded users such as <code>john@qanexus.test</code> share the password <code>Password@123</code> — see the project README for all roles.
        <br><a href="/docs" data-testid="docs-link">Test cases &amp; automation docs →</a>
    </div>
@endsection
