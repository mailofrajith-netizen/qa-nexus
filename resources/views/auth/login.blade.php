@extends('layouts.guest')
@section('title', 'Login')

@section('content')
    <h2 data-testid="login-heading">Sign in to your account</h2>

    @if (session('status'))
        <div class="alert alert-success" data-testid="login-status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-error" data-testid="login-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="/login" data-testid="login-form" novalidate>
        @csrf
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username"
                   placeholder="you@example.com" data-testid="login-email" required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password"
                   placeholder="••••••••" data-testid="login-password" required>
        </div>
        <label class="checkbox">
            <input type="checkbox" name="remember" value="1" data-testid="login-remember"> Remember me
        </label>
        <button type="submit" class="btn btn-primary btn-block" data-testid="login-submit">Login</button>
    </form>

    <p class="muted center">New customer? <a href="/register" data-testid="register-link">Open an account</a></p>
@endsection
