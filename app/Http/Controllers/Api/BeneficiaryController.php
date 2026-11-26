<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessException;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Beneficiary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BeneficiaryController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->beneficiaries()->orderBy('name')->get()->map->toApiArray(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'nickname' => ['nullable', 'string', 'max:50'],
            'account_number' => [
                'required', 'digits:12',
                Rule::unique('beneficiaries')->where('user_id', $user->id),
            ],
        ], [
            'account_number.unique' => 'This beneficiary already exists.',
            'account_number.digits' => 'Account number must be exactly 12 digits.',
        ]);

        $target = Account::where('account_number', $data['account_number'])->first();
        if (! $target || ! $target->isActive()) {
            throw new BusinessException('No active QA Nexus account found with this number.', 'BENEFICIARY_ACCOUNT_INVALID');
        }
        if ($target->user_id === $user->id) {
            throw new BusinessException('You cannot add your own account as a beneficiary.', 'BENEFICIARY_OWN_ACCOUNT');
        }

        $beneficiary = $user->beneficiaries()->create($data);
        AuditLog::record('beneficiary.added', $beneficiary, ['account_number' => $data['account_number']]);

        return response()->json(['message' => 'Beneficiary added successfully.', 'beneficiary' => $beneficiary->toApiArray()], 201);
    }

    public function destroy(Request $request, Beneficiary $beneficiary): JsonResponse
    {
        if ($beneficiary->user_id !== $request->user()->id) {
            throw new BusinessException('Beneficiary not found.', 'BENEFICIARY_NOT_FOUND', 404);
        }
        $beneficiary->delete();
        AuditLog::record('beneficiary.deleted', $beneficiary, ['account_number' => $beneficiary->account_number]);

        return response()->json(['message' => 'Beneficiary removed.']);
    }
}
