@extends('layouts.app')
@section('title', 'Teller — Cash Counter')

@section('content')
    <div class="grid grid-2">
        <div class="card">
            <h2>1. Find account</h2>
            <form id="lookup-form" class="filters" data-testid="teller-lookup-form" novalidate>
                <div class="form-group" style="flex:1">
                    <label for="lookup-number">Account number</label>
                    <input type="text" id="lookup-number" maxlength="12" inputmode="numeric" data-testid="teller-lookup-number">
                </div>
                <button type="submit" class="btn btn-primary" data-testid="teller-lookup-submit">Look up</button>
            </form>
            <div class="alert alert-error hidden" id="lookup-error" data-testid="teller-lookup-error"></div>
            <div class="result-box hidden" id="lookup-result" data-testid="teller-lookup-result">
                <dl class="kv">
                    <dt>Holder</dt><dd data-testid="teller-holder"></dd>
                    <dt>Type</dt><dd data-testid="teller-type" style="text-transform:capitalize"></dd>
                    <dt>Status</dt><dd data-testid="teller-status"></dd>
                    <dt>Balance</dt><dd data-testid="teller-balance"></dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <h2>2. Cash transaction</h2>
            <form id="teller-form" data-testid="teller-form" novalidate>
                <div class="alert alert-error hidden" data-form-alert data-testid="teller-error"></div>
                <div class="form-group">
                    <label for="operation">Operation</label>
                    <select id="operation" data-testid="teller-operation">
                        <option value="deposit">Deposit</option>
                        <option value="withdraw">Withdrawal</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="t-account">Account number</label>
                    <input type="text" id="t-account" name="account_number" maxlength="12" data-testid="teller-account-number">
                    <div class="field-error" data-field="account_number" data-testid="teller-account-number-error"></div>
                </div>
                <div class="form-group">
                    <label for="t-amount">Amount (₹)</label>
                    <input type="number" id="t-amount" name="amount" step="0.01" data-testid="teller-amount">
                    <div class="field-error" data-field="amount" data-testid="teller-amount-error"></div>
                </div>
                <div class="form-group">
                    <label for="t-remarks">Remarks</label>
                    <input type="text" id="t-remarks" name="remarks" data-testid="teller-remarks">
                </div>
                <button type="submit" class="btn btn-primary" data-testid="teller-submit">Submit</button>
            </form>
            <div class="alert alert-success hidden" id="teller-success" data-testid="teller-success" style="margin-top:14px"></div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
async function lookup(number) {
    const err = document.getElementById('lookup-error');
    const box = document.getElementById('lookup-result');
    err.classList.add('hidden'); box.classList.add('hidden');
    try {
        const { account: a } = await QN.api('GET', `/officer/teller/accounts/${encodeURIComponent(number)}`);
        document.querySelector('[data-testid="teller-holder"]').textContent = `${a.owner.name} (${a.owner.email})`;
        document.querySelector('[data-testid="teller-type"]').textContent = a.type;
        document.querySelector('[data-testid="teller-status"]').innerHTML = QN.badge(a.status);
        document.querySelector('[data-testid="teller-balance"]').textContent = QN.money(a.balance);
        box.classList.remove('hidden');
        document.getElementById('t-account').value = a.account_number;
    } catch (e) {
        err.textContent = e.message; err.classList.remove('hidden');
    }
}
document.getElementById('lookup-form').addEventListener('submit', (e) => {
    e.preventDefault();
    lookup(document.getElementById('lookup-number').value.trim());
});

QN.bindForm('teller-form', 'POST', () => `/officer/teller/${document.getElementById('operation').value}`, (res, form) => {
    const t = res.transaction;
    const ok = document.getElementById('teller-success');
    ok.innerHTML = `${QN.esc(res.message)} Ref: <strong class="mono" data-testid="teller-reference">${t.reference}</strong> · New balance: <strong data-testid="teller-new-balance">${QN.money(t.balance_after)}</strong>`;
    ok.classList.remove('hidden');
    const acc = form.account_number.value;
    form.amount.value = ''; form.remarks.value = '';
    lookup(acc);
});
</script>
@endpush
