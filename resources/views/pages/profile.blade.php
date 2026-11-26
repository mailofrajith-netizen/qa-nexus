@extends('layouts.app')
@section('title', 'My Profile')

@section('content')
    <div class="grid grid-2">
        <div class="card">
            <h2>Profile details</h2>
            <form id="profile-form" data-testid="profile-form" novalidate>
                <div class="alert alert-error hidden" data-form-alert data-testid="profile-error"></div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" value="{{ auth()->user()->email }}" disabled data-testid="profile-email">
                </div>
                <div class="form-group">
                    <label for="p-name">Full name</label>
                    <input type="text" id="p-name" name="name" value="{{ auth()->user()->name }}" data-testid="profile-name">
                    <div class="field-error" data-field="name" data-testid="profile-name-error"></div>
                </div>
                <div class="form-group">
                    <label for="p-phone">Mobile number</label>
                    <input type="tel" id="p-phone" name="phone" value="{{ auth()->user()->phone }}" data-testid="profile-phone">
                    <div class="field-error" data-field="phone" data-testid="profile-phone-error"></div>
                </div>
                <button type="submit" class="btn btn-primary" data-testid="profile-save">Save changes</button>
            </form>
        </div>

        <div class="card">
            <h2>Change password</h2>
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
@endsection

@push('scripts')
<script>
QN.bindForm('profile-form', 'PUT', '/profile', (res) => {
    document.querySelector('[data-testid="user-name"]').textContent = res.user.name;
});
QN.bindForm('password-form', 'PUT', '/profile/password', (res, form) => form.reset());
</script>
@endpush
