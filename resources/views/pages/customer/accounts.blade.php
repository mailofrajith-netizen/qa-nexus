@extends('layouts.app')
@section('title', 'My Accounts')
@section('subtitle', 'View balances, statements and open new accounts')

@section('content')
    <div class="card">
        <div class="section-title">
            <h2>Your accounts</h2>
            <span class="muted">Total active balance: <strong id="total-balance" data-testid="accounts-total-balance">—</strong></span>
        </div>
        <div class="acc-grid" id="accounts-grid" data-testid="accounts-table">
            <div class="empty-illustration"><span class="loader"></span></div>
        </div>
    </div>

    <div class="card" id="open-account" data-testid="open-account-card">
        <div class="section-title"><h2>Open a new account</h2></div>
        <p class="muted" style="margin-top:-6px">Requires verified KYC · maximum 3 accounts · approved by a bank officer, usually within 1 working day.</p>

        <form id="open-account-form" data-testid="open-account-form" novalidate>
            <div class="alert alert-error hidden" data-form-alert data-testid="open-account-error"></div>
            <div class="radio-cards" style="margin-bottom:6px">
                <label class="radio-card" data-testid="open-account-type-savings">
                    <input type="radio" name="type" value="savings">
                    <span class="rc-icon"><svg class="ic ic-lg"><use href="#i-trending"/></svg></span>
                    <strong>Savings account</strong>
                    <span class="rc-sub">Earn 3.5% p.a. interest · zero balance · free payee transfers</span>
                </label>
                <label class="radio-card" data-testid="open-account-type-current">
                    <input type="radio" name="type" value="current">
                    <span class="rc-icon"><svg class="ic ic-lg"><use href="#i-briefcase"/></svg></span>
                    <strong>Current account</strong>
                    <span class="rc-sub">For business payments · high transaction volume · overdraft ready</span>
                </label>
            </div>
            <div class="field-error" data-field="type" data-testid="open-account-type-error"></div>
            <button type="submit" class="btn btn-primary" style="margin-top:14px" data-testid="open-account-submit">Submit account request</button>
        </form>
    </div>
@endsection

@push('scripts')
<script>
const { money, date, esc, badge, icon, maskAcc } = QN;

async function loadAccounts() {
    const grid = document.getElementById('accounts-grid');
    const { data, summary } = await QN.api('GET', '/accounts');
    document.getElementById('total-balance').textContent = money(summary.total_balance);

    grid.innerHTML = data.map(a => {
        const live = a.status === 'active' || a.status === 'frozen';
        return `
        <div class="acc-card ${a.type} ${a.status}" data-testid="account-row-${a.account_number || 'pending-' + a.id}">
            <div class="acc-top">
                <span class="acc-type">${esc(a.type)} account</span>
                <span data-testid="account-status">${badge(a.status)}</span>
            </div>
            <div>
                <div class="acc-no" data-testid="account-number">${a.account_number || '<span style="font-family:inherit;letter-spacing:0">Pending approval</span>'}</div>
                <div class="acc-bal" data-testid="account-balance">${money(a.balance)}</div>
                ${a.remarks ? `<div class="small" style="margin-top:4px">${esc(a.remarks)}</div>` : ''}
            </div>
            <div class="acc-foot">
                <span>${live ? 'IFSC QANX0001001 · Kochi Main' : 'Requested ' + date(a.created_at, false)}</span>
                ${live ? `<a class="btn btn-sm btn-white" href="/accounts/${a.id}" data-testid="view-account-${a.account_number}">Details</a>` : ''}
            </div>
        </div>`;
    }).join('') + `
        <a class="acc-new" href="#open-account" data-testid="open-account-shortcut">
            ${icon('plus', 'ic ic-lg')} Open new account
        </a>`;

    if (!data.length) grid.insertAdjacentHTML('afterbegin', '<div class="empty-illustration" data-testid="accounts-empty">You have no accounts yet.</div>');
}

QN.bindForm('open-account-form', 'POST', '/accounts', (res, form) => { form.reset(); loadAccounts(); });
loadAccounts();
</script>
@endpush
