@extends('layouts.app')
@section('title', 'Dashboard')

{{-- Staff (officer/admin) dashboard. Customers get pages/customer/dashboard.blade.php. --}}
@section('content')
    <div id="dashboard" data-testid="dashboard">
        <div class="empty-state" data-testid="dashboard-loading"><span class="loader"></span> Loading dashboard...</div>
    </div>
@endsection

@push('scripts')
<script>
(async function () {
    const root = document.getElementById('dashboard');
    const { money, esc } = QN;
    const stat = (label, value, id) =>
        `<div class="stat" data-testid="stat-${id}"><div class="stat-label">${label}</div><div class="stat-value" data-testid="stat-${id}-value">${value}</div></div>`;

    let d;
    try {
        d = await QN.api('GET', '/dashboard');
    } catch (e) {
        root.innerHTML = `<div class="alert alert-error" data-testid="dashboard-error">${esc(e.message)}</div>`;
        return;
    }

    let html = `<div class="grid grid-4">
        ${stat('Pending KYC', `<a href="/officer/kyc" data-testid="link-pending-kyc">${d.pending_kyc}</a>`, 'pending-kyc')}
        ${stat('Pending accounts', `<a href="/officer/accounts" data-testid="link-pending-accounts">${d.pending_accounts}</a>`, 'pending-accounts')}
        ${stat('Pending loans', `<a href="/officer/loans" data-testid="link-pending-loans">${d.pending_loans}</a>`, 'pending-loans')}
        ${stat("Today's transactions", d.todays_transactions, 'todays-transactions')}
    </div>`;
    if (d.role === 'admin') {
        html += `<div class="grid grid-4" style="margin-top:16px">
            ${stat('Customers', d.total_customers, 'total-customers')}
            ${stat('Active accounts', d.active_accounts, 'active-accounts')}
            ${stat('Total deposits', money(d.total_deposits), 'total-deposits')}
            ${stat('Loans disbursed', money(d.loans_disbursed), 'loans-disbursed')}
        </div>`;
    }
    root.innerHTML = html;
})();
</script>
@endpush
