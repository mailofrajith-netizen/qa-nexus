@extends('layouts.app')
@section('title', 'Payments Report')

@section('content')
    <div class="grid grid-4" data-testid="payments-summary">
        <div class="stat"><div class="stat-label">Successful</div><div class="stat-value" data-testid="summary-successful">—</div></div>
        <div class="stat"><div class="stat-label">Failed</div><div class="stat-value" data-testid="summary-failed">—</div></div>
        <div class="stat"><div class="stat-label">Revenue</div><div class="stat-value" data-testid="summary-revenue">—</div></div>
        <div class="stat"><div class="stat-label">Gateway fees</div><div class="stat-value" data-testid="summary-fees">—</div></div>
    </div>

    <div class="card" style="margin-top:20px">
        <form id="pay-filters" class="filters" data-testid="admin-payments-filters">
            <div class="form-group">
                <label for="f-status">Status</label>
                <select id="f-status" name="status" data-testid="admin-payments-status-filter">
                    <option value="">All</option><option value="success">Success</option><option value="failed">Failed</option>
                </select>
            </div>
            <div class="form-group"><label for="f-search">Search</label><input type="search" id="f-search" name="search" placeholder="Reference or email" data-testid="admin-payments-search"></div>
            <button class="btn btn-primary" data-testid="admin-payments-search-btn">Search</button>
        </form>
        <div class="table-wrap">
            <table data-testid="admin-payments-table">
                <thead><tr><th>Date</th><th>Reference</th><th>Customer</th><th>Plan</th><th>Gateway</th><th>Card</th><th class="right">Total</th><th>Status</th></tr></thead>
                <tbody id="pay-body"></tbody>
            </table>
        </div>
        <div class="pagination" id="pay-pager"></div>
    </div>
@endsection

@push('scripts')
<script>
async function loadSummary() {
    const res = await QN.api('GET', '/admin/payments?per_page=1');
    const s = res.summary;
    document.querySelector('[data-testid="summary-successful"]').textContent = s.successful;
    document.querySelector('[data-testid="summary-failed"]').textContent = s.failed;
    document.querySelector('[data-testid="summary-revenue"]').textContent = QN.money(s.revenue);
    document.querySelector('[data-testid="summary-fees"]').textContent = QN.money(s.fees);
}
QN.list({
    endpoint: '/admin/payments', prefix: 'admin-payments', cols: 8,
    tbody: document.getElementById('pay-body'), pager: document.getElementById('pay-pager'),
    filters: document.getElementById('pay-filters'), empty: 'No payments found.',
    row: (p) => `
        <tr data-testid="admin-payment-row-${p.reference}">
            <td class="nowrap">${QN.date(p.created_at)}</td>
            <td class="mono">${p.reference}</td>
            <td>${QN.esc(p.customer?.name)}<div class="hint" style="margin:0">${QN.esc(p.customer?.email)}</div></td>
            <td>${QN.esc(p.plan?.name)}</td>
            <td>${QN.esc(p.gateway?.name)}</td>
            <td class="mono">•••• ${p.card_last4}</td>
            <td class="right">${QN.money(p.total_amount)}</td>
            <td>${QN.badge(p.status)}${p.failure_code ? `<div class="hint mono" style="margin:2px 0 0">${p.failure_code}</div>` : ''}</td>
        </tr>`,
});
loadSummary();
</script>
@endpush
