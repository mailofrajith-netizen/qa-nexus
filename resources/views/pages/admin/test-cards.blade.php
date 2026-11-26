@extends('layouts.app')
@section('title', 'Test Cards')

@section('content')
    <div class="alert alert-info" data-testid="sandbox-notice">
        Only cards listed here can complete a payment, and only when the paying customer owns the linked account.
        Behaviour <strong>always_decline</strong> simulates an issuer decline.
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Test cards</h2>
            <button class="btn btn-primary btn-sm" id="new-card" data-testid="new-card">+ Add test card</button>
        </div>

        <form id="card-form" class="hidden" data-testid="card-form" novalidate style="margin-bottom:20px">
            <h3 id="card-form-title" data-testid="card-form-title">New test card</h3>
            <div class="alert alert-error hidden" data-form-alert data-testid="card-error"></div>
            <input type="hidden" name="id">
            <div class="form-row">
                <div class="form-group">
                    <label for="c-gw">Gateway</label>
                    <select id="c-gw" name="payment_gateway_id" data-testid="card-gateway"></select>
                    <div class="field-error" data-field="payment_gateway_id" data-testid="card-gateway-error"></div>
                </div>
                <div class="form-group">
                    <label for="c-number">Card number</label>
                    <input type="text" id="c-number" name="card_number" maxlength="19" data-testid="card-number-input">
                    <div class="field-error" data-field="card_number" data-testid="card-number-input-error"></div>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="c-holder">Holder name</label><input type="text" id="c-holder" name="holder_name" data-testid="card-holder-input"><div class="field-error" data-field="holder_name" data-testid="card-holder-input-error"></div></div>
                <div class="form-group"><label for="c-acc">Linked account number</label><input type="text" id="c-acc" name="account_number" maxlength="12" data-testid="card-account-input"><div class="field-error" data-field="account_number" data-testid="card-account-input-error"></div></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="c-mm">Expiry month</label><input type="number" id="c-mm" name="expiry_month" min="1" max="12" data-testid="card-mm-input"><div class="field-error" data-field="expiry_month" data-testid="card-mm-input-error"></div></div>
                <div class="form-group"><label for="c-yy">Expiry year</label><input type="number" id="c-yy" name="expiry_year" data-testid="card-yy-input"><div class="field-error" data-field="expiry_year" data-testid="card-yy-input-error"></div></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="c-cvv">CVV</label><input type="text" id="c-cvv" name="cvv" maxlength="4" data-testid="card-cvv-input"><div class="field-error" data-field="cvv" data-testid="card-cvv-input-error"></div></div>
                <div class="form-group">
                    <label for="c-behavior">Behaviour</label>
                    <select id="c-behavior" name="behavior" data-testid="card-behavior">
                        <option value="normal">normal</option><option value="always_decline">always_decline</option>
                    </select>
                </div>
            </div>
            <label class="checkbox"><input type="checkbox" name="is_active" value="1" checked data-testid="card-active"> Active</label>
            <div class="btn-group">
                <button type="submit" class="btn btn-primary" data-testid="card-save">Save card</button>
                <button type="button" class="btn btn-ghost" id="card-cancel" data-testid="card-cancel">Cancel</button>
            </div>
        </form>

        <form id="card-filters" class="filters" data-testid="cards-filters">
            <div class="form-group"><label for="f-gw">Gateway</label><select id="f-gw" name="gateway_id" data-testid="cards-gateway-filter"><option value="">All</option></select></div>
            <div class="form-group"><label for="f-search">Search</label><input type="search" id="f-search" name="search" placeholder="Number or holder" data-testid="cards-search"></div>
            <button class="btn btn-primary" data-testid="cards-search-btn">Search</button>
        </form>

        <div class="table-wrap">
            <table data-testid="cards-table">
                <thead><tr><th>Card</th><th>Holder</th><th>Expiry</th><th>CVV</th><th>Gateway</th><th>Linked account</th><th>Behaviour</th><th>Status</th><th></th></tr></thead>
                <tbody id="cards-body"></tbody>
            </table>
        </div>
        <div class="pagination" id="cards-pager"></div>
    </div>
@endsection

@push('scripts')
<script>
const form = document.getElementById('card-form');
const cache = {};
const fmt = (n) => n.replace(/(\d{4})(?=\d)/g, '$1 ');

const cards = QN.list({
    endpoint: '/admin/test-cards', prefix: 'cards', cols: 9,
    tbody: document.getElementById('cards-body'), pager: document.getElementById('cards-pager'),
    filters: document.getElementById('card-filters'), empty: 'No test cards found.',
    row: (c) => { cache[c.id] = c; return `
        <tr data-testid="card-row-${c.card_number}">
            <td class="mono nowrap">${fmt(c.card_number)}<div class="hint" style="margin:0">${c.brand}</div></td>
            <td>${QN.esc(c.holder_name)}</td>
            <td>${c.expiry}${c.is_expired ? ' ' + QN.badge('expired') : ''}</td>
            <td class="mono">${c.cvv}</td>
            <td>${QN.esc(c.gateway?.name)}</td>
            <td class="mono">${c.account?.account_number}<div class="hint" style="margin:0">${QN.esc(c.account?.owner || '')}</div></td>
            <td>${c.behavior === 'always_decline' ? QN.badge('always_decline', 'card-row-behavior') : '<span data-testid="card-row-behavior">normal</span>'}</td>
            <td>${QN.badge(c.is_active ? 'active' : 'inactive', 'card-row-status')}</td>
            <td class="right"><div class="btn-group">
                <button class="btn btn-ghost btn-sm" data-edit="${c.id}" data-testid="edit-card-${c.card_number}">Edit</button>
                <button class="btn btn-danger btn-sm" data-del="${c.id}" data-testid="delete-card-${c.card_number}">Delete</button>
            </div></td>
        </tr>`; },
});

async function loadGateways() {
    const { data } = await QN.api('GET', '/admin/payment-gateways');
    const opts = data.map(g => `<option value="${g.id}">${QN.esc(g.name)}${g.is_active ? '' : ' (inactive)'}</option>`).join('');
    document.getElementById('c-gw').innerHTML = '<option value="">Select gateway</option>' + opts;
    document.getElementById('f-gw').innerHTML = '<option value="">All</option>' + opts;
}

function openForm(c) {
    form.reset(); QN.clearErrors(form);
    form.id.value = c?.id || '';
    document.getElementById('card-form-title').textContent = c ? `Edit card •••• ${c.card_number.slice(-4)}` : 'New test card';
    if (c) {
        form.payment_gateway_id.value = c.gateway.id; form.card_number.value = c.card_number; form.holder_name.value = c.holder_name;
        form.account_number.value = c.account.account_number; form.expiry_month.value = c.expiry_month; form.expiry_year.value = c.expiry_year;
        form.cvv.value = c.cvv; form.behavior.value = c.behavior; form.is_active.checked = c.is_active;
    }
    form.classList.remove('hidden');
}

document.getElementById('new-card').onclick = () => openForm(null);
document.getElementById('card-cancel').onclick = () => form.classList.add('hidden');
document.getElementById('cards-body').addEventListener('click', async (e) => {
    const edit = e.target.closest('[data-edit]');
    if (edit) return openForm(cache[edit.dataset.edit]);
    const del = e.target.closest('[data-del]');
    if (del) QN.action({ method: 'DELETE', url: `/admin/test-cards/${del.dataset.del}`, title: 'Delete test card',
        message: `Delete card •••• ${cache[del.dataset.del].card_number.slice(-4)}?`, confirmText: 'Delete', danger: true, done: cards.reload });
});

QN.bindForm(form, () => form.id.value ? 'PATCH' : 'POST',
    () => form.id.value ? `/admin/test-cards/${form.id.value}` : '/admin/test-cards',
    () => { form.classList.add('hidden'); cards.reload(); },
    () => {
        const d = QN.formData(form);
        d.is_active = form.is_active.checked;
        d.card_number = (d.card_number || '').replace(/\s/g, '');
        delete d.id;
        return d;
    });
loadGateways();
</script>
@endpush
