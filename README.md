# QA Nexus Bank

A **BFSI (retail banking) practice application** built to learn end-to-end test automation with Playwright + TypeScript:
UI, API, network interception, database validation, multi-role sessions, and CI/CD.

- **Production:** https://qanexus.arizensitsolutions.com
- **Stack:** Laravel 13 · PHP 8.3 · MySQL 8 · Blade + vanilla JS/CSS (no build step) · Sanctum
- **API base:** `/api/v1` (JSON). The browser UI calls the **same** API, so every screen action can be intercepted.

---

## Test users (seeded)

All passwords: **`Password@123`**

| Email | Role | State |
|---|---|---|
| `admin@qanexus.test` | Admin | Full access, including payment configuration |
| `officer@qanexus.test` | Officer | KYC, account, and loan approvals; teller |
| `john@qanexus.test` | Customer | KYC verified · accounts `100000000001` (₹2,50,000), `100000000002` (₹50,000) · 1 pending account request · beneficiary Jane |
| `jane@qanexus.test` | Customer | KYC verified · accounts `100000000003` (₹75,000), `100000000004` (₹50) |
| `ravi@qanexus.test` | Customer | KYC **pending** (awaiting an officer) |
| `newuser@qanexus.test` | Customer | KYC **not submitted** |
| `blocked@qanexus.test` | Customer | **Inactive**, so login must fail |

## Test cards (payment sandbox)

| Card | Gateway | Expiry | CVV | Linked account | Expected result |
|---|---|---|---|---|---|
| `4111 1111 1111 1111` | NEXUSPAY | 12/2030 | 123 | john · 100000000001 | ✅ Success |
| `5555 5555 5555 4444` | DEMOPAY | 12/2030 | 321 | john · 100000000002 | ✅ Success |
| `4000 0000 0000 0002` | NEXUSPAY | 12/2030 | 123 | john | ❌ `CARD_DECLINED` |
| `4000 0000 0000 0069` | NEXUSPAY | 01/2024 | 123 | john | ❌ `CARD_EXPIRED` |
| `4000 0000 0000 0119` | NEXUSPAY | 12/2030 | 123 | john | ❌ `CARD_BLOCKED` |
| `4242 4242 4242 4242` | NEXUSPAY | 06/2029 | 456 | jane · 100000000003 | ✅ Success for jane · ❌ `CARD_NOT_LINKED` for john |
| `4000 0000 0000 9995` | NEXUSPAY | 06/2029 | 456 | jane · 100000000004 (₹50) | ❌ `INSUFFICIENT_FUNDS` |

Wrong CVV → `INVALID_CVV`; wrong expiry → `INVALID_EXPIRY`; unknown card → `CARD_NOT_FOUND`;
gateway `LEGACYPAY` is disabled → `GATEWAY_UNAVAILABLE`.

---

## Modules

| Module | Customer | Officer | Admin |
|---|---|---|---|
| Auth (register, login, logout, profile, password) | ✅ | ✅ | ✅ |
| KYC: submit / review | submit | approve, reject | approve, reject |
| Accounts: request, approve, freeze | request, view, transactions | approve, reject, freeze, unfreeze | ✅ |
| Beneficiaries | add, delete | | |
| Fund transfer (own account / beneficiary) | ✅ | | |
| Teller cash deposit / withdrawal | | ✅ | ✅ |
| Loans: EMI calculator, apply, approve + disburse | apply | approve, reject | ✅ |
| Premium plans + checkout (paid feature) | buy, history | | configure plans |
| Payment gateways, test cards, payments report | | | ✅ |
| Users, audit logs, dashboard stats | | | ✅ |

### Key business rules
- KYC must be **verified** before opening accounts, transferring money, or applying for loans.
- A customer can hold at most **3 accounts**; only one pending request per account type.
- Transfers: ₹1 to ₹1,00,000 per transaction. The daily limit is **₹50,000** on the Standard plan, ₹2,00,000 on Premium Monthly and ₹5,00,000 on Premium Yearly.
- A transfer to another customer requires that account to be a saved **beneficiary**.
- Teller: ₹100 to ₹2,00,000 per cash transaction.
- Loans: ₹10,000 to ₹10,00,000, 6 to 60 months. Rates: personal 12.5%, vehicle 9.75%, education 8.25%. At most 2 pending applications.
- **CSV statement download is a Premium feature** (non-premium users get HTTP 403 `PREMIUM_REQUIRED`).
- A payment debits **plan price + gateway fee** from the card's linked account; a premium plan can't be bought while one is active.

---

## API overview (`/api/v1`)

Authentication: `POST /auth/login` → `{ token }`, then send `Authorization: Bearer <token>` (always send `Accept: application/json`).

<details><summary>Endpoint list</summary>

| Method | Path | Role |
|---|---|---|
| GET | `/health` | public |
| POST | `/auth/register`, `/auth/login` | public |
| POST | `/auth/logout` · GET `/auth/me` | any |
| GET/PUT | `/profile` · PUT `/profile/password` | any |
| GET | `/dashboard` | any (role-specific payload) |
| GET | `/loans/rates` · POST `/loans/emi-calculator` | any |
| GET/POST | `/kyc` | customer |
| GET/POST | `/accounts` · GET `/accounts/{id}` · `/accounts/{id}/transactions` · `/accounts/{id}/statement` | customer |
| GET/POST | `/beneficiaries` · DELETE `/beneficiaries/{id}` | customer |
| GET | `/transfers/limits` · POST `/transfers` | customer |
| GET/POST | `/loans` | customer |
| GET | `/plans` · `/payment-gateways` · `/subscription` · `/payments` · `/payments/{reference}` | customer |
| POST | `/payments` | customer |
| GET | `/officer/kyc` · POST `/officer/kyc/{id}/approve\|reject` | officer, admin |
| GET | `/officer/accounts` · POST `/officer/accounts/{id}/approve\|reject\|freeze\|unfreeze` | officer, admin |
| GET | `/officer/loans` · POST `/officer/loans/{id}/approve\|reject` | officer, admin |
| GET | `/officer/teller/accounts/{number}` · POST `/officer/teller/deposit\|withdraw` | officer, admin |
| GET/POST | `/admin/users` · GET/PATCH `/admin/users/{id}` | admin |
| GET | `/admin/audit-logs` · `/admin/payments` | admin |
| GET/POST | `/admin/payment-gateways` · PATCH `/admin/payment-gateways/{id}` | admin |
| GET/POST | `/admin/test-cards` · PATCH/DELETE `/admin/test-cards/{id}` | admin |
| GET/POST | `/admin/plans` · PATCH `/admin/plans/{id}` | admin |
</details>

**Response conventions**
- Lists: `{ "data": [...], "meta": { "current_page", "per_page", "total", "last_page" } }` (`?page=&per_page=`)
- Validation error (422): `{ "message", "errors": { "field": ["..."] } }`
- Business error: `{ "message", "error_code" }`. 422 is a rule violation, 404 means not found or not yours, 403 is `FORBIDDEN` / `PREMIUM_REQUIRED` / `USER_INACTIVE`, 401 is `UNAUTHENTICATED`.
- Payment declined: **402** `{ "message", "error_code", "payment": {...} }`

## UI automation hooks
- Every interactive element has a `data-testid` (e.g. `login-email`, `transfer-submit`, `pay-button`).
- Table rows: `txn-row-<reference>`, `account-row-<number>`, `user-row-<email>`, `card-row-<number>`.
- Field errors: `<form-prefix>-<field>-error`; form-level business errors: `<form>-error` (with `data-error-code`).
- Toasts: `toast-success` / `toast-error`. Confirmation dialogs are **DOM modals** (`modal`, `modal-confirm`, `modal-cancel`, `modal-input`), not native `alert()`.
- Login and register are classic server-rendered forms; all other pages render from API calls (good for `page.route()` / `waitForResponse()`).
- Checkout has a simulated processing delay (`PAYMENT_DELAY_MS`, 1.5s) so the loading states are observable.

### Customer UI patterns worth automating
| Pattern | Where | Hooks |
|---|---|---|
| Profile dropdown menu (logout lives inside it) | header | `profile-menu-toggle`, `profile-menu`, `logout-button` |
| Show/hide balance (remembered in `localStorage`) | home | `toggle-balance`, `stat-total-balance-value[data-hidden]` |
| Multi-step wizard: Details → Review → Done | transfer | `transfer-submit`, `transfer-review`, `transfer-back`, `transfer-confirm`, `transfer-result` |
| Quick-amount chips, radio cards | transfer, accounts, KYC | `quick-amount-5000`, `mode-own`, `open-account-type-savings`, `kyc-id-type-PAN` |
| Deep links with query params | transfer | `/transfer?from=<accountId>&to=<accountNumber>` |
| Range sliders synced with inputs, debounced live API call | loans | `loan-amount-slider`, `loan-tenure-slider`, `emi-value` |
| Client-side search/filter (no API call) | payees | `payee-search` |
| Filter chips + filters + pagination | account details | `chip-credit`, `chip-debit`, `filter-*`, `txn-pagination-next` |
| Disabled-until-ready / consent-gated buttons | checkout, KYC | `pay-button`, `kyc-consent` → `kyc-submit` |
| Live card preview, full-screen processing overlay, retry | checkout | `card-preview-*`, `payment-processing`, `retry-payment` |
| Password show/hide + strength meter | login, register | `login-password-toggle`, `password-strength-label[data-strength]` |
| Bottom tab bar replaces the top nav at ≤960px (tablet/phone) | all customer pages | `mobile-tabbar`, `mnav-*` |
| Collapsible filter panel on phones (≤760px) | account details | `filters-toggle` → `filters-panel` |
| Tables become stacked, labelled cards on phones | loans, payment history | rows keep their `data-testid`; cells get `data-label` |
| Transactions grouped by date | account details | `txn-date-group`, `txn-row-<reference>` |

---

## Local setup

```bash
composer install
cp .env.example .env && php artisan key:generate
# Option A: SQLite (default in .env.example)
# Option B: MySQL via Docker: docker compose up -d, then set DB_* in .env (see docker-compose.yml)
php artisan migrate:fresh --seed     # also resets all data to the seed state
php artisan serve                    # http://127.0.0.1:8000
php artisan test                     # developer smoke tests
```

## Branching & delivery

```
feature/*  ──PR──▶  develop  ──PR (release)──▶  main  ──▶  auto-deploy to production
```
- `main`: production; every push deploys. `develop`: integration branch. `feature/<topic>`: one per feature.
- **CI** (`.github/workflows/ci.yml`) runs on every PR: PHP lint, Blade compile, smoke tests, and migrations + seeders on real MySQL 8.
- **Deploy** (`deploy.yml`): CI → `composer install --no-dev` → upload a release → `migrate --force` → `optimize` → **atomic symlink switch** → health check on `/api/v1/health`.
- **Rollback** (`rollback.yml`, manual): switches `current` back to the previous release.

Server layout (Hostinger):
```
~/qanexus-app/releases/<timestamp-sha>/   last 5 releases kept
~/qanexus-app/shared/.env                 production secrets (never in git)
~/qanexus-app/shared/storage/             logs, sessions, cache
~/qanexus-app/current -> releases/<id>
~/domains/arizensitsolutions.com/public_html/qanexus -> ~/qanexus-app/current/public
```
Required GitHub secrets: `SSH_HOST`, `SSH_PORT`, `SSH_USER`, `SSH_PRIVATE_KEY`.
