@extends('layouts.app')
@section('title', 'Premium Plans')
@section('subtitle', 'Higher limits, statements on demand and more')

@section('content')
    <div id="current-plan" data-testid="current-plan"><div class="card"><span class="loader"></span></div></div>

    <div class="pricing" id="plans-grid" data-testid="plans-grid"></div>

    <div class="card" style="margin-top:20px">
        <div class="section-title">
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
                <thead><tr><th>Date</th><th>Reference</th><th>Plan</th><th>Paid via</th><th class="right">Total</th><th>Status</th></tr></thead>
                <tbody id="payments-body"></tbody>
            </table>
        </div>
        <div class="pagination" id="payments-pager"></div>
    </div>
@endsection

@push('scripts')
<script>
(async function () {
    const { money, esc, icon, date } = QN;
    const [{ data: plans }, sub] = await Promise.all([QN.api('GET', '/plans'), QN.api('GET', '/subscription')]);
    const current = sub.subscription;

    document.getElementById('current-plan').innerHTML = current ? `
        <div class="premium-banner">
            <div>
                <div class="small" style="font-weight:700;text-transform:uppercase;letter-spacing:.06em">Your plan</div>
                <h2 style="margin:2px 0" data-testid="current-plan-name">${esc(current.plan.name)} <span class="badge badge-premium" data-testid="premium-badge" style="background:#3b2600;color:#ffd56b">★ Premium</span></h2>
                <div>Valid until <strong data-testid="current-plan-ends">${date(current.ends_at, false)}</strong> · <span data-testid="current-plan-days">${current.days_remaining} days remaining</span></div>
            </div>
            <div style="text-align:right">
                <div class="small">Daily transfer limit</div>
                <div style="font-size:1.6rem;font-weight:800" data-testid="current-plan-limit">${money(sub.daily_transfer_limit)}</div>
            </div>
        </div>` : `
        <div class="standard-banner">
            <div>
                <div class="small muted" style="font-weight:700;text-transform:uppercase;letter-spacing:.06em">Your plan</div>
                <h2 style="margin:2px 0" data-testid="current-plan-name">Standard (free)</h2>
                <div class="muted">Daily transfer limit ${money(sub.daily_transfer_limit)} · CSV statements not included</div>
            </div>
            <span class="qa-icon gold" style="width:54px;height:54px">${icon('award', 'ic ic-lg')}</span>
        </div>`;

    const best = plans.reduce((a, p) => (p.price / p.duration_days < a.price / a.duration_days ? p : a), plans[0] || {});
    document.getElementById('plans-grid').innerHTML = plans.map(p => {
        const isCurrent = current && current.plan.id === p.id;
        const perMonth = p.price / p.duration_days * 30;
        return `
        <div class="price-card ${isCurrent ? 'current' : p.id === best.id ? 'featured' : ''}" data-testid="plan-card-${p.code}">
            ${isCurrent ? '<span class="ribbon" style="background:var(--success);color:#fff">Active</span>' : p.id === best.id && plans.length > 1 ? '<span class="ribbon">Best value</span>' : ''}
            <h3 data-testid="plan-name" style="margin:0">${esc(p.name)}</h3>
            <div class="muted">${esc(p.description || '')}</div>
            <div class="price" data-testid="plan-price">${money(p.price)}</div>
            <div class="per">for ${p.duration_days} days · ≈ ${money(perMonth)}/month</div>
            <ul>${(p.features || []).map(f => `<li>${icon('check-circle', 'ic ic-sm')} ${esc(f)}</li>`).join('')}</ul>
            ${isCurrent ? '<button class="btn btn-success btn-block" disabled data-testid="plan-current">Current plan</button>'
                : current ? '<button class="btn btn-block" disabled data-testid="plan-unavailable">Available after current plan ends</button>'
                : `<a class="btn btn-primary btn-block btn-lg" href="/checkout/${p.id}" data-testid="buy-${p.code}">Upgrade now</a>`}
        </div>`;
    }).join('');

    QN.list({
        endpoint: '/payments', prefix: 'payments', cols: 6,
        tbody: document.getElementById('payments-body'), pager: document.getElementById('payments-pager'),
        filters: document.getElementById('pay-filters'), empty: 'No payments yet.',
        row: (p) => `
            <tr data-testid="payment-row-${p.reference}">
                <td class="nowrap">${date(p.created_at)}</td>
                <td class="mono">${p.reference}</td>
                <td>${esc(p.plan?.name)}</td>
                <td>${esc(p.gateway?.name)} · <span class="mono">•••• ${p.card_last4}</span></td>
                <td class="right">${money(p.total_amount)}<div class="hint" style="margin:0">incl. fee ${money(p.fee)}</div></td>
                <td>${QN.badge(p.status, 'payment-row-status')}${p.failure_code ? `<div class="hint mono" style="margin:2px 0 0" data-testid="payment-row-failure">${p.failure_code}</div>` : ''}</td>
            </tr>`,
    });
})();
</script>
@endpush
