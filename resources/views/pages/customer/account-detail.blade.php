@extends('layouts.app')
@section('title', 'Account Details')

@section('content')
    <p><a href="/accounts" data-testid="back-to-accounts">&larr; Back to accounts</a></p>

    <div class="grid grid-3" id="account-summary" data-testid="account-summary">
        <div class="stat"><div class="stat-label">Account number</div><div class="stat-value mono" data-testid="detail-account-number">—</div></div>
        <div class="stat"><div class="stat-label">Type / status</div><div class="stat-value" data-testid="detail-account-type">—</div></div>
        <div class="stat"><div class="stat-label">Available balance</div><div class="stat-value" data-testid="detail-account-balance">—</div></div>
    </div>

    <div class="card" style="margin-top:20px">
        <div class="card-header">
            <h2>Transactions</h2>
            <button type="button" class="btn btn-ghost btn-sm" id="download-statement" data-testid="download-statement">Download CSV statement</button>
        </div>

        <form id="txn-filters" class="filters" data-testid="txn-filters">
            <div class="form-group">
                <label for="f-type">Type</label>
                <select id="f-type" name="type" data-testid="filter-type">
                    <option value="">All</option><option value="credit">Credit</option><option value="debit">Debit</option>
                </select>
            </div>
            <div class="form-group">
                <label for="f-category">Category</label>
                <select id="f-category" name="category" data-testid="filter-category">
                    <option value="">All</option><option value="transfer">Transfer</option><option value="deposit">Deposit</option>
                    <option value="withdrawal">Withdrawal</option><option value="loan_disbursal">Loan disbursal</option><option value="payment">Payment</option>
                </select>
            </div>
            <div class="form-group"><label for="f-from">From</label><input type="date" id="f-from" name="from" data-testid="filter-from"></div>
            <div class="form-group"><label for="f-to">To</label><input type="date" id="f-to" name="to" data-testid="filter-to"></div>
            <div class="form-group"><label for="f-search">Search</label><input type="search" id="f-search" name="search" placeholder="Reference / description" data-testid="filter-search"></div>
            <button type="submit" class="btn btn-primary" data-testid="filter-apply">Apply</button>
            <button type="reset" class="btn btn-ghost" data-testid="filter-reset">Reset</button>
        </form>
        <div class="alert alert-error hidden" id="txn-error" data-testid="txn-error"></div>

        <div class="table-wrap">
            <table data-testid="transactions-table">
                <thead><tr><th>Date</th><th>Reference</th><th>Description</th><th>Category</th><th class="right">Amount</th><th class="right">Balance</th></tr></thead>
                <tbody id="txn-body"></tbody>
            </table>
        </div>
        <div class="pagination" id="txn-pagination"></div>
    </div>
@endsection

@push('scripts')
<script>
const ACCOUNT_ID = {{ (int) $accountId }};
const filtersForm = document.getElementById('txn-filters');
let page = 1;

async function loadAccount() {
    try {
        const { account } = await QN.api('GET', `/accounts/${ACCOUNT_ID}`);
        document.querySelector('[data-testid="detail-account-number"]').textContent = account.account_number;
        document.querySelector('[data-testid="detail-account-type"]').innerHTML = `<span style="text-transform:capitalize">${QN.esc(account.type)}</span> ${QN.badge(account.status)}`;
        document.querySelector('[data-testid="detail-account-balance"]').textContent = QN.money(account.balance);
    } catch (e) {
        document.querySelector('.content').innerHTML = `<div class="alert alert-error" data-testid="account-not-found">${QN.esc(e.message)}</div>`;
        throw e;
    }
}

async function loadTransactions() {
    const body = document.getElementById('txn-body');
    const err = document.getElementById('txn-error');
    err.classList.add('hidden');
    body.innerHTML = QN.loadingRow(6);
    try {
        const res = await QN.api('GET', `/accounts/${ACCOUNT_ID}/transactions` + QN.qs({ ...QN.formData(filtersForm), page, per_page: 10 }));
        body.innerHTML = res.data.length ? res.data.map(t => `
            <tr data-testid="txn-row-${QN.esc(t.reference)}">
                <td class="nowrap">${QN.date(t.created_at)}</td>
                <td class="mono" data-testid="txn-reference">${QN.esc(t.reference)}</td>
                <td data-testid="txn-description">${QN.esc(t.description)}${t.counterparty_account ? `<div class="hint" style="margin:2px 0 0">${t.type === 'debit' ? 'To' : 'From'}: ${QN.esc(t.counterparty_account)}</div>` : ''}</td>
                <td>${QN.badge(t.category)}</td>
                <td class="right amount-${t.type}" data-testid="txn-amount">${t.type === 'debit' ? '-' : '+'}${QN.money(t.amount)}</td>
                <td class="right" data-testid="txn-balance-after">${QN.money(t.balance_after)}</td>
            </tr>`).join('') : QN.emptyRow(6, 'No transactions match your filters.', 'txn-empty');
        QN.pagination(document.getElementById('txn-pagination'), res.meta, (p) => { page = p; loadTransactions(); }, 'txn-pagination');
    } catch (e) {
        body.innerHTML = '';
        err.textContent = e.message;
        err.classList.remove('hidden');
    }
}

filtersForm.addEventListener('submit', (e) => { e.preventDefault(); page = 1; loadTransactions(); });
filtersForm.addEventListener('reset', () => setTimeout(() => { page = 1; loadTransactions(); }));

document.getElementById('download-statement').addEventListener('click', async () => {
    const url = `/api/v1/accounts/${ACCOUNT_ID}/statement` + QN.qs(QN.formData(filtersForm));
    const res = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'text/csv, application/json' } });
    if (!res.ok) {
        const data = await res.json().catch(() => ({}));
        QN.toast(data.message || 'Could not download statement.', 'error');
        return;
    }
    const blob = await res.blob();
    const name = (res.headers.get('Content-Disposition') || '').match(/filename="?([^"]+)"?/)?.[1] || 'statement.csv';
    const a = Object.assign(document.createElement('a'), { href: URL.createObjectURL(blob), download: name });
    document.body.appendChild(a); a.click(); a.remove();
    QN.toast('Statement downloaded.');
});

loadAccount().then(loadTransactions);
</script>
@endpush
