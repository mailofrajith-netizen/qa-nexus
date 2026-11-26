@extends('layouts.app')
@section('title', 'KYC Review')

@section('content')
    <div class="card">
        <form id="kyc-filters" class="filters" data-testid="officer-kyc-filters">
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" data-testid="officer-kyc-status-filter">
                    <option value="pending">Pending</option><option value="verified">Verified</option>
                    <option value="rejected">Rejected</option><option value="">All</option>
                </select>
            </div>
            <div class="form-group"><label for="search">Customer</label><input type="search" id="search" name="search" placeholder="Name or email" data-testid="officer-kyc-search"></div>
            <button class="btn btn-primary" data-testid="officer-kyc-search-btn">Search</button>
        </form>
        <div class="table-wrap">
            <table data-testid="officer-kyc-table">
                <thead><tr><th>Customer</th><th>ID</th><th>DOB</th><th>Address</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
                <tbody id="kyc-body"></tbody>
            </table>
        </div>
        <div class="pagination" id="kyc-pager"></div>
    </div>
@endsection

@push('scripts')
<script>
const kycList = QN.list({
    endpoint: '/officer/kyc', prefix: 'officer-kyc', cols: 7,
    tbody: document.getElementById('kyc-body'), pager: document.getElementById('kyc-pager'),
    filters: document.getElementById('kyc-filters'), empty: 'No KYC submissions found.',
    row: (k) => `
        <tr data-testid="kyc-row-${QN.esc(k.customer.email)}">
            <td><strong>${QN.esc(k.customer.name)}</strong><div class="hint" style="margin:0">${QN.esc(k.customer.email)}</div></td>
            <td>${k.id_type}<div class="mono">${QN.esc(k.id_number)}</div></td>
            <td>${k.date_of_birth}</td>
            <td>${QN.esc(k.address)}, ${QN.esc(k.city)} ${QN.esc(k.postal_code)}</td>
            <td>${QN.date(k.created_at, false)}</td>
            <td>${QN.badge(k.status, 'kyc-row-status')}</td>
            <td class="right">${k.status === 'pending' ? `<div class="btn-group">
                <button class="btn btn-success btn-sm" data-act="approve" data-id="${k.id}" data-name="${QN.esc(k.customer.name)}" data-testid="kyc-approve-${QN.esc(k.customer.email)}">Approve</button>
                <button class="btn btn-danger btn-sm" data-act="reject" data-id="${k.id}" data-name="${QN.esc(k.customer.name)}" data-testid="kyc-reject-${QN.esc(k.customer.email)}">Reject</button>
            </div>` : ''}</td>
        </tr>`,
});

document.getElementById('kyc-body').addEventListener('click', (e) => {
    const b = e.target.closest('[data-act]');
    if (!b) return;
    const approve = b.dataset.act === 'approve';
    QN.action({
        url: `/officer/kyc/${b.dataset.id}/${b.dataset.act}`,
        title: approve ? 'Approve KYC' : 'Reject KYC',
        message: `${approve ? 'Verify' : 'Reject'} KYC for ${b.dataset.name}?`,
        confirmText: approve ? 'Approve' : 'Reject', danger: !approve,
        remarks: approve ? 'optional' : 'required', done: kycList.reload,
    });
});
</script>
@endpush
