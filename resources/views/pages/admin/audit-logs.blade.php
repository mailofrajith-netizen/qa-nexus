@extends('layouts.app')
@section('title', 'Audit Logs')

@section('content')
    <div class="card">
        <form id="audit-filters" class="filters" data-testid="audit-filters">
            <div class="form-group">
                <label for="action">Action</label>
                <select id="action" name="action" data-testid="audit-action-filter">
                    <option value="">All</option>
                    <option value="auth">Authentication</option>
                    <option value="kyc">KYC</option>
                    <option value="account">Accounts</option>
                    <option value="beneficiary">Beneficiaries</option>
                    <option value="transfer">Transfers</option>
                    <option value="teller">Teller</option>
                    <option value="loan">Loans</option>
                    <option value="payment">Payments</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
        </form>
        <div class="table-wrap">
            <table data-testid="audit-table">
                <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Entity</th><th>Details</th><th>IP</th></tr></thead>
                <tbody id="audit-body"></tbody>
            </table>
        </div>
        <div class="pagination" id="audit-pager"></div>
    </div>
@endsection

@push('scripts')
<script>
QN.list({
    endpoint: '/admin/audit-logs', prefix: 'audit', cols: 6, perPage: 20,
    tbody: document.getElementById('audit-body'), pager: document.getElementById('audit-pager'),
    filters: document.getElementById('audit-filters'), empty: 'No audit entries.',
    row: (l) => `
        <tr data-testid="audit-row-${l.id}">
            <td class="nowrap">${QN.date(l.created_at)}</td>
            <td>${l.user ? `${QN.esc(l.user.name)} <span class="hint">(${l.user.role})</span>` : '<span class="muted">Guest</span>'}</td>
            <td class="mono" data-testid="audit-action">${QN.esc(l.action)}</td>
            <td>${l.entity_type ? `${QN.esc(l.entity_type)} #${l.entity_id}` : '—'}</td>
            <td class="mono" style="font-size:12px">${l.details ? QN.esc(JSON.stringify(l.details)) : ''}</td>
            <td class="mono">${QN.esc(l.ip_address || '')}</td>
        </tr>`,
});
</script>
@endpush
