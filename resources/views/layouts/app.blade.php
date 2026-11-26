@php
    $user = auth()->user();
    $nav = match ($user->role) {
        'customer' => [
            ['/dashboard', 'Dashboard', 'nav-dashboard'],
            ['/kyc', 'KYC', 'nav-kyc'],
            ['/accounts', 'Accounts', 'nav-accounts'],
            ['/beneficiaries', 'Beneficiaries', 'nav-beneficiaries'],
            ['/transfer', 'Fund Transfer', 'nav-transfer'],
            ['/loans', 'Loans', 'nav-loans'],
            ['/plans', 'Premium Plans', 'nav-plans'],
            ['/profile', 'Profile', 'nav-profile'],
        ],
        'officer' => [
            ['/dashboard', 'Dashboard', 'nav-dashboard'],
            ['/officer/kyc', 'KYC Review', 'nav-officer-kyc'],
            ['/officer/accounts', 'Accounts', 'nav-officer-accounts'],
            ['/officer/loans', 'Loans', 'nav-officer-loans'],
            ['/officer/teller', 'Teller', 'nav-officer-teller'],
            ['/profile', 'Profile', 'nav-profile'],
        ],
        default => [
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
        ],
    };
    $isPremium = $user->isCustomer() && $user->activeSubscription() !== null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · QA Nexus Bank</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ config('app.asset_version') }}">
</head>
<body data-role="{{ $user->role }}">
<div class="shell">
    <aside class="sidebar" data-testid="sidebar">
        <a href="/dashboard" class="brand" data-testid="brand-logo">
            <span class="brand-mark">QN</span><span>QA Nexus <small>Bank</small></span>
        </a>
        <nav>
            @foreach ($nav as [$href, $label, $testid])
                <a href="{{ $href }}" data-testid="{{ $testid }}"
                   class="nav-link {{ request()->is(ltrim($href, '/')) || request()->is(ltrim($href, '/').'/*') ? 'active' : '' }}">{{ $label }}</a>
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
                    @if ($isPremium)
                        <span class="badge badge-premium" data-testid="header-premium-badge">Premium</span>
                    @endif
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
    window.QN = { user: @json($user->toPublicArray()) };
</script>
<script src="{{ asset('js/app.js') }}?v={{ config('app.asset_version') }}"></script>
@stack('scripts')
</body>
</html>
