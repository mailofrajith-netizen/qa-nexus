@extends('layouts.app')
@section('title', 'My Accounts')

@section('content')
    <div class="card">
        <div class="card-header">
            <h2>Accounts</h2>
            <span class="muted">Total active balance: <strong id="total-balance" data-testid="accounts-total-balance">—</strong></span>
        </div>
        <div class="table-wrap">
            <table data-testid="accounts-table">
                <thead><tr><th>Account number</th><th>Type</th><th>Status</th><th class="right">Balance</th><th>Opened</th><th></th></tr></thead>
                <tbody id="accounts-body">{!! '<tr><td colspan="6" class="empty-state"><span class="loader"></span></td></tr>' !!}</tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>Open a new account</h2>
        <p class="muted">Requires verified KYC. Maximum 3 accounts per customer. A bank officer approves new requests.</p>
        <form id="open-account-form" data-testid="open-account-form" class="filters" novalidate>
            <div class="alert alert-error hidden" data-form-alert data-testid="open-account-error" style="flex-basis:100%"></div>
            <div class="form-group">
                <label for="type">Account type</label>
                <select id="type" name="type" data-testid="open-account-type">
                    <option value="">Select type</option>
                    <option value="savings">Savings</option>
                    <option value="current">Current</option>
                </select>
                <div class="field-error" data-field="type" data-testid="open-account-type-error"></div>
            </div>
            <button type="submit" class="btn btn-primary" data-testid="open-account-submit">Request account</button>
        </form>
    </div>
@endsection

@push('scripts')
<script>
async function loadAccounts() {
    const body = document.getElementById('accounts-body');
    const { data, summary } = await QN.api('GET', '/accounts');
    document.getElementById('total-balance').textContent = QN.money(summary.total_balance);
    body.innerHTML = data.length ? data.map(a => `
        <tr data-testid="account-row-${a.account_number || 'pending-' + a.id}">
            <td class="mono" data-testid="account-number">${a.account_number || '<span class="muted">Pending approval</span>'}</td>
            <td style="text-transform:capitalize">${QN.esc(a.type)}</td>
            <td>${QN.badge(a.status, 'account-status')}${a.remarks ? `<div class="hint" style="margin:4px 0 0">${QN.esc(a.remarks)}</div>` : ''}</td>
            <td class="right" data-testid="account-balance">${QN.money(a.balance)}</td>
            <td>${QN.date(a.created_at, false)}</td>
            <td class="right">${a.status === 'active' || a.status === 'frozen'
                ? `<a class="btn btn-ghost btn-sm" href="/accounts/${a.id}" data-testid="view-account-${a.account_number}">View transactions</a>` : ''}</td>
        </tr>`).join('') : QN.emptyRow(6, 'You have no accounts yet.', 'accounts-empty');
}
QN.bindForm('open-account-form', 'POST', '/accounts', (res, form) => { form.reset(); loadAccounts(); });
loadAccounts();
</script>
@endpush
