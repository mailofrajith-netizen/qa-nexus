@extends('layouts.app')
@section('title', 'Loan Applications')

@section('content')
    <div class="card">
        <form id="loan-filters" class="filters" data-testid="officer-loans-filters">
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" data-testid="officer-loans-status-filter">
                    <option value="pending">Pending</option><option value="approved">Approved</option>
                    <option value="rejected">Rejected</option><option value="">All</option>
                </select>
            </div>
        </form>
        <div class="table-wrap">
            <table data-testid="officer-loans-table">
                <thead><tr><th>Reference</th><th>Applicant</th><th>Type</th><th class="right">Amount</th><th class="right">EMI</th><th>Purpose</th><th>Status</th><th></th></tr></thead>
                <tbody id="loan-body"></tbody>
            </table>
        </div>
        <div class="pagination" id="loan-pager"></div>
    </div>
@endsection

@push('scripts')
<script>
const loanList = QN.list({
    endpoint: '/officer/loans', prefix: 'officer-loans', cols: 8,
    tbody: document.getElementById('loan-body'), pager: document.getElementById('loan-pager'),
    filters: document.getElementById('loan-filters'), empty: 'No loan applications found.',
    row: (l) => `
        <tr data-testid="officer-loan-row-${l.reference}">
            <td class="mono">${l.reference}<div class="hint" style="margin:0">${QN.date(l.created_at, false)}</div></td>
            <td><strong>${QN.esc(l.applicant.name)}</strong><div class="hint" style="margin:0">A/c ${l.account_number}</div></td>
            <td style="text-transform:capitalize">${l.loan_type}</td>
            <td class="right">${QN.money(l.amount)}<div class="hint" style="margin:0">${l.tenure_months} m @ ${l.interest_rate}%</div></td>
            <td class="right">${QN.money(l.emi)}</td>
            <td>${QN.esc(l.purpose)}</td>
            <td>${QN.badge(l.status, 'officer-loan-status')}</td>
            <td class="right">${l.status === 'pending' ? `<div class="btn-group">
                <button class="btn btn-success btn-sm" data-act="approve" data-id="${l.id}" data-ref="${l.reference}" data-amount="${l.amount}" data-testid="loan-approve-${l.reference}">Approve</button>
                <button class="btn btn-danger btn-sm" data-act="reject" data-id="${l.id}" data-ref="${l.reference}" data-amount="${l.amount}" data-testid="loan-reject-${l.reference}">Reject</button>
            </div>` : ''}</td>
        </tr>`,
});

document.getElementById('loan-body').addEventListener('click', (e) => {
    const b = e.target.closest('[data-act]');
    if (!b) return;
    const approve = b.dataset.act === 'approve';
    QN.action({
        url: `/officer/loans/${b.dataset.id}/${b.dataset.act}`,
        title: approve ? 'Approve & disburse loan' : 'Reject loan',
        message: approve ? `Disburse ${QN.money(b.dataset.amount)} for ${b.dataset.ref}?` : `Reject loan ${b.dataset.ref}?`,
        confirmText: approve ? 'Approve' : 'Reject', danger: !approve,
        remarks: approve ? 'optional' : 'required', done: loanList.reload,
    });
});
</script>
@endpush
