<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\BusinessException;
use App\Http\Controllers\Api\ApiController;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Plan;
use App\Models\TestCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin configuration of the payment sandbox: gateways, test cards, plans, and payments report. */
class PaymentConfigController extends ApiController
{
    /* ---------------- Gateways ---------------- */

    public function gateways(): JsonResponse
    {
        return response()->json(['data' => PaymentGateway::withCount('testCards')->orderBy('id')->get()->map->toAdminArray()]);
    }

    public function storeGateway(Request $request): JsonResponse
    {
        $gateway = PaymentGateway::create($this->gatewayRules($request));
        AuditLog::record('admin.gateway_created', $gateway, ['code' => $gateway->code]);

        return response()->json(['message' => 'Payment gateway created.', 'gateway' => $gateway->toAdminArray()], 201);
    }

    public function updateGateway(Request $request, PaymentGateway $gateway): JsonResponse
    {
        $gateway->update($this->gatewayRules($request, $gateway));
        AuditLog::record('admin.gateway_updated', $gateway, $request->only(['name', 'fee_percent', 'is_active']));

        return response()->json(['message' => 'Payment gateway updated.', 'gateway' => $gateway->fresh()->toAdminArray()]);
    }

    private function gatewayRules(Request $request, ?PaymentGateway $gateway = null): array
    {
        $partial = $gateway ? 'sometimes' : 'required';
        $data = $request->validate([
            'name' => [$partial, 'string', 'min:3', 'max:60'],
            'code' => [$partial, 'regex:/^[A-Z0-9_]{3,30}$/', Rule::unique('payment_gateways', 'code')->ignore($gateway?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'fee_percent' => [$partial, 'numeric', 'min:0', 'max:10'],
            'api_key' => ['nullable', 'string', 'max:100'],
            'api_secret' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ], ['code.regex' => 'Code must be 3–30 uppercase letters, digits or underscores (e.g. NEXUSPAY).']);

        if (array_key_exists('api_secret', $data) && $data['api_secret'] === null) {
            unset($data['api_secret']); // keep existing secret when the field is left blank
        }

        return $data;
    }

    /* ---------------- Test cards ---------------- */

    public function cards(Request $request): JsonResponse
    {
        $query = TestCard::with(['gateway', 'account.user'])->orderBy('id');
        if ($gw = $request->query('gateway_id')) {
            $query->where('payment_gateway_id', $gw);
        }
        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q->where('card_number', 'like', "%$search%")->orWhere('holder_name', 'like', "%$search%"));
        }

        return $this->paginated($query->paginate($this->perPage()), fn (TestCard $c) => $c->toAdminArray());
    }

    public function storeCard(Request $request): JsonResponse
    {
        $data = $this->cardRules($request);
        $card = TestCard::create($data);
        AuditLog::record('admin.test_card_created', $card, ['last4' => substr($card->card_number, -4)]);

        return response()->json(['message' => 'Test card created.', 'card' => $card->load(['gateway', 'account.user'])->toAdminArray()], 201);
    }

    public function updateCard(Request $request, TestCard $card): JsonResponse
    {
        $card->update($this->cardRules($request, $card));
        AuditLog::record('admin.test_card_updated', $card, $request->only(['behavior', 'is_active']));

        return response()->json(['message' => 'Test card updated.', 'card' => $card->fresh(['gateway', 'account.user'])->toAdminArray()]);
    }

    public function destroyCard(TestCard $card): JsonResponse
    {
        $card->delete();
        AuditLog::record('admin.test_card_deleted', $card, ['last4' => substr($card->card_number, -4)]);

        return response()->json(['message' => 'Test card deleted.']);
    }

    private function cardRules(Request $request, ?TestCard $card = null): array
    {
        if ($request->has('card_number')) {
            $request->merge(['card_number' => preg_replace('/\s+/', '', (string) $request->input('card_number'))]);
        }
        $partial = $card ? 'sometimes' : 'required';
        $gatewayId = $request->input('payment_gateway_id', $card?->payment_gateway_id);

        $data = $request->validate([
            'payment_gateway_id' => [$partial, 'integer', 'exists:payment_gateways,id'],
            'card_number' => [$partial, 'digits:16',
                Rule::unique('test_cards')->where('payment_gateway_id', $gatewayId)->ignore($card?->id)],
            'holder_name' => [$partial, 'string', 'min:3', 'max:100'],
            'expiry_month' => [$partial, 'integer', 'between:1,12'],
            'expiry_year' => [$partial, 'integer', 'between:2000,2099'],
            'cvv' => [$partial, 'digits_between:3,4'],
            'account_number' => [$partial, 'digits:12'],
            'behavior' => ['sometimes', Rule::in(TestCard::BEHAVIORS)],
            'is_active' => ['sometimes', 'boolean'],
        ], ['card_number.unique' => 'This card number already exists for the selected gateway.']);

        if (isset($data['account_number'])) {
            $account = Account::where('account_number', $data['account_number'])->first();
            if (! $account) {
                throw new BusinessException('Linked account number does not exist.', 'ACCOUNT_NOT_FOUND', 422);
            }
            $data['account_id'] = $account->id;
            unset($data['account_number']);
        }

        return $data;
    }

    /* ---------------- Plans ---------------- */

    public function plans(): JsonResponse
    {
        return response()->json(['data' => Plan::orderBy('price')->get()->map->toApiArray()]);
    }

    public function storePlan(Request $request): JsonResponse
    {
        $plan = Plan::create($this->planRules($request));
        AuditLog::record('admin.plan_created', $plan, ['code' => $plan->code]);

        return response()->json(['message' => 'Plan created.', 'plan' => $plan->toApiArray()], 201);
    }

    public function updatePlan(Request $request, Plan $plan): JsonResponse
    {
        $plan->update($this->planRules($request, $plan));
        AuditLog::record('admin.plan_updated', $plan, $request->only(['price', 'is_active']));

        return response()->json(['message' => 'Plan updated.', 'plan' => $plan->fresh()->toApiArray()]);
    }

    private function planRules(Request $request, ?Plan $plan = null): array
    {
        $partial = $plan ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$partial, 'string', 'min:3', 'max:60'],
            'code' => [$partial, 'regex:/^[A-Z0-9_]{3,30}$/', Rule::unique('plans', 'code')->ignore($plan?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'price' => [$partial, 'numeric', 'min:1', 'max:100000'],
            'duration_days' => [$partial, 'integer', 'min:1', 'max:3650'],
            'daily_transfer_limit' => [$partial, 'numeric', 'min:1000', 'max:10000000'],
            'statement_download' => ['sometimes', 'boolean'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ], ['code.regex' => 'Code must be 3–30 uppercase letters, digits or underscores.']);
    }

    /* ---------------- Payments report ---------------- */

    public function payments(Request $request): JsonResponse
    {
        $query = Payment::with(['user', 'plan', 'gateway'])->latest('id');
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($gw = $request->query('gateway_id')) {
            $query->where('payment_gateway_id', $gw);
        }
        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q->where('reference', 'like', "%$search%")
                ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%$search%")));
        }

        $response = $this->paginated($query->paginate($this->perPage()), fn (Payment $p) => $p->toApiArray());
        $payload = $response->getData(true);
        $payload['summary'] = [
            'successful' => Payment::where('status', 'success')->count(),
            'failed' => Payment::where('status', 'failed')->count(),
            'revenue' => (float) Payment::where('status', 'success')->sum('amount'),
            'fees' => (float) Payment::where('status', 'success')->sum('fee'),
        ];

        return response()->json($payload);
    }
}
