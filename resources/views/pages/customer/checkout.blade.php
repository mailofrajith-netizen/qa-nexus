@extends('layouts.app')
@section('title', 'Secure Checkout')
@section('subtitle', 'Complete your Premium upgrade')

@section('content')
    <p style="margin:-4px 0 14px"><a href="/plans" data-testid="back-to-plans" style="color:#fff">&larr; Back to plans</a></p>

    <div class="layout-main">
        <div class="card" style="margin:0">
            <form id="checkout-form" data-testid="checkout-form" novalidate autocomplete="off">
                <div class="alert alert-error hidden" data-form-alert data-testid="checkout-error"></div>

                <div class="form-group">
                    <label>Pay using</label>
                    <div class="radio-cards" id="gateway-options" data-testid="gateway-options"><span class="loader"></span></div>
                    <div class="field-error" data-field="gateway_code" data-testid="checkout-gateway-error"></div>
                </div>

                <div class="card-preview" id="card-preview" data-testid="card-preview">
                    <div class="cp-top"><span class="acc-chip"></span><span class="cp-brand" id="cp-brand" data-testid="card-preview-brand">CARD</span></div>
                    <div class="cp-number" id="cp-number" data-testid="card-preview-number">•••• •••• •••• ••••</div>
                    <div class="cp-bottom">
                        <div><small>Card holder</small><span id="cp-name" data-testid="card-preview-name">YOUR NAME</span></div>
                        <div><small>Expires</small><span id="cp-exp" data-testid="card-preview-expiry">MM/YY</span></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="card_number">Card number</label>
                    <input type="text" id="card_number" name="card_number" inputmode="numeric" maxlength="19" placeholder="1234 5678 9012 3456" data-testid="card-number">
                    <div class="field-error" data-field="card_number" data-testid="card-number-error"></div>
                </div>
                <div class="form-group">
                    <label for="card_holder">Name on card</label>
                    <input type="text" id="card_holder" name="card_holder" placeholder="As printed on the card" data-testid="card-holder">
                    <div class="field-error" data-field="card_holder" data-testid="card-holder-error"></div>
                </div>
                <div class="layout-even" style="grid-template-columns:1fr 1fr 120px;gap:12px">
                    <div class="form-group">
                        <label for="expiry_month">Expiry month</label>
                        <select id="expiry_month" name="expiry_month" data-testid="card-expiry-month">
                            <option value="">MM</option>
                            @for ($m = 1; $m <= 12; $m++)<option value="{{ $m }}">{{ sprintf('%02d', $m) }}</option>@endfor
                        </select>
                        <div class="field-error" data-field="expiry_month" data-testid="card-expiry-month-error"></div>
                    </div>
                    <div class="form-group">
                        <label for="expiry_year">Expiry year</label>
                        <select id="expiry_year" name="expiry_year" data-testid="card-expiry-year">
                            <option value="">YYYY</option>
                            @for ($y = 2020; $y <= 2040; $y++)<option value="{{ $y }}">{{ $y }}</option>@endfor
                        </select>
                        <div class="field-error" data-field="expiry_year" data-testid="card-expiry-year-error"></div>
                    </div>
                    <div class="form-group">
                        <label for="cvv">CVV</label>
                        <input type="password" id="cvv" name="cvv" inputmode="numeric" maxlength="4" placeholder="•••" data-testid="card-cvv">
                        <div class="field-error" data-field="cvv" data-testid="card-cvv-error"></div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg" id="pay-button" data-testid="pay-button" disabled>Loading...</button>
                <div class="secure-row"><svg class="ic ic-sm"><use href="#i-lock"/></svg> Sandbox payment · use a test card linked to your account</div>
            </form>

            <div class="hidden receipt" id="payment-result" data-testid="payment-result">
                <div class="receipt-check" id="result-icon"><svg class="ic"><use href="#i-check"/></svg></div>
                <h2 id="result-title" data-testid="payment-result-title" style="margin:0"></h2>
                <div class="amount" data-testid="payment-result-amount"></div>
                <dl class="review-list">
                    <dt>Status</dt><dd data-testid="payment-result-status"></dd>
                    <dt>Reference</dt><dd class="mono" data-testid="payment-result-reference"></dd>
                    <dt id="result-extra-label"></dt><dd id="result-extra" data-testid="payment-result-extra"></dd>
                </dl>
                <div class="btn-group" style="justify-content:center">
                    <button type="button" class="btn btn-ghost hidden" id="retry-payment" data-testid="retry-payment">Try another card</button>
                    <a href="/plans" class="btn btn-primary" data-testid="view-plans">View plans &amp; history</a>
                </div>
            </div>
        </div>

        <aside>
            <div class="card" style="margin:0 0 20px" data-testid="order-summary">
                <h2>Order summary</h2>
                <div class="summary-row"><span class="muted">Plan</span><strong data-testid="summary-plan">—</strong></div>
                <div class="summary-row"><span class="muted">Validity</span><span data-testid="summary-validity">—</span></div>
                <div class="summary-row"><span class="muted">Price</span><span data-testid="summary-price">—</span></div>
                <div class="summary-row"><span class="muted">Gateway fee</span><span data-testid="summary-fee">—</span></div>
                <div class="summary-row total"><span>Total payable</span><span data-testid="summary-total">—</span></div>
            </div>
            <div class="tip-card">
                <svg class="ic ic-lg"><use href="#i-shield"/></svg>
                <div><strong>Safe &amp; secure</strong><div class="small">The amount is debited from the bank account linked to your card. You'll get Premium benefits immediately.</div></div>
            </div>
        </aside>
    </div>

    <div class="processing-overlay hidden" id="processing" data-testid="payment-processing" role="alert" aria-live="assertive">
        <div><div class="spinner"></div><h2 style="margin:0 0 6px">Processing your payment</h2><div style="color:#c8d4f0">Please do not refresh or press back.</div></div>
    </div>
@endsection

@push('scripts')
<script>
const PLAN_ID = {{ (int) $planId }};
const form = document.getElementById('checkout-form');
const payBtn = document.getElementById('pay-button');
const { money, esc } = QN;
let plan, gateways = [];

const brandOf = (n) => /^4/.test(n) ? 'VISA' : /^5[1-5]/.test(n) ? 'MASTERCARD' : /^3[47]/.test(n) ? 'AMEX' : /^6/.test(n) ? 'RUPAY' : 'CARD';

function updatePreview() {
    const digits = form.card_number.value.replace(/\D/g, '');
    const brand = brandOf(digits);
    document.getElementById('cp-number').textContent = (digits + '•'.repeat(16 - digits.length)).replace(/(.{4})(?=.)/g, '$1 ');
    document.getElementById('cp-brand').textContent = brand;
    document.getElementById('cp-name').textContent = (form.card_holder.value || 'YOUR NAME').toUpperCase();
    const mm = form.expiry_month.value ? String(form.expiry_month.value).padStart(2, '0') : 'MM';
    const yy = form.expiry_year.value ? String(form.expiry_year.value).slice(-2) : 'YY';
    document.getElementById('cp-exp').textContent = `${mm}/${yy}`;
    document.getElementById('card-preview').className = 'card-preview ' + brand.toLowerCase();
}

function updateSummary() {
    const gw = gateways.find(g => g.code === form.querySelector('[name=gateway_code]:checked')?.value);
    const fee = gw ? Math.round(plan.price * gw.fee_percent) / 100 : 0;
    document.querySelector('[data-testid="summary-fee"]').textContent = gw ? `${money(fee)} (${gw.fee_percent}%)` : 'Select a gateway';
    document.querySelector('[data-testid="summary-total"]').textContent = money(plan.price + fee);
    payBtn.innerHTML = `<svg class="ic"><use href="#i-lock"/></svg> Pay ${money(plan.price + fee)}`;
}

form.card_number.addEventListener('input', (e) => {
    e.target.value = e.target.value.replace(/\D/g, '').slice(0, 16).replace(/(\d{4})(?=\d)/g, '$1 ');
    updatePreview();
});
['card_holder', 'expiry_month', 'expiry_year'].forEach(n => form[n].addEventListener('input', updatePreview));

async function init() {
    const [{ data: plans }, { data: gws }] = await Promise.all([QN.api('GET', '/plans'), QN.api('GET', '/payment-gateways')]);
    plan = plans.find(p => p.id === PLAN_ID);
    if (!plan) {
        document.querySelector('.c-content').innerHTML = '<div class="card"><div class="alert alert-error" data-testid="plan-not-found">This plan is not available.</div><a href="/plans" class="btn btn-ghost">Back to plans</a></div>';
        return;
    }
    gateways = gws;
    document.querySelector('[data-testid="summary-plan"]').textContent = plan.name;
    document.querySelector('[data-testid="summary-validity"]').textContent = `${plan.duration_days} days`;
    document.querySelector('[data-testid="summary-price"]').textContent = money(plan.price);
    document.getElementById('gateway-options').innerHTML = gateways.length ? gateways.map((g, i) => `
        <label class="radio-card" data-testid="gateway-option-${g.code}">
            <input type="radio" name="gateway_code" value="${g.code}" ${i === 0 ? 'checked' : ''} data-testid="gateway-${g.code}">
            <span class="gw-logo">${esc(g.name.slice(0, 2).toUpperCase())}</span>
            <strong>${esc(g.name)}</strong>
            <span class="rc-sub">Fee ${g.fee_percent}% · ${esc(g.description || '')}</span>
        </label>`).join('') : '<div class="alert alert-warning" data-testid="no-gateways">No payment gateway is available right now.</div>';
    form.addEventListener('change', (e) => { if (e.target.name === 'gateway_code') updateSummary(); });
    updateSummary();
    payBtn.disabled = gateways.length === 0;
}

function showResult(ok, p, extraLabel, extra) {
    const icon = document.getElementById('result-icon');
    icon.className = 'receipt-check' + (ok ? '' : ' fail');
    icon.querySelector('use').setAttribute('href', ok ? '#i-check' : '#i-x-circle');
    document.getElementById('result-title').textContent = ok ? 'Payment successful' : 'Payment failed';
    document.querySelector('[data-testid="payment-result-amount"]').textContent = money(p.total_amount);
    document.querySelector('[data-testid="payment-result-status"]').innerHTML = QN.badge(p.status);
    document.querySelector('[data-testid="payment-result-reference"]').textContent = p.reference;
    document.getElementById('result-extra-label').textContent = extraLabel;
    document.getElementById('result-extra').textContent = extra;
    document.getElementById('retry-payment').classList.toggle('hidden', ok);
    form.classList.add('hidden');
    document.getElementById('payment-result').classList.remove('hidden');
}

document.getElementById('retry-payment').onclick = () => {
    document.getElementById('payment-result').classList.add('hidden');
    form.classList.remove('hidden');
    form.cvv.value = '';
};

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    QN.clearErrors(form);
    const payload = { ...QN.formData(form), plan_id: PLAN_ID };
    payload.card_number = (payload.card_number || '').replace(/\s/g, '');
    const overlay = document.getElementById('processing');
    QN.setLoading(payBtn, true, 'Processing payment...');
    overlay.classList.remove('hidden');
    try {
        const res = await QN.api('POST', '/payments', payload);
        showResult(true, res.payment, 'Premium valid until', QN.date(res.subscription.ends_at, false));
        QN.toast(res.message);
        document.querySelector('[data-testid="back-to-plans"]').classList.add('hidden');
    } catch (err) {
        if (err.status === 402 && err.data.payment) {
            showResult(false, err.data.payment, 'Reason', `${err.data.message} (${err.data.error_code})`);
            QN.toast(err.data.message, 'error');
        } else {
            QN.showErrors(form, err);
        }
    } finally {
        overlay.classList.add('hidden');
        QN.setLoading(payBtn, false);
    }
});

init();
</script>
@endpush
