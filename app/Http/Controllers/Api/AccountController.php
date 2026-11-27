<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessException;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\StatementExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountController extends ApiController
{
    public const MAX_ACCOUNTS_PER_CUSTOMER = 3;

    /* ---------------- Customer ---------------- */

    public function index(Request $request): JsonResponse
    {
        $accounts = $request->user()->accounts()->orderBy('id')->get();

        return response()->json([
            'data' => $accounts->map->toApiArray(),
            'summary' => [
                'total_balance' => (float) $accounts->where('status', 'active')->sum('balance'),
                'active_accounts' => $accounts->where('status', 'active')->count(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate(['type' => ['required', Rule::in(Account::TYPES)]]);

        if (! $user->isKycVerified()) {
            throw new BusinessException('Complete KYC verification before opening an account.', 'KYC_NOT_VERIFIED');
        }
        if ($user->accounts()->whereIn('status', ['pending', 'active', 'frozen'])->count() >= self::MAX_ACCOUNTS_PER_CUSTOMER) {
            throw new BusinessException('You can hold a maximum of '.self::MAX_ACCOUNTS_PER_CUSTOMER.' accounts.', 'ACCOUNT_LIMIT_REACHED');
        }
        if ($user->accounts()->where('type', $data['type'])->where('status', 'pending')->exists()) {
            throw new BusinessException('You already have a pending '.$data['type'].' account request.', 'ACCOUNT_REQUEST_PENDING');
        }

        $account = $user->accounts()->create(['type' => $data['type'], 'status' => 'pending', 'balance' => 0]);
        AuditLog::record('account.requested', $account, ['type' => $data['type']]);

        return response()->json(['message' => 'Account request submitted for approval.', 'account' => $account->toApiArray()], 201);
    }

    public function show(Request $request, Account $account): JsonResponse
    {
        $this->authorizeOwner($request, $account);

        return response()->json(['account' => $account->toApiArray()]);
    }

    /** GET /accounts/{id}/transactions?type=credit|debit&category=transfer&from=2026-01-01&to=2026-12-31&search=REF&page=1&per_page=10 */
    public function transactions(Request $request, Account $account): JsonResponse
    {
        $this->authorizeOwner($request, $account);
        $this->validateFilters($request);

        return $this->paginated(
            $this->filteredTransactions($request, $account)->paginate($this->perPage()),
            fn ($t) => $t->toApiArray()
        );
    }

    /** GET /accounts/{id}/statement — CSV download with the same filters as transactions. */
    public function statement(Request $request, Account $account): StreamedResponse
    {
        $this->authorizeOwner($request, $account);
        if (! $request->user()->hasPremiumFeature('statement_download')) {
            throw new BusinessException('Statement download is a Premium feature. Upgrade your plan to continue.', 'PREMIUM_REQUIRED', 403);
        }
        $this->validateFilters($request);

        $rows = $this->filteredTransactions($request, $account)->get();
        AuditLog::record('account.statement_downloaded', $account, ['rows' => $rows->count()]);

        return $this->csvDownload($account, $rows);
    }

    /* ---------------- Async statement export (free for all customers) ---------------- */

    /**
     * POST /accounts/{id}/statement-exports  → 202 { export: { status: "processing", progress, ... } }
     * Poll GET /statement-exports/{id} until status is "ready" (or "failed"), then download.
     */
    public function requestExport(Request $request, Account $account): JsonResponse
    {
        $this->authorizeOwner($request, $account);
        $this->validateFilters($request);
        if (! $account->account_number) {
            throw new BusinessException('Statements are available once the account is approved.', 'ACCOUNT_INACTIVE');
        }

        $user = $request->user();
        $cfg = config('services.statement_export');
        $inProgress = StatementExport::where('user_id', $user->id)->where('status', 'processing')->get()
            ->each(fn ($e) => $this->resolveExport($e))->where('status', 'processing')->count();
        if ($inProgress >= $cfg['max_in_progress']) {
            throw new BusinessException("You can have at most {$cfg['max_in_progress']} statement exports in progress.", 'EXPORT_LIMIT_REACHED', 429);
        }

        $export = StatementExport::create([
            'reference' => 'STM'.now()->format('ymd').strtoupper(Str::random(8)),
            'user_id' => $user->id,
            'account_id' => $account->id,
            'filters' => array_filter($request->only(['type', 'category', 'from', 'to', 'search']), fn ($v) => $v !== null && $v !== ''),
            'status' => 'processing',
            'ready_at' => now()->addSeconds(max(0, $cfg['processing_seconds'])),
        ]);
        AuditLog::record('account.statement_export_requested', $export, ['account' => $account->account_number]);

        return response()->json([
            'message' => 'Statement export started. It will be ready shortly.',
            'export' => $this->resolveExport($export)->toApiArray(),
            'poll_after_ms' => 2000,
        ], 202)->header('Retry-After', '2');
    }

    /** GET /statement-exports — the customer's recent exports. */
    public function exports(Request $request): JsonResponse
    {
        $exports = StatementExport::with('account')->where('user_id', $request->user()->id)->latest('id')->limit(10)->get()
            ->each(fn ($e) => $this->resolveExport($e));

        return response()->json(['data' => $exports->map->toApiArray()->values()]);
    }

    /** GET /statement-exports/{id} — poll this until status != processing. */
    public function showExport(Request $request, int $id): JsonResponse
    {
        $export = $this->ownedExport($request, $id);

        return response()->json(['export' => $this->resolveExport($export)->toApiArray()]);
    }

    /** GET /statement-exports/{id}/download — 409 EXPORT_NOT_READY while still processing. */
    public function downloadExport(Request $request, int $id): StreamedResponse
    {
        $export = $this->resolveExport($this->ownedExport($request, $id));
        if ($export->status === 'processing') {
            throw new BusinessException('The statement is still being generated. Try again shortly.', 'EXPORT_NOT_READY', 409);
        }
        if ($export->status === 'failed') {
            throw new BusinessException('This export failed: no transactions match the selected filters.', 'EXPORT_FAILED', 409);
        }

        $request->query->replace($export->filters ?? []);
        $rows = $this->filteredTransactions($request, $export->account)->get();
        $export->forceFill(['downloaded_at' => now()])->save();
        AuditLog::record('account.statement_export_downloaded', $export, ['rows' => $rows->count()]);

        return $this->csvDownload($export->account, $rows);
    }

    private function ownedExport(Request $request, int $id): StatementExport
    {
        $export = StatementExport::with('account')->where('id', $id)->where('user_id', $request->user()->id)->first();
        if (! $export) {
            throw new BusinessException('Statement export not found.', 'EXPORT_NOT_FOUND', 404);
        }

        return $export;
    }

    /** Moves a processing export to ready/failed once its processing time has elapsed. */
    private function resolveExport(StatementExport $export): StatementExport
    {
        if ($export->status === 'processing' && now()->gte($export->ready_at)) {
            $probe = Request::create('/', 'GET', $export->filters ?? []);
            $count = $this->filteredTransactions($probe, $export->account)->count();
            $export->forceFill($count > 0
                ? ['status' => 'ready', 'row_count' => $count]
                : ['status' => 'failed', 'row_count' => 0, 'failure_code' => 'NO_TRANSACTIONS'])->save();
        }

        return $export;
    }

    private function csvDownload(Account $account, Collection $rows): StreamedResponse
    {
        $filename = 'statement_'.$account->account_number.'_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Reference', 'Type', 'Category', 'Description', 'Counterparty', 'Amount', 'Balance After']);
            foreach ($rows as $t) {
                fputcsv($out, [
                    $t->created_at->format('Y-m-d H:i:s'), $t->reference, $t->type, $t->category,
                    $t->description, $t->counterparty_account, number_format((float) $t->amount, 2, '.', ''),
                    number_format((float) $t->balance_after, 2, '.', ''),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /* ---------------- Officer / Admin ---------------- */

    public function officerIndex(Request $request): JsonResponse
    {
        $query = Account::with('user')->latest();
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q->where('account_number', 'like', "%$search%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$search%")->orWhere('email', 'like', "%$search%")));
        }

        return $this->paginated($query->paginate($this->perPage()), fn (Account $a) => $a->toApiArray());
    }

    public function approve(Request $request, Account $account): JsonResponse
    {
        $this->expectStatus($account, 'pending');
        $account->update([
            'status' => 'active',
            'account_number' => Account::generateAccountNumber(),
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);
        AuditLog::record('account.approved', $account, ['account_number' => $account->account_number]);

        return response()->json(['message' => 'Account approved.', 'account' => $account->load('user')->toApiArray()]);
    }

    public function reject(Request $request, Account $account): JsonResponse
    {
        $request->validate(['remarks' => ['required', 'string', 'min:5', 'max:255']]);
        $this->expectStatus($account, 'pending');
        $account->update(['status' => 'rejected', 'remarks' => $request->input('remarks')]);
        AuditLog::record('account.rejected', $account, ['remarks' => $request->input('remarks')]);

        return response()->json(['message' => 'Account request rejected.', 'account' => $account->load('user')->toApiArray()]);
    }

    public function freeze(Request $request, Account $account): JsonResponse
    {
        $request->validate(['remarks' => ['required', 'string', 'min:5', 'max:255']]);
        $this->expectStatus($account, 'active');
        $account->update(['status' => 'frozen', 'remarks' => $request->input('remarks')]);
        AuditLog::record('account.frozen', $account, ['remarks' => $request->input('remarks')]);

        return response()->json(['message' => 'Account frozen.', 'account' => $account->load('user')->toApiArray()]);
    }

    public function unfreeze(Account $account): JsonResponse
    {
        $this->expectStatus($account, 'frozen');
        $account->update(['status' => 'active', 'remarks' => null]);
        AuditLog::record('account.unfrozen', $account);

        return response()->json(['message' => 'Account unfrozen.', 'account' => $account->load('user')->toApiArray()]);
    }

    /* ---------------- Helpers ---------------- */

    private function authorizeOwner(Request $request, Account $account): void
    {
        // 404 (not 403) so customers cannot probe other customers' account ids.
        if ($account->user_id !== $request->user()->id) {
            throw new BusinessException('Account not found.', 'ACCOUNT_NOT_FOUND', 404);
        }
    }

    private function expectStatus(Account $account, string $status): void
    {
        if ($account->status !== $status) {
            throw new BusinessException("Action not allowed: account is {$account->status}.", 'INVALID_ACCOUNT_STATUS');
        }
    }

    private function validateFilters(Request $request): void
    {
        $request->validate([
            'type' => ['nullable', Rule::in(['credit', 'debit'])],
            'category' => ['nullable', 'string', 'max:30'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:50'],
        ]);
    }

    private function filteredTransactions(Request $request, Account $account): Builder
    {
        $q = $account->transactions()->getQuery()->orderByDesc('created_at')->orderByDesc('id');
        if ($type = $request->query('type')) {
            $q->where('type', $type);
        }
        if ($category = $request->query('category')) {
            $q->where('category', $category);
        }
        if ($from = $request->query('from')) {
            $q->where('created_at', '>=', $from.' 00:00:00');
        }
        if ($to = $request->query('to')) {
            $q->where('created_at', '<=', $to.' 23:59:59');
        }
        if ($search = $request->query('search')) {
            $q->where(fn ($s) => $s->where('reference', 'like', "%$search%")->orWhere('description', 'like', "%$search%"));
        }

        return $q;
    }
}
