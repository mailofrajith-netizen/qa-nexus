@extends('layouts.app')
@section('title', 'KYC Verification')

@section('content')
    <div class="card" id="kyc-status-card" data-testid="kyc-status-card">
        <div class="card-header">
            <h2>Verification status</h2>
            <span id="kyc-status" data-testid="kyc-status"><span class="loader"></span></span>
        </div>
        <div id="kyc-details" data-testid="kyc-details"></div>
    </div>

    <div class="card hidden" id="kyc-form-card">
        <h2>Submit KYC details</h2>
        <form id="kyc-form" data-testid="kyc-form" novalidate>
            <div class="alert alert-error hidden" data-form-alert data-testid="kyc-error"></div>
            <div class="form-row">
                <div class="form-group">
                    <label for="id_type">ID type</label>
                    <select id="id_type" name="id_type" data-testid="kyc-id-type">
                        <option value="">Select ID type</option>
                        <option value="PAN">PAN Card</option>
                        <option value="AADHAAR">Aadhaar</option>
                        <option value="PASSPORT">Passport</option>
                    </select>
                    <div class="field-error" data-field="id_type" data-testid="kyc-id-type-error"></div>
                </div>
                <div class="form-group">
                    <label for="id_number">ID number</label>
                    <input type="text" id="id_number" name="id_number" data-testid="kyc-id-number" placeholder="ABCDE1234F">
                    <div class="field-error" data-field="id_number" data-testid="kyc-id-number-error"></div>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="date_of_birth">Date of birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" data-testid="kyc-dob">
                    <div class="field-error" data-field="date_of_birth" data-testid="kyc-dob-error"></div>
                </div>
                <div class="form-group">
                    <label for="city">City</label>
                    <input type="text" id="city" name="city" data-testid="kyc-city">
                    <div class="field-error" data-field="city" data-testid="kyc-city-error"></div>
                </div>
            </div>
            <div class="form-group">
                <label for="address">Address</label>
                <textarea id="address" name="address" rows="2" data-testid="kyc-address"></textarea>
                <div class="field-error" data-field="address" data-testid="kyc-address-error"></div>
            </div>
            <div class="form-group" style="max-width:220px">
                <label for="postal_code">Postal code</label>
                <input type="text" id="postal_code" name="postal_code" maxlength="6" data-testid="kyc-postal-code">
                <div class="field-error" data-field="postal_code" data-testid="kyc-postal-code-error"></div>
            </div>
            <button type="submit" class="btn btn-primary" data-testid="kyc-submit">Submit for verification</button>
        </form>
    </div>
@endsection

@push('scripts')
<script>
const placeholders = { PAN: 'ABCDE1234F', AADHAAR: '123412341234', PASSPORT: 'A1234567' };
document.getElementById('id_type').addEventListener('change', (e) => {
    document.getElementById('id_number').placeholder = placeholders[e.target.value] || '';
});

async function loadKyc() {
    const { kyc_status, submission } = await QN.api('GET', '/kyc');
    document.getElementById('kyc-status').innerHTML = QN.badge(kyc_status, 'kyc-status-badge');
    const s = submission;
    document.getElementById('kyc-details').innerHTML = s ? `
        <dl class="kv">
            <dt>ID type</dt><dd data-testid="kyc-detail-id-type">${QN.esc(s.id_type)}</dd>
            <dt>ID number</dt><dd data-testid="kyc-detail-id-number">${QN.esc(s.id_number)}</dd>
            <dt>Submitted on</dt><dd>${QN.date(s.created_at)}</dd>
            ${s.remarks ? `<dt>Officer remarks</dt><dd data-testid="kyc-detail-remarks">${QN.esc(s.remarks)}</dd>` : ''}
        </dl>` : '<p class="muted" data-testid="kyc-not-submitted">You have not submitted KYC yet.</p>';
    document.getElementById('kyc-form-card').classList.toggle('hidden', !['not_submitted', 'rejected'].includes(kyc_status));
}

QN.bindForm('kyc-form', 'POST', '/kyc', (res, form) => { form.reset(); loadKyc(); });
loadKyc();
</script>
@endpush
