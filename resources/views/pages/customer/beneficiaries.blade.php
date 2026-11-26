@extends('layouts.app')
@section('title', 'Payees')
@section('subtitle', 'Manage the people you send money to')

@section('content')
<div class="layout-main">
    <div class="card" style="margin:0">
        <div class="section-title">
            <h2>Saved payees <span class="muted" id="payee-count" data-testid="payee-count"></span></h2>
            <div class="input-prefix payee-search-wrap" style="max-width:240px">
                <span><svg class="ic ic-sm"><use href="#i-search"/></svg></span>
                <input type="search" id="payee-search" placeholder="Search payees" data-testid="payee-search">
            </div>
        </div>
        <div class="payee-grid" id="beneficiaries-body" data-testid="beneficiaries-table"></div>
    </div>

    <aside>
        <div class="card" style="margin:0 0 20px">
            <h2>{!! '<svg class="ic"><use href="#i-plus"/></svg>' !!} Add a payee</h2>
            <p class="muted small" style="margin-top:-4px">The payee must hold an active QA Nexus Bank account.</p>
            <form id="beneficiary-form" data-testid="beneficiary-form" novalidate>
                <div class="alert alert-error hidden" data-form-alert data-testid="beneficiary-error"></div>
                <div class="form-group">
                    <label for="b-name">Payee name</label>
                    <input type="text" id="b-name" name="name" placeholder="As per bank records" data-testid="beneficiary-name">
                    <div class="field-error" data-field="name" data-testid="beneficiary-name-error"></div>
                </div>
                <div class="form-group">
                    <label for="b-account">Account number</label>
                    <input type="text" id="b-account" name="account_number" maxlength="12" inputmode="numeric" placeholder="12-digit account number" data-testid="beneficiary-account-number">
                    <div class="field-error" data-field="account_number" data-testid="beneficiary-account-number-error"></div>
                </div>
                <div class="form-group">
                    <label for="b-nick">Nickname <span class="muted">(optional)</span></label>
                    <input type="text" id="b-nick" name="nickname" placeholder="e.g. Landlord" data-testid="beneficiary-nickname">
                    <div class="field-error" data-field="nickname" data-testid="beneficiary-nickname-error"></div>
                </div>
                <button type="submit" class="btn btn-primary btn-block" data-testid="beneficiary-submit">Add payee</button>
            </form>
        </div>
        <div class="tip-card">
            <svg class="ic ic-lg"><use href="#i-alert"/></svg>
            <div><strong>Beware of fraud</strong><div class="small">Only add payees you know personally. Never add a payee at someone's request over a call.</div></div>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script>
const { esc, initials, maskAcc, icon } = QN;
let payees = [];

function render() {
    const q = document.getElementById('payee-search').value.trim().toLowerCase();
    const list = payees.filter(b => !q || [b.name, b.nickname, b.account_number].join(' ').toLowerCase().includes(q));
    document.getElementById('payee-count').textContent = `(${payees.length})`;
    document.getElementById('beneficiaries-body').innerHTML = list.length ? list.map(b => `
        <div class="payee-card" data-testid="beneficiary-row-${b.account_number}">
            <div class="payee-head">
                <span class="avatar avatar-lg">${esc(initials(b.name))}</span>
                <div style="min-width:0">
                    <strong data-testid="beneficiary-row-name">${esc(b.name)}</strong>
                    <div class="muted small">${b.nickname ? esc(b.nickname) + ' · ' : ''}<span class="mono" title="${b.account_number}">${maskAcc(b.account_number)}</span></div>
                </div>
            </div>
            <div class="payee-actions">
                <a class="btn btn-primary btn-sm" href="/transfer?to=${b.account_number}" data-testid="pay-beneficiary-${b.account_number}">${icon('send', 'ic ic-sm')} Pay</a>
                <button class="btn btn-ghost btn-sm" data-delete="${b.id}" data-name="${esc(b.name)}" data-testid="delete-beneficiary-${b.account_number}">${icon('trash', 'ic ic-sm')} Remove</button>
            </div>
        </div>`).join('')
        : `<div class="empty-illustration" data-testid="beneficiaries-empty" style="grid-column:1/-1">${icon('users')}<div>${payees.length ? 'No payees match your search.' : 'No payees added yet.'}</div></div>`;
}

async function loadBeneficiaries() {
    document.getElementById('beneficiaries-body').innerHTML = '<div class="empty-illustration"><span class="loader"></span></div>';
    payees = (await QN.api('GET', '/beneficiaries')).data;
    render();
}

document.getElementById('payee-search').addEventListener('input', render);
document.getElementById('beneficiaries-body').addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-delete]');
    if (!btn) return;
    const { confirmed } = await QN.confirm({ title: 'Remove payee', message: `Remove ${btn.dataset.name} from your payees? You will need to add them again to send money.`, confirmText: 'Remove', danger: true });
    if (!confirmed) return;
    try {
        const res = await QN.api('DELETE', `/beneficiaries/${btn.dataset.delete}`);
        QN.toast(res.message);
        loadBeneficiaries();
    } catch (err) { QN.toast(err.message, 'error'); }
});

QN.bindForm('beneficiary-form', 'POST', '/beneficiaries', (res, form) => { form.reset(); loadBeneficiaries(); });
loadBeneficiaries();
</script>
@endpush
