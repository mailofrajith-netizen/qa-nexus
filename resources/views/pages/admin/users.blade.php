@extends('layouts.app')
@section('title', 'User Management')

@section('content')
    <div class="card">
        <div class="card-header">
            <h2>Users</h2>
            <button class="btn btn-primary btn-sm" id="toggle-create" data-testid="create-user-toggle">+ Create user</button>
        </div>

        <form id="create-user-form" class="hidden" data-testid="create-user-form" novalidate style="margin-bottom:18px">
            <div class="alert alert-error hidden" data-form-alert data-testid="create-user-error"></div>
            <div class="form-row">
                <div class="form-group"><label for="cu-name">Name</label><input type="text" id="cu-name" name="name" data-testid="create-user-name"><div class="field-error" data-field="name" data-testid="create-user-name-error"></div></div>
                <div class="form-group"><label for="cu-email">Email</label><input type="email" id="cu-email" name="email" data-testid="create-user-email"><div class="field-error" data-field="email" data-testid="create-user-email-error"></div></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="cu-phone">Phone</label><input type="tel" id="cu-phone" name="phone" data-testid="create-user-phone"><div class="field-error" data-field="phone" data-testid="create-user-phone-error"></div></div>
                <div class="form-group">
                    <label for="cu-role">Role</label>
                    <select id="cu-role" name="role" data-testid="create-user-role">
                        <option value="">Select role</option><option value="customer">Customer</option><option value="officer">Officer</option><option value="admin">Admin</option>
                    </select>
                    <div class="field-error" data-field="role" data-testid="create-user-role-error"></div>
                </div>
            </div>
            <div class="form-group" style="max-width:50%"><label for="cu-password">Temporary password</label><input type="password" id="cu-password" name="password" data-testid="create-user-password"><div class="field-error" data-field="password" data-testid="create-user-password-error"></div></div>
            <button type="submit" class="btn btn-primary" data-testid="create-user-submit">Create user</button>
        </form>

        <form id="user-filters" class="filters" data-testid="users-filters">
            <div class="form-group"><label for="f-search">Search</label><input type="search" id="f-search" name="search" placeholder="Name or email" data-testid="users-search"></div>
            <div class="form-group">
                <label for="f-role">Role</label>
                <select id="f-role" name="role" data-testid="users-role-filter">
                    <option value="">All</option><option value="customer">Customer</option><option value="officer">Officer</option><option value="admin">Admin</option>
                </select>
            </div>
            <div class="form-group">
                <label for="f-status">Status</label>
                <select id="f-status" name="status" data-testid="users-status-filter">
                    <option value="">All</option><option value="active">Active</option><option value="inactive">Inactive</option>
                </select>
            </div>
            <button class="btn btn-primary" data-testid="users-search-btn">Search</button>
        </form>

        <div class="table-wrap">
            <table data-testid="users-table">
                <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>KYC</th><th>Status</th><th>Last login</th><th></th></tr></thead>
                <tbody id="users-body"></tbody>
            </table>
        </div>
        <div class="pagination" id="users-pager"></div>
    </div>
@endsection

@push('scripts')
<script>
const users = QN.list({
    endpoint: '/admin/users', prefix: 'users', cols: 8,
    tbody: document.getElementById('users-body'), pager: document.getElementById('users-pager'),
    filters: document.getElementById('user-filters'), empty: 'No users found.',
    row: (u) => `
        <tr data-testid="user-row-${QN.esc(u.email)}">
            <td>${u.id}</td>
            <td><strong>${QN.esc(u.name)}</strong></td>
            <td>${QN.esc(u.email)}</td>
            <td>${QN.badge(u.role, 'user-row-role')}</td>
            <td>${u.role === 'customer' ? QN.badge(u.kyc_status) : '—'}</td>
            <td>${QN.badge(u.status, 'user-row-status')}</td>
            <td>${QN.date(u.last_login_at)}</td>
            <td class="right">${u.id === QN.user.id ? '<span class="muted">You</span>' :
                `<button class="btn btn-ghost btn-sm" data-id="${u.id}" data-name="${QN.esc(u.name)}" data-status="${u.status}" data-testid="toggle-status-${QN.esc(u.email)}">${u.status === 'active' ? 'Deactivate' : 'Activate'}</button>`}</td>
        </tr>`,
});

document.getElementById('users-body').addEventListener('click', (e) => {
    const b = e.target.closest('[data-id]');
    if (!b) return;
    const next = b.dataset.status === 'active' ? 'inactive' : 'active';
    QN.confirm({ title: next === 'active' ? 'Activate user' : 'Deactivate user', message: `Set ${b.dataset.name} to ${next}?`, danger: next === 'inactive' })
        .then(async ({ confirmed }) => {
            if (!confirmed) return;
            try {
                const res = await QN.api('PATCH', `/admin/users/${b.dataset.id}`, { status: next });
                QN.toast(res.message);
                users.reload();
            } catch (err) { QN.toast(err.message, 'error'); }
        });
});

const createForm = document.getElementById('create-user-form');
document.getElementById('toggle-create').onclick = () => createForm.classList.toggle('hidden');
QN.bindForm(createForm, 'POST', '/admin/users', (res, form) => { form.reset(); form.classList.add('hidden'); users.reload(); });
</script>
@endpush
