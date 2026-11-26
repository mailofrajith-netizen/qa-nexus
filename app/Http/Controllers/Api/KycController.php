<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessException;
use App\Models\AuditLog;
use App\Models\KycSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KycController extends ApiController
{
    private const ID_PATTERNS = [
        'PAN' => ['/^[A-Z]{5}[0-9]{4}[A-Z]$/', 'PAN must look like ABCDE1234F.'],
        'AADHAAR' => ['/^\d{12}$/', 'Aadhaar must be exactly 12 digits.'],
        'PASSPORT' => ['/^[A-Z][0-9]{7}$/', 'Passport number must look like A1234567.'],
    ];

    /** Customer: current KYC status and latest submission. */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'kyc_status' => $user->kyc_status,
            'submission' => $user->latestKyc?->toApiArray(),
        ]);
    }

    /** Customer: submit (or re-submit after rejection) KYC details. */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->kyc_status === 'verified') {
            throw new BusinessException('KYC is already verified.', 'KYC_ALREADY_VERIFIED');
        }
        if ($user->kyc_status === 'pending') {
            throw new BusinessException('KYC is already submitted and awaiting review.', 'KYC_ALREADY_SUBMITTED');
        }

        $data = $request->validate([
            'id_type' => ['required', Rule::in(KycSubmission::ID_TYPES)],
            'id_number' => ['required', 'string', 'max:30'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString(), 'after:1900-01-01'],
            'address' => ['required', 'string', 'min:10', 'max:255'],
            'city' => ['required', 'string', 'min:2', 'max:100'],
            'postal_code' => ['required', 'regex:/^\d{6}$/'],
        ], [
            'date_of_birth.before_or_equal' => 'You must be at least 18 years old.',
            'postal_code.regex' => 'Postal code must be 6 digits.',
        ]);

        $data['id_number'] = strtoupper(trim($data['id_number']));
        [$pattern, $msg] = self::ID_PATTERNS[$data['id_type']];
        if (! preg_match($pattern, $data['id_number'])) {
            return response()->json(['message' => $msg, 'errors' => ['id_number' => [$msg]]], 422);
        }

        $submission = DB::transaction(function () use ($user, $data) {
            $submission = $user->kycSubmissions()->create($data + ['status' => 'pending']);
            $user->update(['kyc_status' => 'pending']);

            return $submission;
        });
        AuditLog::record('kyc.submitted', $submission);

        return response()->json(['message' => 'KYC submitted for verification.', 'submission' => $submission->toApiArray()], 201);
    }

    /** Officer: list submissions, filter by ?status=pending|verified|rejected */
    public function index(Request $request): JsonResponse
    {
        $query = KycSubmission::with('user')->latest();
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($search = $request->query('search')) {
            $query->whereHas('user', fn ($q) => $q->where('name', 'like', "%$search%")->orWhere('email', 'like', "%$search%"));
        }

        return $this->paginated($query->paginate($this->perPage()), fn (KycSubmission $k) => $k->toApiArray());
    }

    public function approve(Request $request, KycSubmission $kyc): JsonResponse
    {
        return $this->review($request, $kyc, 'verified');
    }

    public function reject(Request $request, KycSubmission $kyc): JsonResponse
    {
        $request->validate(['remarks' => ['required', 'string', 'min:5', 'max:255']]);

        return $this->review($request, $kyc, 'rejected');
    }

    private function review(Request $request, KycSubmission $kyc, string $status): JsonResponse
    {
        if ($kyc->status !== 'pending') {
            throw new BusinessException('This KYC submission has already been reviewed.', 'KYC_ALREADY_REVIEWED');
        }

        DB::transaction(function () use ($request, $kyc, $status) {
            $kyc->update([
                'status' => $status,
                'remarks' => $request->input('remarks'),
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
            $kyc->user->update(['kyc_status' => $status]);
        });
        AuditLog::record('kyc.'.$status, $kyc, ['customer_id' => $kyc->user_id]);

        return response()->json([
            'message' => $status === 'verified' ? 'KYC verified.' : 'KYC rejected.',
            'submission' => $kyc->fresh('user')->toApiArray(),
        ]);
    }
}
