<?php

namespace App\Http\Controllers\Api;

use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Plan;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Customer-facing: plans, checkout, payment history, current subscription. */
class PaymentController extends ApiController
{
    public function __construct(private PaymentService $payments) {}

    public function plans(): JsonResponse
    {
        return response()->json(['data' => Plan::where('is_active', true)->orderBy('price')->get()->map->toApiArray()]);
    }

    public function gateways(): JsonResponse
    {
        return response()->json(['data' => PaymentGateway::where('is_active', true)->orderBy('name')->get()->map->toPublicArray()]);
    }

    public function subscription(Request $request): JsonResponse
    {
        $user = $request->user();
        $sub = $user->activeSubscription();

        return response()->json([
            'is_premium' => $sub !== null,
            'subscription' => $sub?->toApiArray(),
            'daily_transfer_limit' => $user->dailyTransferLimit(),
        ]);
    }

    /**
     * POST /payments
     * { plan_id, gateway_code, card_number, card_holder, expiry_month, expiry_year, cvv }
     * 201 → success; 402 → card declined/failed (payment record still created).
     */
    public function store(Request $request): JsonResponse
    {
        $request->merge(['card_number' => preg_replace('/\s+/', '', (string) $request->input('card_number'))]);

        $data = $request->validate([
            'plan_id' => ['required', 'integer'],
            'gateway_code' => ['required', 'string', 'max:30'],
            'card_number' => ['required', 'digits:16'],
            'card_holder' => ['required', 'string', 'min:3', 'max:100'],
            'expiry_month' => ['required', 'integer', 'between:1,12'],
            'expiry_year' => ['required', 'integer', 'digits:4'],
            'cvv' => ['required', 'digits_between:3,4'],
        ], [
            'card_number.digits' => 'Card number must be 16 digits.',
            'cvv.digits_between' => 'CVV must be 3 or 4 digits.',
        ]);

        $payment = $this->payments->purchasePlan($request->user(), $data);

        if ($payment->status === 'success') {
            return response()->json([
                'message' => 'Payment successful. Your premium plan is now active.',
                'payment' => $payment->toApiArray(),
                'subscription' => $request->user()->activeSubscription()?->toApiArray(),
            ], 201);
        }

        return response()->json([
            'message' => $payment->failure_message,
            'error_code' => $payment->failure_code,
            'payment' => $payment->toApiArray(),
        ], 402);
    }

    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->payments()->with(['plan', 'gateway'])->latest('id');
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return $this->paginated($query->paginate($this->perPage()), fn (Payment $p) => $p->toApiArray());
    }

    public function show(Request $request, string $reference): JsonResponse
    {
        $payment = $request->user()->payments()->with(['plan', 'gateway'])->where('reference', $reference)->first();
        if (! $payment) {
            return response()->json(['message' => 'Payment not found.', 'error_code' => 'PAYMENT_NOT_FOUND'], 404);
        }

        return response()->json(['payment' => $payment->toApiArray()]);
    }
}
