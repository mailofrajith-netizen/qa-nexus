@extends('layouts.app')
@section('title', 'Account Management')

@section('content')
    <div class="card">
        <form id="acc-filters" class="filters" data-testid="officer-accounts-filters">
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" data-testid="officer-accounts-status-filter">
                    <option value="pending">Pending</option><option value="active">Active</option>
                    <option value="frozen">Frozen</option><option value="rejected">Rejected</option><option value="">All</option>
                </select>
            </div>
            <div class="form-group"><label for="search">Search</label><input type="search" id="search" name="search" placeholder="Account no, name, email" data-testid="officer-accounts-search"></div>
            <button class="btn btn-primary" data-testid="officer-accounts-search-btn">Search</button>
        </form>
        <div class="table-wrap">
            <table data-testid="officer-accounts-table">
                <thead><tr><th>Customer</th><th>Account</th><th>Type</th><th class="right">Balance</th><th>Requested</th><th>Status</th><th></th></tr></thead>
                <tbody id="acc-body"></tbody>
            </table>
        </div>
        <div class="pagination" id="acc-pager"></div>
    </div>
@endsection

@push('scripts')
<script>
const btn = (act, a, label, cls) =>
    `<button class="btn ${cls} btn-sm" data-act="${act}" data-id="${a.id}" data-label="${a.account_number || a.type + ' request of ' + QN.esc(a.owner.name)}" data-testid="account-${act}-${a.id}">${label}</button>`;

const accList = QN.list({
    endpoint: '/officer/accounts', prefix: 'officer-accounts', cols: 7,
    tbody: document.getElementById('acc-body'), pager: document.getElementById('acc-pager'),
    filters: document.getElementById('acc-filters'), empty: 'No accounts found.',
    row: (a) => `
        <tr data-testid="officer-account-row-${a.id}">
            <td><strong>${QN.esc(a.owner.name)}</strong><div class="hint" style="margin:0">${QN.esc(a.owner.email)}</div></td>
            <td class="mono">${a.account_number || '—'}</td>
            <td style="text-transform:capitalize">${a.type}</td>
            <td class="right">${QN.money(a.balance)}</td>
            <td>${QN.date(a.created_at, false)}</td>
            <td>${QN.badge(a.status, 'officer-account-status')}</td>
            <td class="right"><div class="btn-group">
                ${a.status === 'pending' ? btn('approve', a, 'Approve', 'btn-success') + btn('reject', a, 'Reject', 'btn-danger') : ''}
                ${a.status === 'active' ? btn('freeze', a, 'Freeze', 'btn-danger') : ''}
                ${a.status === 'frozen' ? btn('unfreeze', a, 'Unfreeze', 'btn-success') : ''}
            </div></td>
        </tr>`,
});

const ACTIONS = {
    approve: { title: 'Approve account', confirmText: 'Approve', remarks: false },
    reject: { title: 'Reject account request', confirmText: 'Reject', danger: true, remarks: 'required' },
    freeze: { title: 'Freeze account', confirmText: 'Freeze', danger: true, remarks: 'required' },
    unfreeze: { title: 'Unfreeze account', confirmText: 'Unfreeze', remarks: false },
};
document.getElementById('acc-body').addEventListener('click', (e) => {
    const b = e.target.closest('[data-act]');
    if (!b) return;
    const cfg = ACTIONS[b.dataset.act];
    QN.action({ ...cfg, url: `/officer/accounts/${b.dataset.id}/${b.dataset.act}`, message: `${cfg.title}: ${b.dataset.label}?`, done: accList.reload });
});
</script>
@endpush
