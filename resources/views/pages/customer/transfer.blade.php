@extends('layouts.app')
@section('title', 'Fund Transfer')

@section('content')
    <div class="grid grid-4" data-testid="transfer-limits">
        <div class="stat"><div class="stat-label">Daily limit</div><div class="stat-value" data-testid="limit-daily">—</div></div>
        <div class="stat"><div class="stat-label">Used today</div><div class="stat-value" data-testid="limit-used">—</div></div>
        <div class="stat"><div class="stat-label">Remaining today</div><div class="stat-value" data-testid="limit-remaining">—</div></div>
        <div class="stat"><div class="stat-label">Max per transfer</div><div class="stat-value" data-testid="limit-per-txn">—</div></div>
    </div>

    <div class="grid grid-2" style="margin-top:20px">
        <div class="card">
            <h2>Transfer money</h2>
            <form id="transfer-form" data-testid="transfer-form" novalidate>
                <div class="alert alert-error hidden" data-form-alert data-testid="transfer-error"></div>
                <div class="form-group">
                    <label for="from_account_id">From account</label>
                    <select id="from_account_id" name="from_account_id" data-testid="transfer-from-account"></select>
                    <div class="field-error" data-field="from_account_id" data-testid="transfer-from-account-error"></div>
                </div>
                <div class="form-group">
                    <label for="to-mode">Transfer to</label>
                    <select id="to-mode" data-testid="transfer-to-mode">
                        <option value="beneficiary">Saved beneficiary</option>
                        <option value="own">My other account</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="to_account_number">To account</label>
                    <select id="to_account_number" name="to_account_number" data-testid="transfer-to-account"></select>
                    <div class="field-error" data-field="to_account_number" data-testid="transfer-to-account-error"></div>
                </div>
                <div class="form-group">
                    <label for="amount">Amount (₹)</label>
                    <input type="number" id="amount" name="amount" step="0.01" min="1" placeholder="0.00" data-testid="transfer-amount">
                    <div class="field-error" data-field="amount" data-testid="transfer-amount-error"></div>
                </div>
                <div class="form-group">
                    <label for="remarks">Remarks (optional)</label>
                    <input type="text" id="remarks" name="remarks" maxlength="100" data-testid="transfer-remarks">
                    <div class="field-error" data-field="remarks" data-testid="transfer-remarks-error"></div>
                </div>
                <button type="submit" class="btn btn-primary" data-testid="transfer-submit">Review &amp; transfer</button>
            </form>
        </div>

        <div class="card hidden" id="transfer-result" data-testid="transfer-result">
            <h2>✅ Transfer successful</h2>
            <dl class="kv result-box">
                <dt>Reference</dt><dd class="mono" data-testid="result-reference"></dd>
                <dt>Amount</dt><dd data-testid="result-amount"></dd>
                <dt>From</dt><dd class="mono" data-testid="result-from"></dd>
                <dt>To</dt><dd class="mono" data-testid="result-to"></dd>
                <dt>Balance after</dt><dd data-testid="result-balance"></dd>
            </dl>
        </div>
    </div>
@endsection

@push('scripts')
<script>
let accounts = [], beneficiaries = [];
const form = document.getElementById('transfer-form');
const fromSel = document.getElementById('from_account_id');
const toSel = document.getElementById('to_account_number');
const modeSel = document.getElementById('to-mode');

async function loadLimits() {
    const l = await QN.api('GET', '/transfers/limits');
    document.querySelector('[data-testid="limit-daily"]').textContent = QN.money(l.daily_limit);
    document.querySelector('[data-testid="limit-used"]').textContent = QN.money(l.used_today);
    document.querySelector('[data-testid="limit-remaining"]').textContent = QN.money(l.remaining_today);
    document.querySelector('[data-testid="limit-per-txn"]').textContent = QN.money(l.max_per_transaction);
}

function renderToOptions() {
    const fromNumber = accounts.find(a => String(a.id) === fromSel.value)?.account_number;
    const opts = modeSel.value === 'own'
        ? accounts.filter(a => a.account_number !== fromNumber).map(a => [a.account_number, `${a.account_number} (${a.type})`])
        : beneficiaries.map(b => [b.account_number, `${b.name} — ${b.account_number}`]);
    toSel.innerHTML = '<option value="">Select destination</option>' + opts.map(([v, l]) => `<option value="${v}">${QN.esc(l)}</option>`).join('');
}

async function init() {
    const [acc, ben] = await Promise.all([QN.api('GET', '/accounts'), QN.api('GET', '/beneficiaries')]);
    accounts = acc.data.filter(a => a.status === 'active');
    beneficiaries = ben.data;
    fromSel.innerHTML = '<option value="">Select account</option>' +
        accounts.map(a => `<option value="${a.id}">${a.account_number} (${a.type}) — ${QN.money(a.balance)}</option>`).join('');
    renderToOptions();
    loadLimits();
}
fromSel.addEventListener('change', renderToOptions);
modeSel.addEventListener('change', renderToOptions);

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    QN.clearErrors(form);
    const payload = QN.formData(form);
    const btn = form.querySelector('button[type=submit]');

    // Client-side checks (server validates again).
    if (!payload.from_account_id || !payload.to_account_number || !payload.amount) {
        QN.showErrors(form, { data: { errors: Object.fromEntries(
            [['from_account_id', 'Select a source account.'], ['to_account_number', 'Select a destination account.'], ['amount', 'Enter an amount.']]
                .filter(([k]) => !payload[k]).map(([k, m]) => [k, [m]])) } });
        return;
    }

    const { confirmed } = await QN.confirm({
        title: 'Confirm transfer',
        message: `Transfer ${QN.money(payload.amount)} to account ${payload.to_account_number}?`,
        confirmText: 'Transfer now',
    });
    if (!confirmed) return;

    QN.setLoading(btn, true, 'Processing...');
    try {
        const res = await QN.api('POST', '/transfers', { ...payload, from_account_id: Number(payload.from_account_id) });
        const t = res.transfer;
        document.querySelector('[data-testid="result-reference"]').textContent = t.reference;
        document.querySelector('[data-testid="result-amount"]').textContent = QN.money(t.amount);
        document.querySelector('[data-testid="result-from"]').textContent = t.from_account;
        document.querySelector('[data-testid="result-to"]').textContent = t.to_account;
        document.querySelector('[data-testid="result-balance"]').textContent = QN.money(t.balance_after);
        document.getElementById('transfer-result').classList.remove('hidden');
        QN.toast(res.message);
        form.reset();
        init();
    } catch (err) {
        QN.showErrors(form, err);
    } finally {
        QN.setLoading(btn, false);
    }
});

init();
</script>
@endpush
