<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · QA Nexus Bank</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ config('app.asset_version') }}">
    <link rel="stylesheet" href="{{ asset('css/customer.css') }}?v={{ config('app.asset_version') }}">
</head>
<body class="guest">
@include('partials.icons')
<div class="auth-split">
    <aside class="auth-visual" data-testid="auth-visual">
        <a href="/login" class="c-brand" data-testid="brand-logo">
            <span class="brand-mark">QN</span>
            <span class="c-brand-text">QA Nexus<small>Bank</small></span>
        </a>

        <div>
            <h1>Banking that keeps up with you.</h1>
            <p class="lead">Accounts, instant transfers, loans and premium benefits — all in one secure place.</p>
            <ul class="auth-features">
                <li><span class="qa-icon"><svg class="ic"><use href="#i-send"/></svg></span> Instant transfers to your payees</li>
                <li><span class="qa-icon"><svg class="ic"><use href="#i-percent"/></svg></span> Loans from 8.25% p.a. with instant EMI quotes</li>
                <li><span class="qa-icon"><svg class="ic"><use href="#i-award"/></svg></span> Premium plans with higher limits &amp; statements</li>
                <li><span class="qa-icon"><svg class="ic"><use href="#i-shield"/></svg></span> KYC-verified, audited, secure</li>
            </ul>
        </div>

        <div class="auth-mock" aria-hidden="true">
            <div class="acc-card">
                <div class="acc-top"><span class="acc-type">Savings</span><span class="acc-chip"></span></div>
                <div class="acc-no">XXXX XXXX 0001</div>
                <div class="acc-foot"><span>QA NEXUS BANK</span><span>VALID 12/30</span></div>
            </div>
        </div>

        <div class="auth-note"><svg class="ic ic-sm"><use href="#i-lock"/></svg> We will never ask for your password, OTP or CVV over phone or email.</div>
    </aside>

    <main class="auth-panel">
        <div class="auth-card">
            @yield('content')
        </div>
    </main>
</div>

<script>
// Show / hide password toggles: <button data-toggle-password="#input-id">
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-toggle-password]');
    if (!btn) return;
    const input = document.querySelector(btn.dataset.togglePassword);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    btn.querySelector('use').setAttribute('href', show ? '#i-eye-off' : '#i-eye');
});
</script>
@stack('scripts')
</body>
</html>
