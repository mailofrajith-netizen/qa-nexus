@extends('layouts.app')
@section('title', 'Premium Plans')

@section('content')
    <div class="card">
        <div class="card-header">
            <h2>Plans</h2>
            <button class="btn btn-primary btn-sm" id="new-plan" data-testid="new-plan">+ Add plan</button>
        </div>

        <form id="plan-form" class="hidden" data-testid="plan-form" novalidate style="margin-bottom:20px">
            <h3 id="plan-form-title" data-testid="plan-form-title">New plan</h3>
            <div class="alert alert-error hidden" data-form-alert data-testid="plan-error"></div>
            <input type="hidden" name="id">
            <div class="form-row">
                <div class="form-group"><label for="pl-name">Name</label><input type="text" id="pl-name" name="name" data-testid="plan-name-input"><div class="field-error" data-field="name" data-testid="plan-name-input-error"></div></div>
                <div class="form-group"><label for="pl-code">Code</label><input type="text" id="pl-code" name="code" placeholder="PREMIUM_MONTHLY" data-testid="plan-code-input"><div class="field-error" data-field="code" data-testid="plan-code-input-error"></div></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="pl-price">Price (₹)</label><input type="number" step="0.01" id="pl-price" name="price" data-testid="plan-price-input"><div class="field-error" data-field="price" data-testid="plan-price-input-error"></div></div>
                <div class="form-group"><label for="pl-days">Duration (days)</label><input type="number" id="pl-days" name="duration_days" data-testid="plan-days-input"><div class="field-error" data-field="duration_days" data-testid="plan-days-input-error"></div></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="pl-limit">Daily transfer limit (₹)</label><input type="number" id="pl-limit" name="daily_transfer_limit" data-testid="plan-limit-input"><div class="field-error" data-field="daily_transfer_limit" data-testid="plan-limit-input-error"></div></div>
                <div class="form-group"><label for="pl-desc">Description</label><input type="text" id="pl-desc" name="description" data-testid="plan-description-input"></div>
            </div>
            <div class="form-group"><label for="pl-features">Features (one per line)</label><textarea id="pl-features" name="features" rows="3" data-testid="plan-features-input"></textarea></div>
            <label class="checkbox"><input type="checkbox" name="statement_download" value="1" checked data-testid="plan-statement-input"> Includes CSV statement download</label>
            <label class="checkbox"><input type="checkbox" name="is_active" value="1" checked data-testid="plan-active-input"> Active (visible to customers)</label>
            <div class="btn-group">
                <button type="submit" class="btn btn-primary" data-testid="plan-save">Save plan</button>
                <button type="button" class="btn btn-ghost" id="plan-cancel" data-testid="plan-cancel">Cancel</button>
            </div>
        </form>

        <div class="table-wrap">
            <table data-testid="plans-table">
                <thead><tr><th>Name</th><th>Code</th><th class="right">Price</th><th>Duration</th><th class="right">Daily limit</th><th>Statements</th><th>Status</th><th></th></tr></thead>
                <tbody id="plans-body"></tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
const form = document.getElementById('plan-form');
let plans = [];

async function load() {
    const body = document.getElementById('plans-body');
    body.innerHTML = QN.loadingRow(8);
    plans = (await QN.api('GET', '/admin/plans')).data;
    body.innerHTML = plans.length ? plans.map(p => `
        <tr data-testid="plan-row-${p.code}">
            <td><strong>${QN.esc(p.name)}</strong></td>
            <td class="mono">${p.code}</td>
            <td class="right">${QN.money(p.price)}</td>
            <td>${p.duration_days} days</td>
            <td class="right">${QN.money(p.daily_transfer_limit)}</td>
            <td>${p.statement_download ? 'Yes' : 'No'}</td>
            <td>${QN.badge(p.is_active ? 'active' : 'inactive', 'plan-row-status')}</td>
            <td class="right"><button class="btn btn-ghost btn-sm" data-edit="${p.id}" data-testid="edit-plan-${p.code}">Edit</button></td>
        </tr>`).join('') : QN.emptyRow(8, 'No plans configured.', 'plans-empty');
}

function openForm(p) {
    form.reset(); QN.clearErrors(form);
    form.id.value = p?.id || '';
    document.getElementById('plan-form-title').textContent = p ? `Edit ${p.name}` : 'New plan';
    if (p) {
        ['name', 'code', 'price', 'duration_days', 'daily_transfer_limit'].forEach(k => form[k].value = p[k]);
        form.description.value = p.description || '';
        form.features.value = (p.features || []).join('\n');
        form.statement_download.checked = p.statement_download;
        form.is_active.checked = p.is_active;
    }
    form.classList.remove('hidden');
}

document.getElementById('new-plan').onclick = () => openForm(null);
document.getElementById('plan-cancel').onclick = () => form.classList.add('hidden');
document.getElementById('plans-body').addEventListener('click', (e) => {
    const b = e.target.closest('[data-edit]');
    if (b) openForm(plans.find(p => p.id == b.dataset.edit));
});

QN.bindForm(form, () => form.id.value ? 'PATCH' : 'POST',
    () => form.id.value ? `/admin/plans/${form.id.value}` : '/admin/plans',
    () => { form.classList.add('hidden'); load(); },
    () => {
        const d = QN.formData(form);
        d.code = (d.code || '').toUpperCase();
        d.features = (d.features || '').split('\n').map(s => s.trim()).filter(Boolean);
        d.statement_download = form.statement_download.checked;
        d.is_active = form.is_active.checked;
        delete d.id;
        return d;
    });
load();
</script>
@endpush
