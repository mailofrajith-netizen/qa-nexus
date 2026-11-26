@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <div id="dashboard" data-testid="dashboard">
        <div class="empty-state" data-testid="dashboard-loading"><span class="loader"></span> Loading dashboard...</div>
    </div>
@endsection

@push('scripts')
<script>
(async function () {
    const root = document.getElementById('dashboard');
    const { money, date, esc, badge } = QN;
    const stat = (label, value, id) =>
        `<div class="stat" data-testid="stat-${id}"><div class="stat-label">${label}</div><div class="stat-value" data-testid="stat-${id}-value">${value}</div></div>`;

    let d;
    try {
        d = await QN.api('GET', '/dashboard');
    } catch (e) {
        root.innerHTML = `<div class="alert alert-error" data-testid="dashboard-error">${esc(e.message)}</div>`;
        return;
    }

    if (d.role === 'customer') {
        const kycBanner = {
            not_submitted: `<div class="alert alert-warning" data-testid="kyc-banner">Your KYC is not submitted. <a href="/kyc" data-testid="kyc-banner-link">Complete KYC</a> to open accounts and transfer funds.</div>`,
            pending: `<div class="alert alert-info" data-testid="kyc-banner">Your KYC is under review by a bank officer.</div>`,
            rejected: `<div class="alert alert-error" data-testid="kyc-banner">Your KYC was rejected. <a href="/kyc" data-testid="kyc-banner-link">Re-submit KYC</a>.</div>`,
        }[d.kyc_status] || '';

        root.innerHTML = `
            ${kycBanner}
            <div class="grid grid-4">
                ${stat('Total balance', money(d.total_balance), 'total-balance')}
                ${stat('Beneficiaries', d.beneficiaries_count, 'beneficiaries')}
                ${stat('Active loans', d.active_loans, 'active-loans')}
                ${stat('Transferred today', `${money(d.transferred_today)} <small class="muted">/ ${money(d.daily_limit)}</small>`, 'transferred-today')}
            </div>
            <div class="card" style="margin-top:20px">
                <div class="card-header"><h2>My accounts</h2><a class="btn btn-primary btn-sm" href="/transfer" data-testid="quick-transfer">Transfer money</a></div>
                <div class="grid grid-3" data-testid="dashboard-accounts">
                    ${d.accounts.length ? d.accounts.map(a => `
                        <a class="stat account-card" href="${a.status === 'active' ? '/accounts/' + a.id : '/accounts'}" data-testid="dashboard-account-${a.account_number || 'pending-' + a.id}">
                            <div class="stat-label">${esc(a.type)} ${badge(a.status)}</div>
                            <div class="acc-no">${a.account_number || 'Number on approval'}</div>
                            <div class="balance">${money(a.balance)}</div>
                        </a>`).join('') : '<div class="muted" data-testid="no-accounts">No accounts yet.</div>'}
                </div>
            </div>
            <div class="card">
                <h2>Recent transactions</h2>
                <div class="table-wrap"><table data-testid="recent-transactions">
                    <thead><tr><th>Date</th><th>Reference</th><th>Account</th><th>Description</th><th class="right">Amount</th></tr></thead>
                    <tbody>${d.recent_transactions.length ? d.recent_transactions.map(t => `
                        <tr data-testid="recent-txn-${esc(t.reference)}-${t.type}">
                            <td>${date(t.created_at)}</td><td class="mono">${esc(t.reference)}</td><td class="mono">${esc(t.account_number)}</td>
                            <td>${esc(t.description)}</td>
                            <td class="right amount-${t.type}">${t.type === 'debit' ? '-' : '+'}${money(t.amount)}</td>
                        </tr>`).join('') : QN.emptyRow(5, 'No transactions yet.')}
                    </tbody>
                </table></div>
            </div>`;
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
