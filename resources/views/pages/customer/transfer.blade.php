@extends('layouts.app')
@section('title', 'Fund Transfer')
@section('subtitle', 'Send money instantly to your payees or between your own accounts')

@section('content')
<div class="layout-main">
    <div class="card" style="margin:0">
        <div class="stepper" data-testid="transfer-stepper">
            <div class="st active" data-step="1" data-testid="step-details"><b>1</b> Details</div>
            <div class="st" data-step="2" data-testid="step-review"><b>2</b> Review</div>
            <div class="st" data-step="3" data-testid="step-done"><b>3</b> Done</div>
        </div>

        {{-- STEP 1: details --}}
        <form id="transfer-form" data-testid="transfer-form" novalidate>
            <div class="alert alert-error hidden" data-form-alert data-testid="transfer-error"></div>

            <div class="form-group">
                <label for="from_account_id">Pay from</label>
                <select id="from_account_id" name="from_account_id" data-testid="transfer-from-account"></select>
                <div class="field-error" data-field="from_account_id" data-testid="transfer-from-account-error"></div>
            </div>

            <div class="form-group">
                <label>Transfer to</label>
                <div class="radio-cards" data-testid="transfer-to-mode">
                    <label class="radio-card" data-testid="mode-beneficiary">
                        <input type="radio" name="to_mode" value="beneficiary" checked>
                        <strong>{!! '<svg class="ic ic-sm"><use href="#i-users"/></svg>' !!} Saved payee</strong>
                        <span class="rc-sub">Another QA Nexus customer</span>
                    </label>
                    <label class="radio-card" data-testid="mode-own">
                        <input type="radio" name="to_mode" value="own">
                        <strong>{!! '<svg class="ic ic-sm"><use href="#i-repeat"/></svg>' !!} My accounts</strong>
                        <span class="rc-sub">Move money between your accounts</span>
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label for="to_account_number">Payee / account</label>
                <select id="to_account_number" name="to_account_number" data-testid="transfer-to-account"></select>
                <div class="field-error" data-field="to_account_number" data-testid="transfer-to-account-error"></div>
                <div class="hint" style="margin-top:6px"><a href="/beneficiaries" data-testid="add-payee-link">+ Add a new payee</a></div>
            </div>

            <div class="form-group">
                <label for="amount">Amount</label>
                <div class="input-prefix input-amount">
                    <span>₹</span>
                    <input type="number" id="amount" name="amount" step="0.01" min="1" placeholder="0.00" data-testid="transfer-amount">
                </div>
                <div class="field-error" data-field="amount" data-testid="transfer-amount-error"></div>
                <div class="chips" style="margin-top:10px" data-testid="quick-amounts">
                    @foreach ([500, 1000, 5000, 10000] as $amt)
                        <button type="button" class="chip" data-amount="{{ $amt }}" data-testid="quick-amount-{{ $amt }}">₹{{ number_format($amt) }}</button>
                    @endforeach
                </div>
            </div>

            <div class="form-group">
                <label for="remarks">Remarks <span class="muted">(optional)</span></label>
                <input type="text" id="remarks" name="remarks" maxlength="100" placeholder="e.g. Rent for December" data-testid="transfer-remarks">
                <div class="field-error" data-field="remarks" data-testid="transfer-remarks-error"></div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block" data-testid="transfer-submit">Continue</button>
        </form>

        {{-- STEP 2: review --}}
        <div id="review-step" class="hidden" data-testid="transfer-review">
            <div class="review-amount">
                <div class="muted">You are sending</div>
                <div class="v" data-testid="review-amount">—</div>
            </div>
            <dl class="review-list">
                <dt>From</dt><dd data-testid="review-from">—</dd>
                <dt>To</dt><dd data-testid="review-to">—</dd>
                <dt>Remarks</dt><dd data-testid="review-remarks">—</dd>
                <dt>Charges</dt><dd>₹0.00 (free)</dd>
            </dl>
            <div class="alert alert-error hidden" id="review-error" data-testid="transfer-review-error" style="margin-top:16px"></div>
            <div class="btn-group" style="margin-top:20px">
                <button type="button" class="btn btn-ghost btn-lg" id="review-back" data-testid="transfer-back"><svg class="ic"><use href="#i-arrow-left"/></svg> Edit</button>
                <button type="button" class="btn btn-primary btn-lg" id="review-confirm" data-testid="transfer-confirm" style="flex:1"><svg class="ic"><use href="#i-lock"/></svg> Confirm &amp; transfer</button>
            </div>
        </div>

        {{-- STEP 3: receipt --}}
        <div id="transfer-result" class="hidden receipt" data-testid="transfer-result">
            <div class="receipt-check"><svg class="ic"><use href="#i-check"/></svg></div>
            <h2 style="margin:0">Transfer successful</h2>
            <div class="amount" data-testid="result-amount">—</div>
            <dl class="review-list">
                <dt>Reference no.</dt><dd class="mono" data-testid="result-reference"></dd>
                <dt>From</dt><dd class="mono" data-testid="result-from"></dd>
                <dt>To</dt><dd class="mono" data-testid="result-to"></dd>
                <dt>Date &amp; time</dt><dd data-testid="result-date"></dd>
                <dt>Balance after</dt><dd data-testid="result-balance"></dd>
            </dl>
            <div class="btn-group" style="justify-content:center">
                <button type="button" class="btn btn-ghost" onclick="window.print()" data-testid="print-receipt"><svg class="ic"><use href="#i-printer"/></svg> Print receipt</button>
                <a href="#" target="_blank" rel="noopener" class="btn btn-ghost" id="open-receipt" data-testid="open-receipt"><svg class="ic"><use href="#i-file"/></svg> Open receipt (new tab)</a>
                <button type="button" class="btn btn-primary" id="new-transfer" data-testid="transfer-new">Make another transfer</button>
            </div>
        </div>
    </div>

    <aside>
        <div class="card" style="margin:0 0 20px" data-testid="transfer-limits">
            <h2>Your limits today</h2>
            <div class="progress" style="margin:12px 0 8px"><i id="limit-progress" style="width:0"></i></div>
            <div class="summary-row"><span class="muted">Daily limit</span><strong data-testid="limit-daily">—</strong></div>
            <div class="summary-row"><span class="muted">Used today</span><strong data-testid="limit-used">—</strong></div>
            <div class="summary-row"><span class="muted">Remaining</span><strong data-testid="limit-remaining">—</strong></div>
            <div class="summary-row"><span class="muted">Max per transfer</span><strong data-testid="limit-per-txn">—</strong></div>
            <a href="/plans" class="btn btn-ghost btn-block btn-sm" style="margin-top:10px" data-testid="increase-limit">Increase limit with Premium</a>
        </div>
        <div class="tip-card">
            <svg class="ic ic-lg"><use href="#i-shield"/></svg>
            <div><strong>Pay safely</strong><div class="small">Double-check the payee name and account number before confirming. Transfers cannot be reversed.</div></div>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script>
const { money, esc, maskAcc } = QN;
const params = new URLSearchParams(location.search);
let accounts = [], beneficiaries = [], pending = null;
const form = document.getElementById('transfer-form');
const fromSel = document.getElementById('from_account_id');
const toSel = document.getElementById('to_account_number');
const mode = () => form.querySelector('[name=to_mode]:checked').value;

function setStep(n) {
    document.querySelectorAll('.stepper .st').forEach(s => {
        const i = Number(s.dataset.step);
        s.classList.toggle('active', i === n);
        s.classList.toggle('done', i < n);
    });
    form.classList.toggle('hidden', n !== 1);
    document.getElementById('review-step').classList.toggle('hidden', n !== 2);
    document.getElementById('transfer-result').classList.toggle('hidden', n !== 3);
}

async function loadLimits() {
    const l = await QN.api('GET', '/transfers/limits');
    document.querySelector('[data-testid="limit-daily"]').textContent = money(l.daily_limit);
    document.querySelector('[data-testid="limit-used"]').textContent = money(l.used_today);
    document.querySelector('[data-testid="limit-remaining"]').textContent = money(l.remaining_today);
    document.querySelector('[data-testid="limit-per-txn"]').textContent = money(l.max_per_transaction);
    document.getElementById('limit-progress').style.width = Math.min(100, l.used_today / l.daily_limit * 100) + '%';
}

function renderToOptions() {
    const fromNumber = accounts.find(a => String(a.id) === fromSel.value)?.account_number;
    const opts = mode() === 'own'
        ? accounts.filter(a => a.account_number !== fromNumber).map(a => [a.account_number, `${a.type[0].toUpperCase() + a.type.slice(1)} — ${a.account_number}`])
        : beneficiaries.map(b => [b.account_number, `${b.name}${b.nickname ? ' (' + b.nickname + ')' : ''} — ${b.account_number}`]);
    const keep = toSel.value || params.get('to');
    toSel.innerHTML = `<option value="">${opts.length ? 'Select ' + (mode() === 'own' ? 'account' : 'payee') : 'No ' + (mode() === 'own' ? 'other accounts' : 'payees') + ' available'}</option>` +
        opts.map(([v, l]) => `<option value="${v}">${esc(l)}</option>`).join('');
    if (keep && opts.some(([v]) => v === keep)) toSel.value = keep;
}

async function init() {
    const [acc, ben] = await Promise.all([QN.api('GET', '/accounts'), QN.api('GET', '/beneficiaries')]);
    accounts = acc.data.filter(a => a.status === 'active');
    beneficiaries = ben.data;
    fromSel.innerHTML = '<option value="">Select account</option>' +
        accounts.map(a => `<option value="${a.id}">${a.type[0].toUpperCase() + a.type.slice(1)} · ${maskAcc(a.account_number)} — Bal ${money(a.balance)}</option>`).join('');
    if (params.get('from') && accounts.some(a => String(a.id) === params.get('from'))) fromSel.value = params.get('from');
    else if (accounts.length === 1) fromSel.value = accounts[0].id;
    renderToOptions();
    loadLimits();
}

fromSel.addEventListener('change', renderToOptions);
form.querySelectorAll('[name=to_mode]').forEach(r => r.addEventListener('change', () => { toSel.value = ''; renderToOptions(); }));
document.querySelectorAll('[data-amount]').forEach(c => c.addEventListener('click', () => {
    document.getElementById('amount').value = c.dataset.amount;
    document.querySelectorAll('[data-amount]').forEach(x => x.classList.toggle('active', x === c));
}));

// Step 1 -> 2 (client-side checks only; the server validates on confirm)
form.addEventListener('submit', (e) => {
    e.preventDefault();
    QN.clearErrors(form);
    const p = QN.formData(form);
    const errors = {};
    if (!p.from_account_id) errors.from_account_id = ['Select the account to pay from.'];
    if (!p.to_account_number) errors.to_account_number = ['Select a payee or account.'];
    if (!p.amount) errors.amount = ['Enter an amount.'];
    else if (Number(p.amount) <= 0) errors.amount = ['Amount must be greater than zero.'];
    if (Object.keys(errors).length) return QN.showErrors(form, { data: { errors } });

    const from = accounts.find(a => String(a.id) === p.from_account_id);
    pending = { from_account_id: Number(p.from_account_id), to_account_number: p.to_account_number, amount: p.amount, remarks: p.remarks };
    document.querySelector('[data-testid="review-amount"]').textContent = money(p.amount);
    document.querySelector('[data-testid="review-from"]').textContent = `${from.type} · ${from.account_number}`;
    document.querySelector('[data-testid="review-to"]').textContent = toSel.options[toSel.selectedIndex].text;
    document.querySelector('[data-testid="review-remarks"]').textContent = p.remarks || '—';
    document.getElementById('review-error').classList.add('hidden');
    setStep(2);
});

document.getElementById('review-back').onclick = () => setStep(1);

// Step 2 -> 3
document.getElementById('review-confirm').addEventListener('click', async (e) => {
    const btn = e.currentTarget;
    QN.setLoading(btn, true, 'Processing...');
    try {
        const res = await QN.api('POST', '/transfers', pending);
        const t = res.transfer;
        document.querySelector('[data-testid="result-amount"]').textContent = money(t.amount);
        document.querySelector('[data-testid="result-reference"]').textContent = t.reference;
        document.querySelector('[data-testid="result-from"]').textContent = t.from_account;
        document.querySelector('[data-testid="result-to"]').textContent = t.to_account;
        document.querySelector('[data-testid="result-date"]').textContent = QN.date(t.created_at);
        document.querySelector('[data-testid="result-balance"]').textContent = money(t.balance_after);
        document.getElementById('open-receipt').href = `/receipts/${encodeURIComponent(t.reference)}`;
        setStep(3);
        QN.toast(res.message);
        loadLimits();
    } catch (err) {
        if (err.data?.errors) { setStep(1); QN.showErrors(form, err); }
        else {
            const box = document.getElementById('review-error');
            box.textContent = err.data?.message || err.message;
            box.dataset.errorCode = err.data?.error_code || '';
            box.classList.remove('hidden');
        }
    } finally {
        QN.setLoading(btn, false);
    }
});

document.getElementById('new-transfer').onclick = () => {
    form.reset(); pending = null;
    document.querySelectorAll('[data-amount]').forEach(x => x.classList.remove('active'));
    setStep(1); init();
};

init();
</script>
@endpush
