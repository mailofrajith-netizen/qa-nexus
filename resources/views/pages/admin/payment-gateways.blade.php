@extends('layouts.app')
@section('title', 'Payment Gateways')

@section('content')
    <div class="alert alert-info" data-testid="sandbox-notice">Sandbox configuration — these gateways are simulated. No real payment provider is contacted.</div>

    <div class="card">
        <div class="card-header">
            <h2>Gateways</h2>
            <button class="btn btn-primary btn-sm" id="new-gateway" data-testid="new-gateway">+ Add gateway</button>
        </div>

        <form id="gateway-form" class="hidden" data-testid="gateway-form" novalidate style="margin-bottom:20px">
            <h3 id="gateway-form-title" data-testid="gateway-form-title">New gateway</h3>
            <div class="alert alert-error hidden" data-form-alert data-testid="gateway-error"></div>
            <input type="hidden" name="id">
            <div class="form-row">
                <div class="form-group"><label for="g-name">Name</label><input type="text" id="g-name" name="name" data-testid="gateway-name"><div class="field-error" data-field="name" data-testid="gateway-name-error"></div></div>
                <div class="form-group"><label for="g-code">Code</label><input type="text" id="g-code" name="code" placeholder="NEXUSPAY" data-testid="gateway-code"><div class="field-error" data-field="code" data-testid="gateway-code-error"></div></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="g-fee">Fee %</label><input type="number" step="0.01" id="g-fee" name="fee_percent" data-testid="gateway-fee"><div class="field-error" data-field="fee_percent" data-testid="gateway-fee-error"></div></div>
                <div class="form-group"><label for="g-desc">Description</label><input type="text" id="g-desc" name="description" data-testid="gateway-description"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="g-key">API key (sandbox)</label><input type="text" id="g-key" name="api_key" data-testid="gateway-api-key"></div>
                <div class="form-group"><label for="g-secret">API secret (leave blank to keep)</label><input type="password" id="g-secret" name="api_secret" data-testid="gateway-api-secret"></div>
            </div>
            <label class="checkbox"><input type="checkbox" name="is_active" value="1" checked data-testid="gateway-active"> Active</label>
            <div class="btn-group">
                <button type="submit" class="btn btn-primary" data-testid="gateway-save">Save gateway</button>
                <button type="button" class="btn btn-ghost" id="gateway-cancel" data-testid="gateway-cancel">Cancel</button>
            </div>
        </form>

        <div class="table-wrap">
            <table data-testid="gateways-table">
                <thead><tr><th>Name</th><th>Code</th><th class="right">Fee</th><th>API key</th><th>Test cards</th><th>Status</th><th></th></tr></thead>
                <tbody id="gateways-body"></tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
const form = document.getElementById('gateway-form');
let gateways = [];

async function load() {
    const body = document.getElementById('gateways-body');
    body.innerHTML = QN.loadingRow(7);
    gateways = (await QN.api('GET', '/admin/payment-gateways')).data;
    body.innerHTML = gateways.length ? gateways.map(g => `
        <tr data-testid="gateway-row-${g.code}">
            <td><strong>${QN.esc(g.name)}</strong><div class="hint" style="margin:0">${QN.esc(g.description || '')}</div></td>
            <td class="mono">${g.code}</td>
            <td class="right">${g.fee_percent}%</td>
            <td class="mono">${QN.esc(g.api_key || '—')}<div class="hint" style="margin:0">${QN.esc(g.api_secret_masked || '')}</div></td>
            <td>${g.test_cards_count}</td>
            <td>${QN.badge(g.is_active ? 'active' : 'inactive', 'gateway-row-status')}</td>
            <td class="right"><div class="btn-group">
                <button class="btn btn-ghost btn-sm" data-edit="${g.id}" data-testid="edit-gateway-${g.code}">Edit</button>
                <button class="btn btn-ghost btn-sm" data-toggle="${g.id}" data-testid="toggle-gateway-${g.code}">${g.is_active ? 'Disable' : 'Enable'}</button>
            </div></td>
        </tr>`).join('') : QN.emptyRow(7, 'No gateways configured.', 'gateways-empty');
}

function openForm(g) {
    form.reset();
    QN.clearErrors(form);
    form.id.value = g?.id || '';
    document.getElementById('gateway-form-title').textContent = g ? `Edit ${g.name}` : 'New gateway';
    if (g) {
        form.name.value = g.name; form.code.value = g.code; form.fee_percent.value = g.fee_percent;
        form.description.value = g.description || ''; form.api_key.value = g.api_key || ''; form.is_active.checked = g.is_active;
    }
    form.classList.remove('hidden');
    form.name.focus();
}

document.getElementById('new-gateway').onclick = () => openForm(null);
document.getElementById('gateway-cancel').onclick = () => form.classList.add('hidden');

document.getElementById('gateways-body').addEventListener('click', async (e) => {
    const edit = e.target.closest('[data-edit]');
    if (edit) return openForm(gateways.find(g => g.id == edit.dataset.edit));
    const tog = e.target.closest('[data-toggle]');
    if (!tog) return;
    const g = gateways.find(x => x.id == tog.dataset.toggle);
    const { confirmed } = await QN.confirm({ title: `${g.is_active ? 'Disable' : 'Enable'} ${g.name}?`, message: g.is_active ? 'Customers will not be able to pay with this gateway.' : 'Customers will be able to pay with this gateway.', danger: g.is_active });
    if (!confirmed) return;
    try {
        const res = await QN.api('PATCH', `/admin/payment-gateways/${g.id}`, { is_active: !g.is_active });
        QN.toast(res.message); load();
    } catch (err) { QN.toast(err.message, 'error'); }
});

QN.bindForm(form, () => form.id.value ? 'PATCH' : 'POST',
    () => form.id.value ? `/admin/payment-gateways/${form.id.value}` : '/admin/payment-gateways',
    () => { form.classList.add('hidden'); load(); },
    () => {
        const d = QN.formData(form);
        d.is_active = form.is_active.checked;
        d.code = (d.code || '').toUpperCase();
        if (!d.api_secret) d.api_secret = null;
        delete d.id;
        return d;
    });
load();
</script>
@endpush
