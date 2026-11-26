@extends('layouts.app')
@section('title', 'Checkout')

@section('content')
    <p><a href="/plans" data-testid="back-to-plans">&larr; Back to plans</a></p>

    <div class="grid grid-2">
        <div class="card">
            <h2>Payment details</h2>
            <form id="checkout-form" data-testid="checkout-form" novalidate autocomplete="off">
                <div class="alert alert-error hidden" data-form-alert data-testid="checkout-error"></div>

                <div class="form-group">
                    <label>Payment gateway</label>
                    <div id="gateway-options" data-testid="gateway-options"></div>
                    <div class="field-error" data-field="gateway_code" data-testid="checkout-gateway-error"></div>
                </div>
                <div class="form-group">
                    <label for="card_number">Card number</label>
                    <input type="text" id="card_number" name="card_number" inputmode="numeric" maxlength="19" placeholder="1234 5678 9012 3456" data-testid="card-number">
                    <div class="field-error" data-field="card_number" data-testid="card-number-error"></div>
                </div>
                <div class="form-group">
                    <label for="card_holder">Name on card</label>
                    <input type="text" id="card_holder" name="card_holder" data-testid="card-holder">
                    <div class="field-error" data-field="card_holder" data-testid="card-holder-error"></div>
                </div>
                <div class="form-row">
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
                </div>
                <div class="form-group" style="max-width:140px">
                    <label for="cvv">CVV</label>
                    <input type="password" id="cvv" name="cvv" inputmode="numeric" maxlength="4" data-testid="card-cvv">
                    <div class="field-error" data-field="cvv" data-testid="card-cvv-error"></div>
                </div>
                <button type="submit" class="btn btn-primary btn-block" id="pay-button" data-testid="pay-button" disabled>Loading...</button>
                <p class="hint" style="margin-top:10px">Sandbox only — use a test card configured by the admin and linked to your account.</p>
            </form>
        </div>

        <div>
            <div class="card" data-testid="order-summary">
                <h2>Order summary</h2>
                <dl class="kv">
                    <dt>Plan</dt><dd data-testid="summary-plan">—</dd>
                    <dt>Validity</dt><dd data-testid="summary-validity">—</dd>
                    <dt>Price</dt><dd data-testid="summary-price">—</dd>
                    <dt>Gateway fee</dt><dd data-testid="summary-fee">—</dd>
                    <dt>Total payable</dt><dd data-testid="summary-total" style="font-size:1.2rem">—</dd>
                </dl>
            </div>

            <div class="card hidden" id="payment-result" data-testid="payment-result">
                <h2 id="result-title" data-testid="payment-result-title"></h2>
                <dl class="kv result-box">
                    <dt>Status</dt><dd data-testid="payment-result-status"></dd>
                    <dt>Reference</dt><dd class="mono" data-testid="payment-result-reference"></dd>
                    <dt>Amount</dt><dd data-testid="payment-result-amount"></dd>
                    <dt id="result-extra-label"></dt><dd id="result-extra" data-testid="payment-result-extra"></dd>
                </dl>
                <a href="/plans" class="btn btn-ghost" style="margin-top:12px" data-testid="view-plans">View plans &amp; history</a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
const PLAN_ID = {{ (int) $planId }};
const form = document.getElementById('checkout-form');
let plan, gateways = [];

function updateSummary() {
    const gw = gateways.find(g => g.code === form.querySelector('[name=gateway_code]:checked')?.value);
    const fee = gw ? Math.round(plan.price * gw.fee_percent) / 100 : 0;
    document.querySelector('[data-testid="summary-fee"]').textContent = gw ? `${QN.money(fee)} (${gw.fee_percent}%)` : 'Select a gateway';
    document.querySelector('[data-testid="summary-total"]').textContent = QN.money(plan.price + fee);
    document.getElementById('pay-button').textContent = `Pay ${QN.money(plan.price + fee)}`;
}

document.getElementById('card_number').addEventListener('input', (e) => {
    const digits = e.target.value.replace(/\D/g, '').slice(0, 16);
    e.target.value = digits.replace(/(\d{4})(?=\d)/g, '$1 ');
});

async function init() {
    const [{ data: plans }, { data: gws }] = await Promise.all([QN.api('GET', '/plans'), QN.api('GET', '/payment-gateways')]);
    plan = plans.find(p => p.id === PLAN_ID);
    if (!plan) {
        document.querySelector('.content').innerHTML = '<div class="alert alert-error" data-testid="plan-not-found">This plan is not available. <a href="/plans">Back to plans</a></div>';
        return;
    }
    gateways = gws;
    document.querySelector('[data-testid="summary-plan"]').textContent = plan.name;
    document.querySelector('[data-testid="summary-validity"]').textContent = `${plan.duration_days} days`;
    document.querySelector('[data-testid="summary-price"]').textContent = QN.money(plan.price);
    document.getElementById('gateway-options').innerHTML = gateways.length ? gateways.map((g, i) => `
        <label class="checkbox" style="margin:4px 0">
            <input type="radio" name="gateway_code" value="${g.code}" ${i === 0 ? 'checked' : ''} data-testid="gateway-${g.code}">
            <span><strong>${QN.esc(g.name)}</strong> <span class="muted">— fee ${g.fee_percent}%</span></span>
        </label>`).join('') : '<div class="alert alert-warning" data-testid="no-gateways">No payment gateway is available right now.</div>';
    form.addEventListener('change', (e) => { if (e.target.name === 'gateway_code') updateSummary(); });
    updateSummary();
    document.getElementById('pay-button').disabled = gateways.length === 0;
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    QN.clearErrors(form);
    const btn = document.getElementById('pay-button');
    const payload = { ...QN.formData(form), plan_id: PLAN_ID };
    payload.card_number = (payload.card_number || '').replace(/\s/g, '');
    QN.setLoading(btn, true, 'Processing payment...');
    const result = document.getElementById('payment-result');
    result.classList.add('hidden');

    const show = (ok, p, extraLabel, extra) => {
        document.getElementById('result-title').textContent = ok ? '✅ Payment successful' : '❌ Payment failed';
        document.querySelector('[data-testid="payment-result-status"]').innerHTML = QN.badge(p.status);
        document.querySelector('[data-testid="payment-result-reference"]').textContent = p.reference;
        document.querySelector('[data-testid="payment-result-amount"]').textContent = QN.money(p.total_amount);
        document.getElementById('result-extra-label').textContent = extraLabel;
        document.getElementById('result-extra').textContent = extra;
        result.classList.remove('hidden');
    };

    try {
        const res = await QN.api('POST', '/payments', payload);
        show(true, res.payment, 'Valid until', QN.date(res.subscription.ends_at, false));
        QN.toast(res.message);
        form.querySelectorAll('input, select').forEach(el => el.disabled = true);
        btn.textContent = 'Paid';
        btn.disabled = true;
    } catch (err) {
        if (err.status === 402 && err.data.payment) {
            show(false, err.data.payment, 'Reason', `${err.data.message} (${err.data.error_code})`);
        }
        QN.showErrors(form, err);
        QN.setLoading(btn, false);
        updateSummary();
    }
});

init();
</script>
@endpush
