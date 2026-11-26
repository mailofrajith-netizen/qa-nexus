@extends('layouts.app')
@section('title', 'Beneficiaries')

@section('content')
    <div class="grid grid-2">
        <div class="card">
            <h2>Add beneficiary</h2>
            <p class="muted">Beneficiary must hold an active QA Nexus Bank account.</p>
            <form id="beneficiary-form" data-testid="beneficiary-form" novalidate>
                <div class="alert alert-error hidden" data-form-alert data-testid="beneficiary-error"></div>
                <div class="form-group">
                    <label for="b-name">Beneficiary name</label>
                    <input type="text" id="b-name" name="name" data-testid="beneficiary-name">
                    <div class="field-error" data-field="name" data-testid="beneficiary-name-error"></div>
                </div>
                <div class="form-group">
                    <label for="b-account">Account number</label>
                    <input type="text" id="b-account" name="account_number" maxlength="12" inputmode="numeric" data-testid="beneficiary-account-number">
                    <div class="field-error" data-field="account_number" data-testid="beneficiary-account-number-error"></div>
                </div>
                <div class="form-group">
                    <label for="b-nick">Nickname (optional)</label>
                    <input type="text" id="b-nick" name="nickname" data-testid="beneficiary-nickname">
                    <div class="field-error" data-field="nickname" data-testid="beneficiary-nickname-error"></div>
                </div>
                <button type="submit" class="btn btn-primary" data-testid="beneficiary-submit">Add beneficiary</button>
            </form>
        </div>

        <div class="card">
            <h2>Saved beneficiaries</h2>
            <div class="table-wrap">
                <table data-testid="beneficiaries-table">
                    <thead><tr><th>Name</th><th>Account</th><th></th></tr></thead>
                    <tbody id="beneficiaries-body"></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
async function loadBeneficiaries() {
    const body = document.getElementById('beneficiaries-body');
    body.innerHTML = QN.loadingRow(3);
    const { data } = await QN.api('GET', '/beneficiaries');
    body.innerHTML = data.length ? data.map(b => `
        <tr data-testid="beneficiary-row-${b.account_number}">
            <td><strong data-testid="beneficiary-row-name">${QN.esc(b.name)}</strong>${b.nickname ? `<div class="hint" style="margin:0">${QN.esc(b.nickname)}</div>` : ''}</td>
            <td class="mono">${b.account_number}</td>
            <td class="right"><button class="btn btn-ghost btn-sm" data-delete="${b.id}" data-name="${QN.esc(b.name)}" data-testid="delete-beneficiary-${b.account_number}">Delete</button></td>
        </tr>`).join('') : QN.emptyRow(3, 'No beneficiaries added yet.', 'beneficiaries-empty');
}

document.getElementById('beneficiaries-body').addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-delete]');
    if (!btn) return;
    const { confirmed } = await QN.confirm({ title: 'Delete beneficiary', message: `Remove ${btn.dataset.name} from your beneficiaries?`, confirmText: 'Delete', danger: true });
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
