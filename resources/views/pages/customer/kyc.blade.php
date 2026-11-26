@extends('layouts.app')
@section('title', 'KYC Verification')
@section('subtitle', 'Verify your identity to unlock accounts, transfers and loans')

@section('content')
    <div class="card" data-testid="kyc-status-card">
        <div class="section-title">
            <h2>Verification status</h2>
            <span id="kyc-status" data-testid="kyc-status"><span class="loader"></span></span>
        </div>
        <div class="timeline" id="kyc-timeline" data-testid="kyc-timeline"></div>
        <div id="kyc-details" data-testid="kyc-details" style="margin-top:18px"></div>
    </div>

    <div class="card hidden" id="kyc-form-card">
        <div class="section-title"><h2>Submit your KYC details</h2></div>
        <form id="kyc-form" data-testid="kyc-form" novalidate>
            <div class="alert alert-error hidden" data-form-alert data-testid="kyc-error"></div>

            <div class="form-group">
                <label>Identity document</label>
                <div class="radio-cards" data-testid="kyc-id-type">
                    <label class="radio-card" data-testid="kyc-id-type-PAN"><input type="radio" name="id_type" value="PAN"><strong>PAN card</strong><span class="rc-sub">Format ABCDE1234F</span></label>
                    <label class="radio-card" data-testid="kyc-id-type-AADHAAR"><input type="radio" name="id_type" value="AADHAAR"><strong>Aadhaar</strong><span class="rc-sub">12-digit number</span></label>
                    <label class="radio-card" data-testid="kyc-id-type-PASSPORT"><input type="radio" name="id_type" value="PASSPORT"><strong>Passport</strong><span class="rc-sub">Format A1234567</span></label>
                </div>
                <div class="field-error" data-field="id_type" data-testid="kyc-id-type-error"></div>
            </div>

            <div class="layout-even">
                <div class="form-group">
                    <label for="id_number">Document number</label>
                    <input type="text" id="id_number" name="id_number" data-testid="kyc-id-number" placeholder="Select a document type first">
                    <div class="field-error" data-field="id_number" data-testid="kyc-id-number-error"></div>
                </div>
                <div class="form-group">
                    <label for="date_of_birth">Date of birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" data-testid="kyc-dob">
                    <div class="field-error" data-field="date_of_birth" data-testid="kyc-dob-error"></div>
                </div>
            </div>
            <div class="form-group">
                <label for="address">Residential address</label>
                <textarea id="address" name="address" rows="2" placeholder="House no., street, area" data-testid="kyc-address"></textarea>
                <div class="field-error" data-field="address" data-testid="kyc-address-error"></div>
            </div>
            <div class="layout-even">
                <div class="form-group">
                    <label for="city">City</label>
                    <input type="text" id="city" name="city" data-testid="kyc-city">
                    <div class="field-error" data-field="city" data-testid="kyc-city-error"></div>
                </div>
                <div class="form-group">
                    <label for="postal_code">PIN code</label>
                    <input type="text" id="postal_code" name="postal_code" maxlength="6" inputmode="numeric" data-testid="kyc-postal-code">
                    <div class="field-error" data-field="postal_code" data-testid="kyc-postal-code-error"></div>
                </div>
            </div>
            <label class="checkbox"><input type="checkbox" id="kyc-consent" data-testid="kyc-consent"> I confirm these details are true and consent to verification.</label>
            <button type="submit" class="btn btn-primary btn-lg" id="kyc-submit" data-testid="kyc-submit" disabled>Submit for verification</button>
        </form>
    </div>
@endsection

@push('scripts')
<script>
const placeholders = { PAN: 'ABCDE1234F', AADHAAR: '123412341234', PASSPORT: 'A1234567' };
document.querySelectorAll('[name=id_type]').forEach(r => r.addEventListener('change', () => {
    document.getElementById('id_number').placeholder = placeholders[r.value];
}));
document.getElementById('kyc-consent').addEventListener('change', (e) => {
    document.getElementById('kyc-submit').disabled = !e.target.checked;
});

function timeline(status) {
    const steps = [['Registered', 'user'], ['Documents submitted', 'file'], ['Under review', 'clock'], [status === 'rejected' ? 'Rejected' : 'Verified', status === 'rejected' ? 'x-circle' : 'shield']];
    const reached = { not_submitted: 1, pending: 3, verified: 4, rejected: 4 }[status] || 1;
    return steps.map(([label, ic], i) => {
        const n = i + 1;
        let cls = n < reached ? 'done' : n === reached ? (status === 'rejected' && n === 4 ? 'failed' : status === 'verified' ? 'done' : 'current') : '';
        if (n === 1) cls = 'done';
        return `<div class="tl-step ${cls}" data-testid="kyc-step-${n}"><div class="tl-dot">${QN.icon(cls === 'done' ? 'check' : ic, 'ic ic-sm')}</div>${label}</div>`;
    }).join('');
}

async function loadKyc() {
    const { kyc_status, submission } = await QN.api('GET', '/kyc');
    document.getElementById('kyc-status').innerHTML = QN.badge(kyc_status, 'kyc-status-badge');
    document.getElementById('kyc-timeline').innerHTML = timeline(kyc_status);
    const s = submission;
    document.getElementById('kyc-details').innerHTML = s ? `
        <div class="info-grid" style="margin-top:0">
            <div><small>Document</small><span data-testid="kyc-detail-id-type">${QN.esc(s.id_type)}</span></div>
            <div><small>Number</small><span class="mono" data-testid="kyc-detail-id-number">${QN.esc(s.id_number)}</span></div>
            <div><small>Submitted on</small>${QN.date(s.created_at)}</div>
            ${s.remarks ? `<div style="grid-column:1/-1"><small>Officer remarks</small><span data-testid="kyc-detail-remarks">${QN.esc(s.remarks)}</span></div>` : ''}
        </div>` : '<p class="muted" data-testid="kyc-not-submitted">You have not submitted KYC yet. It only takes a minute.</p>';
    document.getElementById('kyc-form-card').classList.toggle('hidden', !['not_submitted', 'rejected'].includes(kyc_status));
}

QN.bindForm('kyc-form', 'POST', '/kyc', (res, form) => { form.reset(); document.getElementById('kyc-submit').disabled = true; loadKyc(); });
loadKyc();
</script>
@endpush
