@extends('layouts.guest')
@section('title', 'Register')

@section('content')
    <h2 data-testid="register-heading">Create your customer profile</h2>

    <form method="POST" action="/register" data-testid="register-form" novalidate>
        @csrf
        @foreach ([
            ['name', 'Full name', 'text', 'name'],
            ['email', 'Email', 'email', 'email'],
            ['phone', 'Mobile number', 'tel', 'tel'],
            ['password', 'Password', 'password', 'new-password'],
            ['password_confirmation', 'Confirm password', 'password', 'new-password'],
        ] as [$field, $label, $type, $ac])
            <div class="form-group">
                <label for="{{ $field }}">{{ $label }}</label>
                <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" autocomplete="{{ $ac }}"
                       value="{{ str_starts_with($field, 'password') ? '' : old($field) }}"
                       class="{{ $errors->has($field) ? 'invalid' : '' }}" data-testid="register-{{ str_replace('_', '-', $field) }}">
                @error($field)
                    <div class="field-error" data-testid="register-{{ str_replace('_', '-', $field) }}-error">{{ $message }}</div>
                @enderror
            </div>
        @endforeach
        <p class="hint">Password: min 8 characters with upper &amp; lower case, a number and a symbol.</p>

        <label class="checkbox">
            <input type="checkbox" name="terms" value="1" data-testid="register-terms" {{ old('terms') ? 'checked' : '' }}>
            I accept the terms and conditions
        </label>
        @error('terms')
            <div class="field-error" data-testid="register-terms-error">{{ $message }}</div>
        @enderror

        <button type="submit" class="btn btn-primary btn-block" data-testid="register-submit">Register</button>
    </form>

    <p class="muted center">Already registered? <a href="/login" data-testid="login-link">Sign in</a></p>
@endsection
