@extends('layouts.app')
@section('title', 'My Profile')
@section('subtitle', 'Personal details and security settings')

@php
    $u = auth()->user();
    $initials = collect(explode(' ', $u->name))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->join('');
@endphp

@section('content')
    <div class="card" data-testid="profile-summary">
        <div class="profile-head">
            <span class="avatar avatar-xl">{{ $initials }}</span>
            <div>
                <h2 data-testid="profile-display-name">{{ $u->name }}</h2>
                <div class="muted">{{ $u->email }}</div>
                <div style="margin-top:6px">
                    <span class="badge badge-role">{{ ucfirst($u->role) }}</span>
                    @if ($u->isCustomer())
                        <span class="badge badge-{{ $u->kyc_status }}" data-testid="profile-kyc-badge">KYC {{ str_replace('_', ' ', $u->kyc_status) }}</span>
                    @endif
                </div>
            </div>
        </div>
        <div class="info-grid">
            <div><small>Customer ID</small><span class="mono" data-testid="profile-customer-id">QN{{ str_pad($u->id, 6, '0', STR_PAD_LEFT) }}</span></div>
            <div><small>Member since</small>{{ $u->created_at->format('d M Y') }}</div>
            <div><small>Last login</small>{{ $u->last_login_at?->format('d M Y, h:i A') ?? '—' }}</div>
            <div><small>Mobile</small>{{ $u->phone ?? '—' }}</div>
        </div>
    </div>

    <div class="layout-even">
        <div class="card" style="margin:0">
            <h2>Personal details</h2>
            <form id="profile-form" data-testid="profile-form" novalidate>
                <div class="alert alert-error hidden" data-form-alert data-testid="profile-error"></div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" value="{{ $u->email }}" disabled data-testid="profile-email">
                    <div class="hint" style="margin:4px 0 0">Contact the branch to change your registered email.</div>
                </div>
                <div class="form-group">
                    <label for="p-name">Full name</label>
                    <input type="text" id="p-name" name="name" value="{{ $u->name }}" data-testid="profile-name">
                    <div class="field-error" data-field="name" data-testid="profile-name-error"></div>
                </div>
                <div class="form-group">
                    <label for="p-phone">Mobile number</label>
                    <input type="tel" id="p-phone" name="phone" value="{{ $u->phone }}" data-testid="profile-phone">
                    <div class="field-error" data-field="phone" data-testid="profile-phone-error"></div>
                </div>
                <button type="submit" class="btn btn-primary" data-testid="profile-save">Save changes</button>
            </form>
        </div>

        <div class="card" style="margin:0">
            <h2>{!! '<svg class="ic"><use href="#i-lock"/></svg>' !!} Change password</h2>
            <form id="password-form" data-testid="password-form" novalidate>
                <div class="alert alert-error hidden" data-form-alert data-testid="password-error"></div>
                @foreach (['current_password' => 'Current password', 'password' => 'New password', 'password_confirmation' => 'Confirm new password'] as $f => $l)
                    <div class="form-group">
                        <label for="pw-{{ $f }}">{{ $l }}</label>
                        <input type="password" id="pw-{{ $f }}" name="{{ $f }}" data-testid="password-{{ str_replace('_', '-', $f) }}">
                        <div class="field-error" data-field="{{ $f }}" data-testid="password-{{ str_replace('_', '-', $f) }}-error"></div>
                    </div>
                @endforeach
                <button type="submit" class="btn btn-primary" data-testid="password-save">Update password</button>
            </form>
        </div>
    </div>

    <div class="card" style="margin-top:20px" data-testid="sessions-card">
        <div class="section-title">
            <h2>Where you're logged in</h2>
            <button type="button" class="btn btn-ghost btn-sm" id="revoke-others" data-testid="sessions-revoke-others">Sign out all other sessions</button>
        </div>
        <p class="muted small" style="margin-top:0">Browser sessions and API tokens for your user. Signing a session out logs that browser or client out on its next request.</p>
        <div class="table-wrap">
            <table data-testid="sessions-table">
                <thead><tr><th>Device</th><th>Type</th><th>IP address</th><th>Last active</th><th></th></tr></thead>
                <tbody id="sessions-body"></tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
QN.bindForm('profile-form', 'PUT', '/profile', (res) => {
    document.querySelector('[data-testid="user-name"]').textContent = res.user.name;
    document.querySelector('[data-testid="profile-display-name"]').textContent = res.user.name;
});
QN.bindForm('password-form', 'PUT', '/profile/password', (res, form) => form.reset());

async function loadSessions() {
    const body = document.getElementById('sessions-body');
    body.innerHTML = QN.loadingRow(5);
    try {
        const { data } = await QN.api('GET', '/sessions');
        body.innerHTML = data.length ? data.map(s => `
            <tr data-testid="session-row-${QN.esc(s.id)}" data-current="${s.is_current}" data-type="${s.type}">
                <td data-testid="session-device">${QN.esc(s.device)} ${s.is_current ? '<span class="badge badge-active" data-testid="session-current">This device</span>' : ''}</td>
                <td>${s.type === 'web' ? 'Browser' : 'API'}</td>
                <td class="mono">${QN.esc(s.ip_address || '—')}</td>
                <td data-testid="session-last-active">${QN.date(s.last_active_at)}</td>
                <td>${s.is_current ? '' : `<button class="btn btn-ghost btn-sm" data-revoke="${QN.esc(s.id)}" data-testid="session-revoke-${QN.esc(s.id)}">Sign out</button>`}</td>
            </tr>`).join('') : QN.emptyRow(5, 'No active sessions.', 'sessions-empty');
        body.querySelectorAll('[data-revoke]').forEach(btn => btn.onclick = () => QN.action({
            method: 'DELETE', url: `/sessions/${btn.dataset.revoke}`, title: 'Sign out this session?',
            message: 'That browser or API client will be logged out on its next request.', confirmText: 'Sign out', danger: true, done: loadSessions,
        }));
    } catch (e) {
        body.innerHTML = QN.emptyRow(5, e.message, 'sessions-error');
    }
}
document.getElementById('revoke-others').onclick = () => QN.action({
    url: '/sessions/revoke-others', title: 'Sign out all other sessions?',
    message: 'Every other browser and API token for your user will be logged out.', confirmText: 'Sign out others', danger: true, done: loadSessions,
});
loadSessions();
</script>
@endpush
