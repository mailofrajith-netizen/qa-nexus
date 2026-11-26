@extends('layouts.guest')
@section('title', 'Register')

@section('content')
    <h2 data-testid="register-heading">Open your account</h2>
    <p class="sub">It takes less than 2 minutes. Complete KYC after signing up to start banking.</p>

    <form method="POST" action="/register" data-testid="register-form" novalidate>
        @csrf
        @foreach ([
            ['name', 'Full name (as per ID)', 'text', 'name', 'John Doe'],
            ['email', 'Email', 'email', 'email', 'you@example.com'],
            ['phone', 'Mobile number', 'tel', 'tel', '10-digit mobile number'],
        ] as [$field, $label, $type, $ac, $ph])
            <div class="form-group">
                <label for="{{ $field }}">{{ $label }}</label>
                <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" autocomplete="{{ $ac }}" placeholder="{{ $ph }}"
                       value="{{ old($field) }}" class="{{ $errors->has($field) ? 'invalid' : '' }}" data-testid="register-{{ $field }}">
                @error($field)
                    <div class="field-error" data-testid="register-{{ $field }}-error">{{ $message }}</div>
                @enderror
            </div>
        @endforeach

        <div class="form-group">
            <label for="password">Create password</label>
            <div class="input-icon">
                <input type="password" id="password" name="password" autocomplete="new-password"
                       class="{{ $errors->has('password') ? 'invalid' : '' }}" data-testid="register-password">
                <button type="button" data-toggle-password="#password" aria-label="Show password" data-testid="register-password-toggle">
                    <svg class="ic"><use href="#i-eye"/></svg>
                </button>
            </div>
            <div class="pw-meter" data-testid="password-strength-meter"><i id="pw-bar"></i></div>
            <div class="pw-label" id="pw-label" data-testid="password-strength-label">Use 8+ characters with upper &amp; lower case, a number and a symbol.</div>
            @error('password')
                <div class="field-error" data-testid="register-password-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="password_confirmation">Confirm password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                   class="{{ $errors->has('password_confirmation') ? 'invalid' : '' }}" data-testid="register-password-confirmation">
            @error('password_confirmation')
                <div class="field-error" data-testid="register-password-confirmation-error">{{ $message }}</div>
            @enderror
        </div>

        <label class="checkbox">
            <input type="checkbox" name="terms" value="1" data-testid="register-terms" {{ old('terms') ? 'checked' : '' }}>
            I agree to the Terms &amp; Conditions and Privacy Policy
        </label>
        @error('terms')
            <div class="field-error" data-testid="register-terms-error">{{ $message }}</div>
        @enderror

        <button type="submit" class="btn btn-primary btn-block btn-lg" data-testid="register-submit" style="margin-top:8px">Create account</button>
    </form>

    <p class="muted center" style="margin-top:20px">Already have an account? <a href="/login" data-testid="login-link"><strong>Log in</strong></a></p>
@endsection

@push('scripts')
<script>
// Client-side password strength meter (server still enforces the rules).
document.getElementById('password').addEventListener('input', (e) => {
    const v = e.target.value;
    const score = [/.{8,}/, /[a-z]/, /[A-Z]/, /\d/, /[^A-Za-z0-9]/].filter((r) => r.test(v)).length;
    const levels = [
        ['', '#e7ebf3', 'Use 8+ characters with upper & lower case, a number and a symbol.'],
        ['Very weak', '#e03131', 'very-weak'], ['Weak', '#f76707', 'weak'], ['Fair', '#f59f00', 'fair'],
        ['Good', '#37b24d', 'good'], ['Strong', '#0ca678', 'strong'],
    ];
    const [label, color] = levels[v ? score : 0];
    const bar = document.getElementById('pw-bar');
    bar.style.width = (v ? score * 20 : 0) + '%';
    bar.style.background = color;
    const lab = document.getElementById('pw-label');
    lab.textContent = v ? `Password strength: ${label}` : levels[0][2];
    lab.dataset.strength = v ? levels[score][2] : '';
});
</script>
@endpush
