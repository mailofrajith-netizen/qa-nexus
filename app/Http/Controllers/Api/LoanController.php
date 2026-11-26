<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessException;
use App\Models\AuditLog;
use App\Models\Loan;
use App\Services\BankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LoanController extends ApiController
{
    public const MAX_PENDING_LOANS = 2;

    public function __construct(private BankingService $banking) {}

    public function rates(): JsonResponse
    {
        return response()->json([
            'rates' => Loan::RATES,
            'min_amount' => Loan::MIN_AMOUNT,
            'max_amount' => Loan::MAX_AMOUNT,
            'min_tenure_months' => Loan::MIN_TENURE,
            'max_tenure_months' => Loan::MAX_TENURE,
        ]);
    }

    public function calculateEmi(Request $request): JsonResponse
    {
        $data = $request->validate($this->amountRules());

        return response()->json(Loan::calculateEmi((float) $data['amount'], Loan::RATES[$data['loan_type']], (int) $data['tenure_months']));
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->loans()->with('account')->latest()->get()->map->toApiArray(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate($this->amountRules() + [
            'account_id' => ['required', 'integer'],
            'purpose' => ['required', 'string', 'min:10', 'max:255'],
        ]);

        if (! $user->isKycVerified()) {
            throw new BusinessException('Complete KYC verification before applying for a loan.', 'KYC_NOT_VERIFIED');
        }
        $account = $user->accounts()->where('id', $data['account_id'])->first();
        if (! $account || ! $account->isActive()) {
            throw new BusinessException('Select an active account for loan disbursal.', 'ACCOUNT_INACTIVE');
        }
        if ($user->loans()->where('status', 'pending')->count() >= self::MAX_PENDING_LOANS) {
            throw new BusinessException('You already have '.self::MAX_PENDING_LOANS.' pending loan applications.', 'LOAN_PENDING_LIMIT');
        }

        $rate = Loan::RATES[$data['loan_type']];
        $calc = Loan::calculateEmi((float) $data['amount'], $rate, (int) $data['tenure_months']);

        $loan = $user->loans()->create([
            'reference' => 'LN'.now()->format('ymd').strtoupper(Str::random(6)),
            'account_id' => $account->id,
            'loan_type' => $data['loan_type'],
            'amount' => $data['amount'],
            'tenure_months' => $data['tenure_months'],
            'interest_rate' => $rate,
            'emi' => $calc['emi'],
            'purpose' => $data['purpose'],
            'status' => 'pending',
        ]);
        AuditLog::record('loan.applied', $loan, ['amount' => (float) $data['amount']]);

        return response()->json(['message' => 'Loan application submitted.', 'loan' => $loan->load('account')->toApiArray()], 201);
    }

    /* ---------------- Officer / Admin ---------------- */

    public function officerIndex(Request $request): JsonResponse
    {
        $query = Loan::with(['user', 'account'])->latest();
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return $this->paginated($query->paginate($this->perPage()), fn (Loan $l) => $l->toApiArray());
    }

    /** Approve and disburse the principal into the customer's account. */
    public function approve(Request $request, Loan $loan): JsonResponse
    {
        $this->expectPending($loan);

        DB::transaction(function () use ($request, $loan) {
            $account = $loan->account()->lockForUpdate()->first();
            if (! $account->isActive()) {
                throw new BusinessException('Disbursal account is not active.', 'ACCOUNT_INACTIVE');
            }
            $this->banking->applyCredit($account, (float) $loan->amount, 'loan_disbursal', $loan->reference, 'Loan disbursal '.$loan->reference, null, $request->user()->id);
            $loan->update([
                'status' => 'approved',
                'remarks' => $request->input('remarks'),
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        });
        AuditLog::record('loan.approved', $loan, ['amount' => (float) $loan->amount]);

        return response()->json(['message' => 'Loan approved and disbursed.', 'loan' => $loan->fresh(['user', 'account'])->toApiArray()]);
    }

    public function reject(Request $request, Loan $loan): JsonResponse
    {
        $request->validate(['remarks' => ['required', 'string', 'min:5', 'max:255']]);
        $this->expectPending($loan);
        $loan->update([
            'status' => 'rejected',
            'remarks' => $request->input('remarks'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        AuditLog::record('loan.rejected', $loan);

        return response()->json(['message' => 'Loan rejected.', 'loan' => $loan->fresh(['user', 'account'])->toApiArray()]);
    }

    private function expectPending(Loan $loan): void
    {
        if ($loan->status !== 'pending') {
            throw new BusinessException('This loan has already been reviewed.', 'LOAN_ALREADY_REVIEWED');
        }
    }

    private function amountRules(): array
    {
        return [
            'loan_type' => ['required', Rule::in(array_keys(Loan::RATES))],
            'amount' => ['required', 'numeric', 'min:'.Loan::MIN_AMOUNT, 'max:'.Loan::MAX_AMOUNT],
            'tenure_months' => ['required', 'integer', 'min:'.Loan::MIN_TENURE, 'max:'.Loan::MAX_TENURE],
        ];
    }
}
