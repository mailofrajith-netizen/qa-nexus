/*
 * QA Nexus Bank — shared front-end helpers (vanilla JS, no build step).
 * Every page calls the same JSON API that API clients use: /api/v1/*
 * Browser requests authenticate with the session cookie (Sanctum SPA mode).
 */
(function () {
    const API_BASE = '/api/v1';
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

    class ApiError extends Error {
        constructor(status, data) {
            super((data && data.message) || `Request failed (${status})`);
            this.status = status;
            this.data = data || {};
        }
    }

    async function api(method, path, body) {
        const opts = {
            method,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        };
        if (csrf) opts.headers['X-CSRF-TOKEN'] = csrf;
        if (body !== undefined) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(body);
        }
        let res;
        try {
            res = await fetch(API_BASE + path, opts);
        } catch (e) {
            toast('Network error. Please check your connection.', 'error');
            throw new ApiError(0, { message: 'Network error' });
        }
        const data = res.status === 204 ? null : await res.json().catch(() => null);
        if (res.status === 401) {
            // Session ended elsewhere (logout in another tab, revoked, expired, cookies cleared).
            window.location.href = '/login?expired=1';
            throw new ApiError(401, data);
        }
        if (res.status === 419) {
            toast('Your session expired. Please reload the page.', 'error');
        }
        if (!res.ok) throw new ApiError(res.status, data);
        return data;
    }

    function qs(params) {
        const p = Object.entries(params || {}).filter(([, v]) => v !== '' && v !== null && v !== undefined);
        return p.length ? '?' + new URLSearchParams(p).toString() : '';
    }

    const moneyFmt = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', minimumFractionDigits: 2 });
    const money = (n) => moneyFmt.format(Number(n || 0));

    function date(iso, withTime = true) {
        if (!iso) return '—';
        const d = new Date(iso);
        return withTime
            ? d.toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
            : d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    }

    function esc(v) {
        return String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function badge(status, testid) {
        const s = esc(status || '');
        return `<span class="badge badge-${s}"${testid ? ` data-testid="${esc(testid)}"` : ''}>${s.replace(/_/g, ' ')}</span>`;
    }

    function toast(message, type = 'success') {
        const el = document.createElement('div');
        el.className = `toast toast-${type}`;
        el.setAttribute('role', type === 'error' ? 'alert' : 'status');
        el.dataset.testid = `toast-${type}`;
        el.textContent = message;
        document.getElementById('toast-container').appendChild(el);
        setTimeout(() => el.remove(), 4500);
    }

    /**
     * Custom (non-native) confirm dialog — Playwright can interact with it like any DOM element.
     * QN.confirm({ title, message, confirmText, danger, input: true, inputLabel, inputRequired }) -> Promise<{confirmed, value}>
     */
    function confirmDialog(opts) {
        const modal = document.getElementById('modal');
        const input = document.getElementById('modal-input');
        const inputWrap = document.getElementById('modal-input-wrap');
        const inputErr = document.getElementById('modal-input-error');
        const ok = document.getElementById('modal-confirm');
        const cancel = document.getElementById('modal-cancel');

        document.getElementById('modal-title').textContent = opts.title || 'Are you sure?';
        document.getElementById('modal-message').textContent = opts.message || '';
        document.getElementById('modal-input-label').textContent = opts.inputLabel || 'Remarks';
        inputWrap.classList.toggle('hidden', !opts.input);
        input.value = '';
        inputErr.textContent = '';
        ok.textContent = opts.confirmText || 'Confirm';
        ok.className = 'btn ' + (opts.danger ? 'btn-danger' : 'btn-primary');
        modal.classList.remove('hidden');
        if (opts.input) input.focus();

        return new Promise((resolve) => {
            const close = (result) => {
                modal.classList.add('hidden');
                ok.onclick = cancel.onclick = null;
                resolve(result);
            };
            cancel.onclick = () => close({ confirmed: false });
            ok.onclick = () => {
                const value = input.value.trim();
                if (opts.input && opts.inputRequired && value.length < 5) {
                    inputErr.textContent = 'Please enter at least 5 characters.';
                    return;
                }
                close({ confirmed: true, value });
            };
        });
    }

    function formData(form) {
        const out = {};
        new FormData(form).forEach((v, k) => { out[k] = typeof v === 'string' ? v.trim() : v; });
        return out;
    }

    /** Clears previous errors in a form. */
    function clearErrors(form) {
        form.querySelectorAll('.invalid').forEach((el) => el.classList.remove('invalid'));
        form.querySelectorAll('.field-error[data-field]').forEach((el) => { el.textContent = ''; });
        const alert = form.querySelector('[data-form-alert]');
        if (alert) { alert.textContent = ''; alert.classList.add('hidden'); }
    }

    /**
     * Renders an ApiError into a form: field errors next to inputs (422 validation),
     * or a form-level alert for business errors ({ message, error_code }).
     */
    function showErrors(form, err) {
        clearErrors(form);
        const errors = err?.data?.errors;
        if (errors) {
            Object.entries(errors).forEach(([field, msgs]) => {
                const input = form.querySelector(`[name="${field}"]`);
                if (input) input.classList.add('invalid');
                const slot = form.querySelector(`.field-error[data-field="${field}"]`);
                if (slot) slot.textContent = msgs[0];
            });
            return;
        }
        const alert = form.querySelector('[data-form-alert]');
        const message = err?.data?.message || err.message || 'Something went wrong.';
        if (alert) {
            alert.textContent = message;
            alert.dataset.errorCode = err?.data?.error_code || '';
            alert.classList.remove('hidden');
        } else {
            toast(message, 'error');
        }
    }

    function setLoading(btn, loading, label) {
        if (!btn) return;
        if (loading) {
            btn._qnLabel = btn.innerHTML;
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
            btn.innerHTML = `<span class="loader"></span> ${esc(label || 'Please wait...')}`;
        } else {
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
            if (btn._qnLabel !== undefined) btn.innerHTML = btn._qnLabel;
        }
    }

    /** Renders "Showing x–y of z" + Prev/Next buttons into `el`. */
    function pagination(el, meta, onPage, prefix = 'pagination') {
        if (!meta || meta.total === 0) { el.innerHTML = ''; return; }
        const from = (meta.current_page - 1) * meta.per_page + 1;
        const to = Math.min(meta.current_page * meta.per_page, meta.total);
        el.innerHTML = `
            <span class="muted" data-testid="${prefix}-info">Showing ${from}–${to} of ${meta.total}</span>
            <div class="btn-group">
                <button class="btn btn-ghost btn-sm" data-testid="${prefix}-prev" ${meta.current_page <= 1 ? 'disabled' : ''}>Previous</button>
                <span class="muted" data-testid="${prefix}-page">Page ${meta.current_page} of ${meta.last_page}</span>
                <button class="btn btn-ghost btn-sm" data-testid="${prefix}-next" ${meta.current_page >= meta.last_page ? 'disabled' : ''}>Next</button>
            </div>`;
        el.querySelector(`[data-testid="${prefix}-prev"]`).onclick = () => onPage(meta.current_page - 1);
        el.querySelector(`[data-testid="${prefix}-next"]`).onclick = () => onPage(meta.current_page + 1);
    }

    function emptyRow(colspan, text, testid = 'empty-state') {
        return `<tr><td colspan="${colspan}" class="empty-state" data-testid="${testid}">${esc(text)}</td></tr>`;
    }

    function loadingRow(colspan) {
        return `<tr><td colspan="${colspan}" class="empty-state" data-testid="table-loading"><span class="loader"></span> Loading...</td></tr>`;
    }

    /**
     * Wires a <form> to an API call: prevents default submit, shows a loader on the
     * submit button, renders validation/business errors, toasts the success message.
     * `body` may be a function(form) returning the payload (default: all form fields).
     */
    function bindForm(formOrId, method, url, onSuccess, body) {
        const form = typeof formOrId === 'string' ? document.getElementById(formOrId) : formOrId;
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = form.querySelector('button[type=submit]');
            clearErrors(form);
            setLoading(btn, true);
            try {
                const target = typeof url === 'function' ? url(form) : url;
                const verb = typeof method === 'function' ? method(form) : method;
                const payload = body ? body(form) : formData(form);
                const res = await api(verb, target, payload);
                if (res && res.message) toast(res.message);
                onSuccess && onSuccess(res, form);
            } catch (err) {
                showErrors(form, err);
            } finally {
                setLoading(btn, false);
            }
        });
    }

    /**
     * Paginated, filterable table backed by an API list endpoint returning { data, meta }.
     * QN.list({ endpoint, tbody, cols, row, filters, pager, prefix, empty }) -> { reload() }
     */
    function list(cfg) {
        let page = 1;
        async function load() {
            cfg.tbody.innerHTML = loadingRow(cfg.cols);
            try {
                const params = { ...(cfg.filters ? formData(cfg.filters) : {}), page, per_page: cfg.perPage || 10 };
                const res = await api('GET', cfg.endpoint + qs(params));
                cfg.tbody.innerHTML = res.data.length ? res.data.map(cfg.row).join('') : emptyRow(cfg.cols, cfg.empty || 'No records found.', `${cfg.prefix}-empty`);
                pagination(cfg.pager, res.meta, (p) => { page = p; load(); }, `${cfg.prefix}-pagination`);
            } catch (e) {
                cfg.tbody.innerHTML = emptyRow(cfg.cols, e.message, `${cfg.prefix}-error`);
            }
        }
        if (cfg.filters) {
            cfg.filters.addEventListener('submit', (e) => { e.preventDefault(); page = 1; load(); });
            cfg.filters.addEventListener('change', (e) => { if (e.target.tagName === 'SELECT') { page = 1; load(); } });
        }
        load();
        return { reload: load };
    }

    /** Runs an action endpoint after an optional confirm/remarks dialog, then calls done(). */
    async function action({ method = 'POST', url, title, message, confirmText, danger, remarks, done }) {
        const { confirmed, value } = await confirmDialog({ title, message, confirmText, danger, input: !!remarks, inputRequired: remarks === 'required', inputLabel: 'Remarks' });
        if (!confirmed) return;
        try {
            const res = await api(method, url, remarks ? { remarks: value } : {});
            toast(res.message);
            done && done(res);
        } catch (err) {
            const fieldErr = err.data?.errors && Object.values(err.data.errors)[0][0];
            toast(fieldErr || err.message, 'error');
        }
    }

    /* ---------- Customer UI helpers ---------- */
    const icon = (name, cls = 'ic') => `<svg class="${cls}" aria-hidden="true"><use href="#i-${name}"/></svg>`;
    const initials = (name) => String(name || '?').split(/\s+/).filter(Boolean).slice(0, 2).map((p) => p[0].toUpperCase()).join('');
    const maskAcc = (n) => (n ? 'XXXX XXXX ' + String(n).slice(-4) : 'Pending');
    const greeting = () => { const h = new Date().getHours(); return h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening'; };

    // Profile dropdown in the customer header.
    document.addEventListener('click', (e) => {
        const toggle = document.getElementById('profile-toggle');
        const menu = document.getElementById('profile-menu');
        if (!toggle || !menu) return;
        if (toggle.contains(e.target)) {
            const open = menu.classList.toggle('hidden') === false;
            toggle.setAttribute('aria-expanded', String(open));
        } else if (!menu.contains(e.target)) {
            menu.classList.add('hidden');
            toggle.setAttribute('aria-expanded', 'false');
        }
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') document.getElementById('profile-menu')?.classList.add('hidden');
    });

    /*
     * Responsive tables (customer pages): copy each <th> text into data-label on its
     * column's <td>s so CSS can render rows as stacked, labelled cards on phones.
     */
    function labelTable(table) {
        const heads = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
        if (!heads.length) return;
        table.classList.add('rt');
        table.querySelectorAll('tbody tr').forEach((tr) => {
            [...tr.children].forEach((td, i) => { if (heads[i] && !td.hasAttribute('colspan')) td.dataset.label = heads[i]; });
        });
    }
    if (document.body.classList.contains('customer')) {
        const scan = () => document.querySelectorAll('.c-content table').forEach(labelTable);
        new MutationObserver(scan).observe(document.querySelector('.c-content') || document.body, { childList: true, subtree: true });
        scan();
    }

    /* Collapsible filter panels: <button data-filters-toggle="#panel"> */
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-filters-toggle]');
        if (!btn) return;
        const panel = document.querySelector(btn.dataset.filtersToggle);
        const open = panel.classList.toggle('open');
        btn.setAttribute('aria-expanded', String(open));
    });

    window.QN = Object.assign(window.QN || {}, {
        icon, initials, maskAcc, greeting,
        list, action,
        api, qs, money, date, esc, badge, toast, confirm: confirmDialog, formData, bindForm,
        clearErrors, showErrors, setLoading, pagination, emptyRow, loadingRow, ApiError,
    });
})();
