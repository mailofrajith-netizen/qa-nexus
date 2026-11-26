@extends('layouts.app')
@section('title', 'Loans')
@section('subtitle', 'Instant EMI quotes and quick approvals')

@section('content')
<form id="loan-form" data-testid="loan-form" novalidate>
    <div class="card">
        <div class="section-title"><h2>1. Choose a loan</h2></div>
        <div class="alert alert-error hidden" data-form-alert data-testid="loan-error"></div>
        <div class="loan-products" id="loan-products" data-testid="loan-type"></div>
        <div class="field-error" data-field="loan_type" data-testid="loan-type-error"></div>
        <input type="hidden" id="loan-rate" data-testid="loan-rate">
    </div>

    <div class="layout-main">
        <div class="card" style="margin:0">
            <div class="section-title"><h2>2. Customise your EMI</h2></div>

            <div class="form-group">
                <label for="amount">Loan amount (₹)</label>
                <div class="range-row">
                    <input type="range" id="amount-range" min="10000" max="1000000" step="5000" value="200000" data-testid="loan-amount-slider" aria-label="Loan amount slider">
                    <input type="number" id="amount" name="amount" value="200000" data-testid="loan-amount">
                </div>
                <div class="range-scale"><span>₹10K</span><span>₹10L</span></div>
                <div class="field-error" data-field="amount" data-testid="loan-amount-error"></div>
            </div>

            <div class="form-group">
                <label for="tenure_months">Tenure (months)</label>
                <div class="range-row">
                    <input type="range" id="tenure-range" min="6" max="60" step="1" value="24" data-testid="loan-tenure-slider" aria-label="Tenure slider">
                    <input type="number" id="tenure_months" name="tenure_months" value="24" data-testid="loan-tenure">
                </div>
                <div class="range-scale"><span>6 months</span><span>60 months</span></div>
                <div class="field-error" data-field="tenure_months" data-testid="loan-tenure-error"></div>
            </div>
            <p class="hint" id="loan-limits" data-testid="loan-limits"></p>
            <button type="button" class="btn btn-ghost btn-sm" id="calc-emi" data-testid="loan-calculate">Recalculate EMI</button>
        </div>

        <aside>
            <div class="emi-box hidden" id="emi-result" data-testid="emi-result">
                <div class="small" style="color:#cdd9f5">Your monthly EMI</div>
                <div class="emi" data-testid="emi-value">—</div>
                <div class="emi-split"><i class="p" id="split-p"></i><i class="i" id="split-i"></i></div>
                <div class="legend"><span style="--dot:#8ab4ff">Principal</span><span style="--dot:#f5a524">Interest</span></div>
                <div class="summary-row" style="margin-top:12px"><span style="color:#cdd9f5">Total interest</span><strong data-testid="emi-total-interest">—</strong></div>
                <div class="summary-row"><span style="color:#cdd9f5">Total payable</span><strong data-testid="emi-total-payable">—</strong></div>
            </div>
            <div class="emi-box" id="emi-placeholder" data-testid="emi-placeholder"><div class="small" style="color:#cdd9f5">Select a loan type to see your EMI</div></div>
        </aside>
    </div>

    <div class="card" style="margin-top:20px">
        <div class="section-title"><h2>3. Apply</h2></div>
        <div class="layout-even">
            <div class="form-group">
                <label for="account_id">Disburse to account</label>
                <select id="account_id" name="account_id" data-testid="loan-account"></select>
                <div class="field-error" data-field="account_id" data-testid="loan-account-error"></div>
            </div>
            <div class="form-group">
                <label for="purpose">Purpose of loan</label>
                <textarea id="purpose" name="purpose" rows="2" placeholder="e.g. Home renovation" data-testid="loan-purpose"></textarea>
                <div class="field-error" data-field="purpose" data-testid="loan-purpose-error"></div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg" data-testid="loan-apply">Apply for loan</button>
    </div>
</form>

<div class="card" style="margin-top:20px">
    <div class="section-title"><h2>My loan applications</h2></div>
    <div class="table-wrap">
        <table data-testid="loans-table">
            <thead><tr><th>Reference</th><th>Type</th><th class="right">Amount</th><th class="right">EMI</th><th>Disbursal a/c</th><th>Status</th></tr></thead>
            <tbody id="loans-body"></tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
const form = document.getElementById('loan-form');
const { money, esc, icon, maskAcc } = QN;
const META = {
    personal: ['user', 'Weddings, travel, emergencies'],
    vehicle: ['zap', 'New & used cars and two-wheelers'],
    education: ['award', 'Tuition and study abroad'],
};
let rates = {}, timer = null;

function sync(rangeId, numId) {
    const r = document.getElementById(rangeId), n = document.getElementById(numId);
    r.addEventListener('input', () => { n.value = r.value; scheduleEmi(); });
    n.addEventListener('input', () => { if (n.value) r.value = n.value; scheduleEmi(); });
}
sync('amount-range', 'amount');
sync('tenure-range', 'tenure_months');

function scheduleEmi() { clearTimeout(timer); timer = setTimeout(calcEmi, 400); } // debounced live quote

async function calcEmi(btn) {
    const { loan_type, amount, tenure_months } = QN.formData(form);
    if (!loan_type) return;
    QN.clearErrors(form);
    if (btn) QN.setLoading(btn, true, 'Calculating...');
    try {
        const r = await QN.api('POST', '/loans/emi-calculator', { loan_type, amount, tenure_months });
        document.querySelector('[data-testid="emi-value"]').textContent = money(r.emi);
        document.querySelector('[data-testid="emi-total-interest"]').textContent = money(r.total_interest);
        document.querySelector('[data-testid="emi-total-payable"]').textContent = money(r.total_payable);
        const pPct = (r.principal / r.total_payable) * 100;
        document.getElementById('split-p').style.width = pPct + '%';
        document.getElementById('split-i').style.width = (100 - pPct) + '%';
        document.getElementById('emi-result').classList.remove('hidden');
        document.getElementById('emi-placeholder').classList.add('hidden');
    } catch (err) {
        QN.showErrors(form, err);
    } finally {
        if (btn) QN.setLoading(btn, false);
    }
}
document.getElementById('calc-emi').addEventListener('click', (e) => calcEmi(e.currentTarget));

async function init() {
    const [r, acc] = await Promise.all([QN.api('GET', '/loans/rates'), QN.api('GET', '/accounts')]);
    rates = r.rates;
    document.getElementById('loan-products').innerHTML = Object.entries(rates).map(([t, rate]) => `
        <label class="radio-card" data-testid="loan-type-${t}">
            <input type="radio" name="loan_type" value="${t}">
            <span class="rc-icon">${icon(META[t]?.[0] || 'briefcase', 'ic ic-lg')}</span>
            <strong style="text-transform:capitalize">${t} loan</strong>
            <div class="rate">${rate}% <span class="muted small" style="font-weight:400">p.a.</span></div>
            <span class="rc-sub">${META[t]?.[1] || ''}</span>
        </label>`).join('');
    document.getElementById('loan-limits').textContent =
        `Eligible amount ${money(r.min_amount)} – ${money(r.max_amount)} · Tenure ${r.min_tenure_months}–${r.max_tenure_months} months`;
    document.getElementById('account_id').innerHTML = '<option value="">Select account</option>' +
        acc.data.filter(a => a.status === 'active').map(a => `<option value="${a.id}">${a.type[0].toUpperCase() + a.type.slice(1)} · ${maskAcc(a.account_number)}</option>`).join('');
    form.querySelectorAll('[name=loan_type]').forEach(el => el.addEventListener('change', () => {
        document.getElementById('loan-rate').value = rates[el.value] + '%';
        calcEmi();
    }));
    loadLoans();
}

async function loadLoans() {
    const body = document.getElementById('loans-body');
    const { data } = await QN.api('GET', '/loans');
    body.innerHTML = data.length ? data.map(l => `
        <tr data-testid="loan-row-${l.reference}">
            <td class="mono">${l.reference}<div class="hint" style="margin:0">${QN.date(l.created_at, false)}</div></td>
            <td style="text-transform:capitalize">${l.loan_type}</td>
            <td class="right">${money(l.amount)}<div class="hint" style="margin:0">${l.tenure_months} months @ ${l.interest_rate}%</div></td>
            <td class="right"><strong>${money(l.emi)}</strong></td>
            <td class="mono">${maskAcc(l.account_number)}</td>
            <td>${QN.badge(l.status, 'loan-status')}${l.remarks ? `<div class="hint" style="margin:2px 0 0">${esc(l.remarks)}</div>` : ''}</td>
        </tr>`).join('') : QN.emptyRow(6, 'No loan applications yet.', 'loans-empty');
}

QN.bindForm(form, 'POST', '/loans', () => {
    form.querySelector('[name=purpose]').value = '';
    loadLoans();
});
init();
</script>
@endpush
