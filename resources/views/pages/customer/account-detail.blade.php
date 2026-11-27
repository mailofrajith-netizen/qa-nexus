@extends('layouts.app')
@section('title', 'Account Details')
@section('subtitle', 'Account summary, transactions and statements')

@section('content')
    <p style="margin:-4px 0 14px"><a href="/accounts" data-testid="back-to-accounts" style="color:#fff">&larr; Back to accounts</a></p>

    <div class="layout-main narrow-side">
        <div class="acc-card" id="detail-card" data-testid="account-summary" style="min-height:200px">
            <div class="acc-top"><span class="acc-type" data-testid="detail-account-type">—</span><span class="acc-chip"></span></div>
            <div>
                <div class="acc-no" data-testid="detail-account-number">—</div>
                <div class="small" style="color:#cdd9f5">Available balance</div>
                <div class="acc-bal" data-testid="detail-account-balance"><span class="loader"></span></div>
            </div>
            <div class="acc-foot"><span data-testid="detail-account-holder">{{ auth()->user()->name }}</span><span>IFSC QANX0001001</span></div>
        </div>

        <div class="card" style="margin:0">
            <h2>Account services</h2>
            <div style="display:grid;gap:10px">
                <a href="/transfer" class="btn btn-primary" id="transfer-from-here" data-testid="transfer-from-account"><svg class="ic"><use href="#i-send"/></svg> Transfer money</a>
                <button type="button" class="btn btn-ghost" id="download-statement" data-testid="download-statement">
                    <svg class="ic"><use href="#i-download"/></svg> Download CSV statement
                    @unless (auth()->user()->hasPremiumFeature('statement_download'))
                        <span class="badge badge-premium" data-testid="statement-premium-lock">Premium</span>
                    @endunless
                </button>
                <button type="button" class="btn btn-ghost" id="request-statement" data-testid="request-statement">
                    <svg class="ic"><use href="#i-clock"/></svg> Request statement (free)
                </button>
            </div>
            <div id="statement-export" class="hidden" data-testid="statement-export" data-status="" style="margin-top:14px">
                <div class="summary-row">
                    <span class="muted">Statement <span class="mono" data-testid="statement-export-reference"></span></span>
                    <span data-testid="statement-export-status"></span>
                </div>
                <div class="progress" style="margin:10px 0" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-testid="statement-export-progress"><i style="width:0"></i></div>
                <div class="small muted" data-testid="statement-export-message"></div>
                <a href="#" class="btn btn-primary btn-sm hidden" style="margin-top:10px" data-testid="statement-export-download"><svg class="ic"><use href="#i-download"/></svg> Download statement</a>
            </div>
            <dl class="kv" style="margin-top:16px;grid-template-columns:110px 1fr">
                <dt>Branch</dt><dd>Kochi Main</dd>
                <dt>IFSC</dt><dd class="mono">QANX0001001</dd>
                <dt>Opened</dt><dd data-testid="detail-opened">—</dd>
            </dl>
        </div>
    </div>

    <div class="card" style="margin-top:20px">
        <div class="section-title">
            <h2>Transactions</h2>
            <button type="button" class="btn btn-ghost btn-sm filters-toggle" data-filters-toggle="#filters-panel" aria-expanded="false" data-testid="filters-toggle">
                <svg class="ic ic-sm"><use href="#i-search"/></svg> Filters
            </button>
        </div>

        <form id="txn-filters" data-testid="txn-filters">
            <div class="chips" style="margin-bottom:14px" data-testid="type-chips">
                <button type="button" class="chip active" data-type="" data-testid="chip-all">All</button>
                <button type="button" class="chip" data-type="credit" data-testid="chip-credit">Money in</button>
                <button type="button" class="chip" data-type="debit" data-testid="chip-debit">Money out</button>
            </div>
            <input type="hidden" name="type" id="f-type" data-testid="filter-type">
            <div class="filters-panel" id="filters-panel" data-testid="filters-panel" style="margin-bottom:16px">
                <div class="filter-grid">
                    <div class="form-group fg-wide">
                        <label for="f-category">Category</label>
                        <select id="f-category" name="category" data-testid="filter-category">
                            <option value="">All categories</option><option value="transfer">Transfer</option><option value="deposit">Deposit</option>
                            <option value="withdrawal">Withdrawal</option><option value="loan_disbursal">Loan disbursal</option><option value="payment">Payment</option>
                        </select>
                    </div>
                    <div class="form-group"><label for="f-from">From</label><input type="date" id="f-from" name="from" data-testid="filter-from"></div>
                    <div class="form-group"><label for="f-to">To</label><input type="date" id="f-to" name="to" data-testid="filter-to"></div>
                    <div class="form-group fg-wide"><label for="f-search">Search</label><input type="search" id="f-search" name="search" placeholder="Reference or description" data-testid="filter-search"></div>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary" data-testid="filter-apply">Apply filters</button>
                    <button type="reset" class="btn btn-ghost" data-testid="filter-reset">Reset</button>
                </div>
            </div>
        </form>
        <div class="alert alert-error hidden" id="txn-error" data-testid="txn-error"></div>

        <ul class="txn-list" id="txn-body" data-testid="transactions-table"></ul>
        <div class="pagination" id="txn-pagination"></div>
    </div>
@endsection

@push('scripts')
<script>
const ACCOUNT_ID = {{ (int) $accountId }};
const filtersForm = document.getElementById('txn-filters');
const { money, date, esc, icon } = QN;
let page = 1;

async function loadAccount() {
    try {
        const { account } = await QN.api('GET', `/accounts/${ACCOUNT_ID}`);
        const card = document.getElementById('detail-card');
        card.classList.add(account.type, account.status);
        document.querySelector('[data-testid="detail-account-number"]').textContent = account.account_number;
        document.querySelector('[data-testid="detail-account-type"]').innerHTML = `${esc(account.type)} account · ${QN.badge(account.status)}`;
        document.querySelector('[data-testid="detail-account-balance"]').textContent = money(account.balance);
        document.querySelector('[data-testid="detail-opened"]').textContent = date(account.approved_at || account.created_at, false);
    } catch (e) {
        document.querySelector('.c-content').innerHTML = `<div class="card"><div class="alert alert-error" data-testid="account-not-found">${esc(e.message)}</div><a href="/accounts" class="btn btn-ghost">Back to accounts</a></div>`;
        throw e;
    }
}

async function loadTransactions() {
    const body = document.getElementById('txn-body');
    const err = document.getElementById('txn-error');
    err.classList.add('hidden');
    body.innerHTML = '<li class="empty-illustration" data-testid="table-loading"><span class="loader"></span></li>';
    try {
        const res = await QN.api('GET', `/accounts/${ACCOUNT_ID}/transactions` + QN.qs({ ...QN.formData(filtersForm), page, per_page: 10 }));
        let lastDay = '';
        body.innerHTML = res.data.length ? res.data.map(t => {
            const day = date(t.created_at, false);
            const header = day !== lastDay ? `<li class="date-group" data-testid="txn-date-group">${day}</li>` : '';
            lastDay = day;
            const time = new Date(t.created_at).toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' });
            return `${header}
            <li class="txn-item" data-testid="txn-row-${esc(t.reference)}">
                <span class="txn-icon ${t.type}">${icon(t.type === 'credit' ? 'in' : 'out')}</span>
                <div class="txn-body">
                    <div class="txn-title" data-testid="txn-description">${esc(t.description)}</div>
                    <div class="txn-meta">${time} · ${esc(t.category.replace('_', ' '))}${t.counterparty_account ? ` · ${t.type === 'debit' ? 'To' : 'From'} ${esc(t.counterparty_account)}` : ''}</div>
                    <div class="txn-ref truncate"><span data-testid="txn-reference">${esc(t.reference)}</span> · <a href="/receipts/${encodeURIComponent(t.reference)}" target="_blank" rel="noopener" data-testid="txn-receipt-${esc(t.reference)}">Receipt ↗</a></div>
                </div>
                <div class="txn-amt">
                    <span class="amount-${t.type}" data-testid="txn-amount">${t.type === 'debit' ? '−' : '+'}${money(t.amount)}</span>
                    <span class="bal">Bal <span data-testid="txn-balance-after">${money(t.balance_after)}</span></span>
                </div>
            </li>`;
        }).join('') : `<li class="empty-illustration" data-testid="txn-empty">${icon('search')}<div>No transactions match your filters.</div></li>`;
        QN.pagination(document.getElementById('txn-pagination'), res.meta, (p) => { page = p; loadTransactions(); }, 'txn-pagination');
    } catch (e) {
        body.innerHTML = '';
        err.textContent = e.message;
        err.classList.remove('hidden');
    }
}

document.querySelectorAll('[data-type]').forEach(chip => chip.addEventListener('click', () => {
    document.querySelectorAll('[data-type]').forEach(c => c.classList.toggle('active', c === chip));
    document.getElementById('f-type').value = chip.dataset.type;
    page = 1; loadTransactions();
}));
filtersForm.addEventListener('submit', (e) => { e.preventDefault(); page = 1; loadTransactions(); });
filtersForm.addEventListener('reset', () => setTimeout(() => {
    document.querySelectorAll('[data-type]').forEach(c => c.classList.toggle('active', c.dataset.type === ''));
    document.getElementById('f-type').value = '';
    page = 1; loadTransactions();
}));

document.getElementById('download-statement').addEventListener('click', async () => {
    const url = `/api/v1/accounts/${ACCOUNT_ID}/statement` + QN.qs(QN.formData(filtersForm));
    const res = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'text/csv, application/json' } });
    if (!res.ok) {
        const data = await res.json().catch(() => ({}));
        if (data.error_code === 'PREMIUM_REQUIRED') {
            const { confirmed } = await QN.confirm({ title: 'Premium feature', message: data.message, confirmText: 'View plans' });
            if (confirmed) window.location.href = '/plans';
        } else {
            QN.toast(data.message || 'Could not download statement.', 'error');
        }
        return;
    }
    const blob = await res.blob();
    const name = (res.headers.get('Content-Disposition') || '').match(/filename="?([^"]+)"?/)?.[1] || 'statement.csv';
    const a = Object.assign(document.createElement('a'), { href: URL.createObjectURL(blob), download: name });
    document.body.appendChild(a); a.click(); a.remove();
    QN.toast('Statement downloaded.');
});

/*
 * Async statement export: POST starts a job (HTTP 202), then the page polls
 * GET /statement-exports/{id} every 2 s until the status is "ready" or "failed".
 */
let exportTimer = null;
function renderExport(x) {
    const box = document.getElementById('statement-export');
    box.classList.remove('hidden');
    box.dataset.status = x.status;
    box.querySelector('[data-testid="statement-export-reference"]').textContent = x.reference;
    box.querySelector('[data-testid="statement-export-status"]').innerHTML = QN.badge(x.status);
    const bar = box.querySelector('[data-testid="statement-export-progress"]');
    bar.setAttribute('aria-valuenow', x.progress);
    bar.querySelector('i').style.width = x.progress + '%';
    box.querySelector('[data-testid="statement-export-message"]').textContent =
        x.status === 'processing' ? `Generating your statement… ${x.progress}%`
        : x.status === 'ready' ? `Ready: ${x.row_count} transaction(s).`
        : (x.failure_message || 'Export failed.');
    const dl = box.querySelector('[data-testid="statement-export-download"]');
    dl.classList.toggle('hidden', x.status !== 'ready');
    if (x.download_url) dl.href = x.download_url;
}
async function pollExport(id) {
    clearTimeout(exportTimer);
    try {
        const { export: x } = await QN.api('GET', `/statement-exports/${id}`);
        renderExport(x);
        if (x.status === 'processing') exportTimer = setTimeout(() => pollExport(id), 2000);
        else document.getElementById('request-statement').disabled = false;
    } catch (e) {
        QN.toast(e.message, 'error');
        document.getElementById('request-statement').disabled = false;
    }
}
document.getElementById('request-statement').addEventListener('click', async (e) => {
    const btn = e.currentTarget;
    btn.disabled = true;
    try {
        const res = await QN.api('POST', `/accounts/${ACCOUNT_ID}/statement-exports`, QN.formData(filtersForm));
        QN.toast(res.message);
        renderExport(res.export);
        exportTimer = setTimeout(() => pollExport(res.export.id), res.poll_after_ms || 2000);
    } catch (err) {
        QN.toast(err.message, 'error');
        btn.disabled = false;
    }
});

document.getElementById('transfer-from-here').href = `/transfer?from=${ACCOUNT_ID}`;
loadAccount().then(loadTransactions);
</script>
@endpush
