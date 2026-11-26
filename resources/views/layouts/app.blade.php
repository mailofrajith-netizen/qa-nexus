@php
    $user = auth()->user();
    $isCustomer = $user->isCustomer();
    $staffNav = $user->role === 'officer' ? [
        ['/dashboard', 'Dashboard', 'nav-dashboard'],
        ['/officer/kyc', 'KYC Review', 'nav-officer-kyc'],
        ['/officer/accounts', 'Accounts', 'nav-officer-accounts'],
        ['/officer/loans', 'Loans', 'nav-officer-loans'],
        ['/officer/teller', 'Teller', 'nav-officer-teller'],
        ['/profile', 'Profile', 'nav-profile'],
    ] : [
        ['/dashboard', 'Dashboard', 'nav-dashboard'],
        ['/admin/users', 'Users', 'nav-admin-users'],
        ['/officer/kyc', 'KYC Review', 'nav-officer-kyc'],
        ['/officer/accounts', 'Accounts', 'nav-officer-accounts'],
        ['/officer/loans', 'Loans', 'nav-officer-loans'],
        ['/officer/teller', 'Teller', 'nav-officer-teller'],
        ['/admin/payment-gateways', 'Payment Gateways', 'nav-admin-gateways'],
        ['/admin/test-cards', 'Test Cards', 'nav-admin-test-cards'],
        ['/admin/plans', 'Plans', 'nav-admin-plans'],
        ['/admin/payments', 'Payments', 'nav-admin-payments'],
        ['/admin/audit-logs', 'Audit Logs', 'nav-admin-audit'],
        ['/profile', 'Profile', 'nav-profile'],
    ];
    $customerNav = [
        ['/dashboard', 'Home', 'nav-dashboard', 'home'],
        ['/accounts', 'Accounts', 'nav-accounts', 'card'],
        ['/transfer', 'Transfer', 'nav-transfer', 'send'],
        ['/beneficiaries', 'Payees', 'nav-beneficiaries', 'users'],
        ['/loans', 'Loans', 'nav-loans', 'briefcase'],
        ['/plans', 'Premium', 'nav-plans', 'award'],
    ];
    $isActive = fn (string $href) => request()->is(ltrim($href, '/')) || request()->is(ltrim($href, '/').'/*')
        || ($href === '/plans' && request()->is('checkout/*'));
    $isPremium = $isCustomer && $user->activeSubscription() !== null;
    $initials = collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->join('');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · QA Nexus</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ config('app.asset_version') }}">
    <link rel="stylesheet" href="{{ asset('css/customer.css') }}?v={{ config('app.asset_version') }}">
</head>
<body data-role="{{ $user->role }}" class="{{ $isCustomer ? 'customer' : 'staff' }}">
@include('partials.icons')

@if ($isCustomer)
    {{-- ================= Customer net-banking shell ================= --}}
    <header class="c-header" data-testid="customer-header">
        <div class="c-header-inner">
            @include('partials.logo', ['href' => '/dashboard', 'size' => 38])

            <nav class="c-nav" data-testid="sidebar">
                @foreach ($customerNav as [$href, $label, $testid, $icon])
                    <a href="{{ $href }}" data-testid="{{ $testid }}" class="c-nav-link {{ $isActive($href) ? 'active' : '' }}">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="c-user">
                @if ($isPremium)
                    <span class="badge badge-premium" data-testid="header-premium-badge">★<span class="header-premium-badge-text"> Premium</span></span>
                @endif
                <button type="button" class="c-user-toggle" id="profile-toggle" data-testid="profile-menu-toggle" aria-haspopup="true" aria-expanded="false">
                    <span class="avatar" data-testid="user-avatar">{{ $initials }}</span>
                    <span class="c-user-name" data-testid="user-name">{{ $user->name }}</span>
                    <svg class="ic ic-sm"><use href="#i-chevron-down"/></svg>
                </button>
                <div class="c-menu hidden" id="profile-menu" data-testid="profile-menu" role="menu">
                    <div class="c-menu-head">
                        <span class="avatar avatar-lg">{{ $initials }}</span>
                        <div>
                            <strong>{{ $user->name }}</strong>
                            <div class="muted small">{{ $user->email }}</div>
                            <span class="badge badge-role" data-testid="user-role">{{ ucfirst($user->role) }}</span>
                        </div>
                    </div>
                    <a href="/profile" class="c-menu-item" data-testid="nav-profile"><svg class="ic"><use href="#i-user"/></svg> My profile</a>
                    <a href="/kyc" class="c-menu-item" data-testid="nav-kyc"><svg class="ic"><use href="#i-shield"/></svg> KYC verification</a>
                    <a href="/plans" class="c-menu-item" data-testid="nav-menu-plans"><svg class="ic"><use href="#i-award"/></svg> Premium &amp; payments</a>
                    <form method="POST" action="/logout">
                        @csrf
                        <button type="submit" class="c-menu-item danger" data-testid="logout-button"><svg class="ic"><use href="#i-logout"/></svg> Logout</button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <section class="c-hero">
        <div class="c-hero-inner">
            <h1 class="page-title" data-testid="page-title">
                @hasSection('hero-title')
                    @yield('hero-title')
                @else
                    @yield('title')
                @endif
            </h1>
            @hasSection('subtitle')
                <p class="c-hero-sub" data-testid="page-subtitle">@yield('subtitle')</p>
            @endif
        </div>
    </section>

    <main class="c-content">
        @yield('content')
    </main>

    <footer class="c-footer" data-testid="customer-footer">
        <div><svg class="ic ic-sm"><use href="#i-lock"/></svg> Secure session · QA Nexus Bank will never ask for your password, OTP or CVV.</div>
        <div class="muted">© {{ date('Y') }} QA Nexus Bank — a practice application for test automation. Not a real bank.</div>
    </footer>

    <nav class="c-tabbar" data-testid="mobile-tabbar">
        @foreach (array_slice($customerNav, 0, 5) as [$href, $label, $testid, $icon])
            <a href="{{ $href }}" class="{{ $isActive($href) ? 'active' : '' }}" data-testid="m{{ $testid }}">
                <svg class="ic"><use href="#i-{{ $icon }}"/></svg><span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>
@else
    {{-- ================= Staff back-office shell ================= --}}
    <div class="shell">
        <aside class="sidebar" data-testid="sidebar">
            <div class="brand">
                @include('partials.logo', ['href' => '/dashboard', 'size' => 34, 'tagline' => false, 'light' => true])
                <small class="brand-sub">Back Office</small>
            </div>
            <nav>
                @foreach ($staffNav as [$href, $label, $testid])
                    <a href="{{ $href }}" data-testid="{{ $testid }}" class="nav-link {{ $isActive($href) ? 'active' : '' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </aside>

        <div class="main">
            <header class="topbar">
                <h1 class="page-title" data-testid="page-title">@yield('title')</h1>
                <div class="user-menu">
                    <div class="user-info">
                        <span class="user-name" data-testid="user-name">{{ $user->name }}</span>
                        <span class="badge badge-role" data-testid="user-role">{{ ucfirst($user->role) }}</span>
                    </div>
                    <form method="POST" action="/logout">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-sm" data-testid="logout-button">Logout</button>
                    </form>
                </div>
            </header>
            <main class="content">
                @yield('content')
            </main>
        </div>
    </div>
@endif

<div id="toast-container" class="toast-container" data-testid="toast-container" aria-live="polite"></div>

<div id="modal" class="modal hidden" data-testid="modal" role="dialog" aria-modal="true">
    <div class="modal-card">
        <h3 id="modal-title" data-testid="modal-title"></h3>
        <p id="modal-message" data-testid="modal-message"></p>
        <div id="modal-input-wrap" class="form-group hidden">
            <label for="modal-input" id="modal-input-label">Remarks</label>
            <textarea id="modal-input" rows="3" data-testid="modal-input"></textarea>
            <div class="field-error" id="modal-input-error" data-testid="modal-input-error"></div>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" id="modal-cancel" data-testid="modal-cancel">Cancel</button>
            <button type="button" class="btn btn-primary" id="modal-confirm" data-testid="modal-confirm">Confirm</button>
        </div>
    </div>
</div>

<script>
    window.QN = { user: @json($user->toPublicArray() + ['is_premium' => $isPremium]) };
</script>
<script src="{{ asset('js/app.js') }}?v={{ config('app.asset_version') }}"></script>
@stack('scripts')
</body>
</html>
