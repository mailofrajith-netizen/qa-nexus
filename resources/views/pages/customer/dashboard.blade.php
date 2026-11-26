@extends('layouts.app')
@section('title', 'Home')
@section('hero-title')
    <span id="greeting" data-testid="greeting">Welcome</span>, {{ explode(' ', auth()->user()->name)[0] }}
@endsection
@section('subtitle')
    {{ now()->format('l, d F Y') }} · Here is your financial summary
@endsection

@section('content')
<div id="dashboard" data-testid="dashboard">
    <div id="kyc-banner-slot"></div>

    <div class="layout-main">
        <div>
            <div class="balance-card" data-testid="balance-card">
                <div class="balance-label">
                    Total available balance
                    <button type="button" class="eye-btn" id="toggle-balance" data-testid="toggle-balance" aria-label="Hide balance">
                        <svg class="ic ic-sm"><use href="#i-eye"/></svg>
                    </button>
                </div>
                <div class="balance-amount" data-testid="stat-total-balance-value"><span class="loader"></span></div>
                <div class="muted" style="color:#d8e3ff" data-testid="balance-accounts-count">Across your active accounts</div>

                <div class="limit-meter" data-testid="limit-meter">
                    <div class="meta"><span>Daily transfer limit used</span><span data-testid="stat-transferred-today-value">—</span></div>
                    <div class="bar"><i id="limit-bar" style="width:0"></i></div>
                </div>

                <div class="balance-actions">
                    <a href="/transfer" class="btn btn-white" data-testid="quick-transfer"><svg class="ic"><use href="#i-send"/></svg> Send money</a>
                    <a href="/accounts" class="btn btn-outline-light" data-testid="quick-accounts"><svg class="ic"><use href="#i-file"/></svg> Statements</a>
                </div>
            </div>

            <div class="card" style="margin-top:20px">
                <div class="section-title"><h2>Quick actions</h2></div>
                <div class="quick-actions" data-testid="quick-actions">
                    <a class="qa-tile" href="/transfer" data-testid="qa-transfer"><span class="qa-icon"><svg class="ic"><use href="#i-send"/></svg></span>Transfer</a>
                    <a class="qa-tile" href="/beneficiaries" data-testid="qa-payees"><span class="qa-icon teal"><svg class="ic"><use href="#i-users"/></svg></span>Payees</a>
                    <a class="qa-tile" href="/accounts" data-testid="qa-accounts"><span class="qa-icon purple"><svg class="ic"><use href="#i-card"/></svg></span>Accounts</a>
                    <a class="qa-tile" href="/loans" data-testid="qa-loans"><span class="qa-icon rose"><svg class="ic"><use href="#i-percent"/></svg></span>Loans</a>
                    <a class="qa-tile" href="/plans" data-testid="qa-premium"><span class="qa-icon gold"><svg class="ic"><use href="#i-award"/></svg></span>Premium</a>
                    <a class="qa-tile" href="/kyc" data-testid="qa-kyc"><span class="qa-icon"><svg class="ic"><use href="#i-shield"/></svg></span>KYC</a>
                </div>
            </div>

            <div class="card">
                <div class="section-title">
                    <h2>My accounts</h2>
                    <a href="/accounts" data-testid="view-all-accounts">Manage <svg class="ic ic-sm"><use href="#i-chevron-right"/></svg></a>
                </div>
                <div class="acc-grid" data-testid="dashboard-accounts"></div>
            </div>

            <div class="card">
                <div class="section-title">
                    <h2>Recent transactions</h2>
                    <a href="/accounts" id="view-all-txns" data-testid="view-all-transactions">View all <svg class="ic ic-sm"><use href="#i-chevron-right"/></svg></a>
                </div>
                <ul class="txn-list" data-testid="recent-transactions"></ul>
            </div>
        </div>

        <aside>
            <div id="premium-slot"></div>

            <div class="card" data-testid="summary-widgets">
                <div class="widget">
                    <span class="qa-icon teal"><svg class="ic"><use href="#i-users"/></svg></span>
                    <div><div class="muted small">Saved payees</div><div class="stat-value" style="font-size:1.3rem" data-testid="stat-beneficiaries-value">—</div></div>
                </div>
                <div class="widget">
                    <span class="qa-icon rose"><svg class="ic"><use href="#i-briefcase"/></svg></span>
                    <div><div class="muted small">Active loans</div><div class="stat-value" style="font-size:1.3rem" data-testid="stat-active-loans-value">—</div>
                        <div class="muted small" data-testid="stat-pending-loans">—</div></div>
                </div>
                <div class="widget">
                    <span class="qa-icon"><svg class="ic"><use href="#i-shield"/></svg></span>
                    <div><div class="muted small">KYC status</div><div data-testid="stat-kyc-status">—</div></div>
                </div>
            </div>

            <div class="tip-card" data-testid="security-tip">
                <svg class="ic ic-lg"><use href="#i-lock"/></svg>
                <div><strong>Security tip</strong><div class="small">QA Nexus Bank never calls to ask for your password or CVV. Always log out on shared devices.</div></div>
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
(async function () {
    const { money, date, esc, badge, icon, maskAcc } = QN;
    document.getElementById('greeting').textContent = QN.greeting();

    let d;
    try { d = await QN.api('GET', '/dashboard'); }
    catch (e) {
        document.getElementById('dashboard').innerHTML = `<div class="alert alert-error" data-testid="dashboard-error">${esc(e.message)}</div>`;
        return;
    }

    // KYC banner
    const kyc = {
        not_submitted: ['alert-warning', 'Your KYC is pending. Complete it to open accounts and start transacting.', 'Complete KYC'],
        pending: ['alert-info', 'Your KYC documents are under review. We will notify you once verified.', null],
        rejected: ['alert-error', 'Your KYC was rejected. Please re-submit your details.', 'Re-submit KYC'],
    }[d.kyc_status];
    if (kyc) {
        document.getElementById('kyc-banner-slot').innerHTML = `
            <div class="alert ${kyc[0]}" data-testid="kyc-banner" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                <span>${icon('alert', 'ic ic-sm')} ${kyc[1]}</span>
                ${kyc[2] ? `<a class="btn btn-sm btn-primary" href="/kyc" data-testid="kyc-banner-link">${kyc[2]}</a>` : ''}
            </div>`;
    }

    // Balance (with persisted show/hide preference)
    const balEl = document.querySelector('[data-testid="stat-total-balance-value"]');
    const active = d.accounts.filter(a => a.status === 'active');
    let hidden = false;
    try { hidden = localStorage.getItem('qn-hide-balance') === '1'; } catch (e) {}
    const renderBalance = () => {
        balEl.textContent = hidden ? '₹ ••••••' : money(d.total_balance);
        balEl.dataset.hidden = String(hidden);
        const btn = document.getElementById('toggle-balance');
        btn.querySelector('use').setAttribute('href', hidden ? '#i-eye-off' : '#i-eye');
        btn.setAttribute('aria-label', hidden ? 'Show balance' : 'Hide balance');
    };
    document.getElementById('toggle-balance').onclick = () => {
        hidden = !hidden;
        try { localStorage.setItem('qn-hide-balance', hidden ? '1' : '0'); } catch (e) {}
        renderBalance();
    };
    renderBalance();
    document.querySelector('[data-testid="balance-accounts-count"]').textContent =
        `Across ${active.length} active account${active.length === 1 ? '' : 's'}`;

    const pct = d.daily_limit ? Math.min(100, (d.transferred_today / d.daily_limit) * 100) : 0;
    document.getElementById('limit-bar').style.width = pct + '%';
    document.querySelector('[data-testid="stat-transferred-today-value"]').textContent = `${money(d.transferred_today)} of ${money(d.daily_limit)}`;

    // Accounts as cards
    document.querySelector('[data-testid="dashboard-accounts"]').innerHTML = d.accounts.length ? d.accounts.map(a => {
        const live = a.status === 'active' || a.status === 'frozen';
        const tag = live ? 'a' : 'div';
        return `<${tag} class="acc-card ${a.type} ${a.status}" ${live ? `href="/accounts/${a.id}"` : ''} data-testid="dashboard-account-${a.account_number || 'pending-' + a.id}">
            <div class="acc-top"><span class="acc-type">${esc(a.type)} account</span>${live ? '<span class="acc-chip"></span>' : badge(a.status)}</div>
            <div>
                <div class="acc-no">${a.account_number ? maskAcc(a.account_number) : '<span style="font-family:inherit;letter-spacing:0">Awaiting approval</span>'}</div>
                <div class="acc-bal">${live ? money(a.balance) : '—'}</div>
            </div>
            <div class="acc-foot"><span>${live ? 'Available balance' : 'Requested ' + date(a.created_at, false)}</span>${live ? badge(a.status) : ''}</div>
        </${tag}>`;
    }).join('') : `<div class="empty-illustration" data-testid="no-accounts">${icon('card')}<div>No accounts yet.</div>
        ${d.kyc_status === 'verified' ? '<a class="btn btn-primary btn-sm" style="margin-top:10px" href="/accounts">Open an account</a>' : ''}</div>`;

    if (active[0]) document.getElementById('view-all-txns').href = `/accounts/${active[0].id}`;

    // Recent transactions
    document.querySelector('[data-testid="recent-transactions"]').innerHTML = d.recent_transactions.length ? d.recent_transactions.map(t => `
        <li class="txn-item" data-testid="recent-txn-${esc(t.reference)}-${t.type}">
            <span class="txn-icon ${t.type}">${icon(t.type === 'credit' ? 'in' : 'out')}</span>
            <div class="txn-body">
                <div class="txn-title">${esc(t.description || t.category)}</div>
                <div class="txn-meta">${date(t.created_at)} · ${maskAcc(t.account_number)} · <span class="mono">${esc(t.reference)}</span></div>
            </div>
            <div class="txn-amt amount-${t.type}">${t.type === 'debit' ? '−' : '+'}${money(t.amount)}<small>${esc(t.category.replace('_', ' '))}</small></div>
        </li>`).join('') : `<li class="empty-illustration" data-testid="empty-state">${icon('clock')}<div>No transactions yet.</div></li>`;

    // Side widgets
    document.querySelector('[data-testid="stat-beneficiaries-value"]').textContent = d.beneficiaries_count;
    document.querySelector('[data-testid="stat-active-loans-value"]').textContent = d.active_loans;
    document.querySelector('[data-testid="stat-pending-loans"]').textContent = `${d.pending_loans} pending application${d.pending_loans === 1 ? '' : 's'}`;
    document.querySelector('[data-testid="stat-kyc-status"]').innerHTML = badge(d.kyc_status);

    document.getElementById('premium-slot').innerHTML = QN.user.is_premium ? `
        <div class="promo-card" data-testid="premium-status-card">
            <h3>★ You're Premium</h3>
            <p>Enjoy a ${money(d.daily_limit)} daily limit and CSV statements.</p>
            <a class="btn btn-sm" href="/plans" data-testid="premium-manage">Manage plan</a>
        </div>` : `
        <div class="promo-card" data-testid="premium-promo">
            <h3>Upgrade to Premium</h3>
            <p>Raise your daily transfer limit up to ₹5,00,000 and download statements anytime.</p>
            <a class="btn btn-sm" href="/plans" data-testid="premium-upgrade">Explore plans</a>
        </div>`;
})();
</script>
@endpush
