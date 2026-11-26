@extends('layouts.app')
@section('title', 'Loans')

@section('content')
    <div class="grid grid-2">
        <div class="card">
            <h2>EMI calculator &amp; application</h2>
            <form id="loan-form" data-testid="loan-form" novalidate>
                <div class="alert alert-error hidden" data-form-alert data-testid="loan-error"></div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="loan_type">Loan type</label>
                        <select id="loan_type" name="loan_type" data-testid="loan-type"></select>
                        <div class="field-error" data-field="loan_type" data-testid="loan-type-error"></div>
                    </div>
                    <div class="form-group">
                        <label>Interest rate (p.a.)</label>
                        <input type="text" id="loan-rate" disabled data-testid="loan-rate">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="amount">Amount (₹)</label>
                        <input type="number" id="amount" name="amount" step="1000" data-testid="loan-amount">
                        <div class="field-error" data-field="amount" data-testid="loan-amount-error"></div>
                    </div>
                    <div class="form-group">
                        <label for="tenure_months">Tenure (months)</label>
                        <input type="number" id="tenure_months" name="tenure_months" data-testid="loan-tenure">
                        <div class="field-error" data-field="tenure_months" data-testid="loan-tenure-error"></div>
                    </div>
                </div>
                <p class="hint" id="loan-limits" data-testid="loan-limits"></p>
                <button type="button" class="btn btn-ghost" id="calc-emi" data-testid="loan-calculate">Calculate EMI</button>

                <div class="result-box hidden" id="emi-result" data-testid="emi-result" style="margin:14px 0">
                    <dl class="kv">
                        <dt>Monthly EMI</dt><dd data-testid="emi-value"></dd>
                        <dt>Total interest</dt><dd data-testid="emi-total-interest"></dd>
                        <dt>Total payable</dt><dd data-testid="emi-total-payable"></dd>
                    </dl>
                </div>

                <div class="form-group" style="margin-top:14px">
                    <label for="account_id">Disbursal account</label>
                    <select id="account_id" name="account_id" data-testid="loan-account"></select>
                    <div class="field-error" data-field="account_id" data-testid="loan-account-error"></div>
                </div>
                <div class="form-group">
                    <label for="purpose">Purpose</label>
                    <textarea id="purpose" name="purpose" rows="2" data-testid="loan-purpose"></textarea>
                    <div class="field-error" data-field="purpose" data-testid="loan-purpose-error"></div>
                </div>
                <button type="submit" class="btn btn-primary" data-testid="loan-apply">Apply for loan</button>
            </form>
        </div>

        <div class="card">
            <h2>My loan applications</h2>
            <div class="table-wrap">
                <table data-testid="loans-table">
                    <thead><tr><th>Reference</th><th>Type</th><th class="right">Amount</th><th class="right">EMI</th><th>Status</th></tr></thead>
                    <tbody id="loans-body"></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
const form = document.getElementById('loan-form');
let rates = {};

async function init() {
    const [r, acc] = await Promise.all([QN.api('GET', '/loans/rates'), QN.api('GET', '/accounts')]);
    rates = r.rates;
    document.getElementById('loan_type').innerHTML = '<option value="">Select loan type</option>' +
        Object.keys(rates).map(t => `<option value="${t}">${t[0].toUpperCase() + t.slice(1)}</option>`).join('');
    document.getElementById('loan-limits').textContent =
        `Amount: ${QN.money(r.min_amount)} – ${QN.money(r.max_amount)} · Tenure: ${r.min_tenure_months}–${r.max_tenure_months} months`;
    document.getElementById('account_id').innerHTML = '<option value="">Select account</option>' +
        acc.data.filter(a => a.status === 'active').map(a => `<option value="${a.id}">${a.account_number} (${a.type})</option>`).join('');
    loadLoans();
}

document.getElementById('loan_type').addEventListener('change', (e) => {
    document.getElementById('loan-rate').value = rates[e.target.value] ? rates[e.target.value] + '%' : '';
});

document.getElementById('calc-emi').addEventListener('click', async (e) => {
    QN.clearErrors(form);
    const { loan_type, amount, tenure_months } = QN.formData(form);
    QN.setLoading(e.target, true, 'Calculating...');
    try {
        const r = await QN.api('POST', '/loans/emi-calculator', { loan_type, amount, tenure_months });
        document.querySelector('[data-testid="emi-value"]').textContent = QN.money(r.emi);
        document.querySelector('[data-testid="emi-total-interest"]').textContent = QN.money(r.total_interest);
        document.querySelector('[data-testid="emi-total-payable"]').textContent = QN.money(r.total_payable);
        document.getElementById('emi-result').classList.remove('hidden');
    } catch (err) {
        QN.showErrors(form, err);
    } finally {
        QN.setLoading(e.target, false);
    }
});

async function loadLoans() {
    const body = document.getElementById('loans-body');
    const { data } = await QN.api('GET', '/loans');
    body.innerHTML = data.length ? data.map(l => `
        <tr data-testid="loan-row-${l.reference}">
            <td class="mono">${l.reference}<div class="hint" style="margin:0">${QN.date(l.created_at, false)}</div></td>
            <td style="text-transform:capitalize">${l.loan_type}</td>
            <td class="right">${QN.money(l.amount)}<div class="hint" style="margin:0">${l.tenure_months} m @ ${l.interest_rate}%</div></td>
            <td class="right">${QN.money(l.emi)}</td>
            <td>${QN.badge(l.status, 'loan-status')}${l.remarks ? `<div class="hint" style="margin:2px 0 0">${QN.esc(l.remarks)}</div>` : ''}</td>
        </tr>`).join('') : QN.emptyRow(5, 'No loan applications yet.', 'loans-empty');
}

QN.bindForm(form, 'POST', '/loans', () => {
    form.reset();
    document.getElementById('emi-result').classList.add('hidden');
    document.getElementById('loan-rate').value = '';
    loadLoans();
});
init();
</script>
@endpush
