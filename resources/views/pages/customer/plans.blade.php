@extends('layouts.app')
@section('title', 'Premium Plans')

@section('content')
    <div class="card" id="current-plan" data-testid="current-plan">
        <span class="loader"></span>
    </div>

    <div class="grid grid-3" id="plans-grid" data-testid="plans-grid"></div>

    <div class="card" style="margin-top:20px">
        <div class="card-header">
            <h2>Payment history</h2>
            <form id="pay-filters" class="filters" style="margin:0" data-testid="payments-filters">
                <div class="form-group">
                    <select name="status" data-testid="payments-status-filter" aria-label="Payment status">
                        <option value="">All payments</option><option value="success">Successful</option><option value="failed">Failed</option>
                    </select>
                </div>
            </form>
        </div>
        <div class="table-wrap">
            <table data-testid="payments-table">
                <thead><tr><th>Date</th><th>Reference</th><th>Plan</th><th>Gateway</th><th>Card</th><th class="right">Total</th><th>Status</th></tr></thead>
                <tbody id="payments-body"></tbody>
            </table>
        </div>
        <div class="pagination" id="payments-pager"></div>
    </div>
@endsection

@push('scripts')
<script>
(async function () {
    const [{ data: plans }, sub] = await Promise.all([QN.api('GET', '/plans'), QN.api('GET', '/subscription')]);
    const current = sub.subscription;

    document.getElementById('current-plan').innerHTML = current ? `
        <div class="card-header" style="margin:0">
            <div>
                <h2 data-testid="current-plan-name">${QN.esc(current.plan.name)} <span class="badge badge-premium" data-testid="premium-badge">Premium</span></h2>
                <div class="muted">Valid until <strong data-testid="current-plan-ends">${QN.date(current.ends_at, false)}</strong> ·
                    <span data-testid="current-plan-days">${current.days_remaining} days remaining</span></div>
            </div>
            <div class="stat-value" data-testid="current-plan-limit">${QN.money(sub.daily_transfer_limit)} <small class="muted">/ day</small></div>
        </div>` : `
        <div class="card-header" style="margin:0">
            <div>
                <h2 data-testid="current-plan-name">Standard (free)</h2>
                <div class="muted">Daily transfer limit ${QN.money(sub.daily_transfer_limit)}. CSV statements are not included.</div>
            </div>
        </div>`;

    document.getElementById('plans-grid').innerHTML = plans.map(p => {
        const isCurrent = current && current.plan.id === p.id;
        return `
        <div class="card plan-card ${isCurrent ? 'current' : ''}" data-testid="plan-card-${p.code}">
            <h3 data-testid="plan-name">${QN.esc(p.name)}</h3>
            <div class="muted">${QN.esc(p.description || '')}</div>
            <div class="price" data-testid="plan-price">${QN.money(p.price)}</div>
            <div class="muted">for ${p.duration_days} days</div>
            <ul>${(p.features || []).map(f => `<li>${QN.esc(f)}</li>`).join('')}</ul>
            ${isCurrent ? '<button class="btn btn-success" disabled data-testid="plan-current">Current plan</button>'
                : current ? '<button class="btn" disabled data-testid="plan-unavailable">Active plan running</button>'
                : `<a class="btn btn-primary" href="/checkout/${p.id}" data-testid="buy-${p.code}">Buy now</a>`}
        </div>`;
    }).join('');

    QN.list({
        endpoint: '/payments', prefix: 'payments', cols: 7,
        tbody: document.getElementById('payments-body'), pager: document.getElementById('payments-pager'),
        filters: document.getElementById('pay-filters'), empty: 'No payments yet.',
        row: (p) => `
            <tr data-testid="payment-row-${p.reference}">
                <td class="nowrap">${QN.date(p.created_at)}</td>
                <td class="mono">${p.reference}</td>
                <td>${QN.esc(p.plan?.name)}</td>
                <td>${QN.esc(p.gateway?.name)}</td>
                <td class="mono">•••• ${p.card_last4}</td>
                <td class="right">${QN.money(p.total_amount)}<div class="hint" style="margin:0">incl. fee ${QN.money(p.fee)}</div></td>
                <td>${QN.badge(p.status, 'payment-row-status')}${p.failure_code ? `<div class="hint mono" style="margin:2px 0 0" data-testid="payment-row-failure">${p.failure_code}</div>` : ''}</td>
            </tr>`,
    });
})();
</script>
@endpush
