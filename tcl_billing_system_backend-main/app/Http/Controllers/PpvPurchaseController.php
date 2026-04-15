<?php

namespace App\Http\Controllers;

use App\Models\BillingProfile;
use App\Models\Payment;
use App\Models\PpvPurchase;
use App\Models\PricingRule;
use App\Services\GePGService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;

class PpvPurchaseController extends Controller
{
    public function __construct(
        protected GePGService $gepg
    ) {}

    #[OA\Get(
        path: "/ppv-purchases",
        summary: "List PPV purchases",
        description: "Retrieve PPV purchases with optional filters. Requires ppv-purchases.view permission.",
        tags: ["PPV"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "user_id", in: "query", required: false, schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "status", in: "query", required: false, schema: new OA\Schema(type: "string", enum: ["active", "expired", "cancelled"])),
            new OA\Parameter(name: "content_category_id", in: "query", required: false, schema: new OA\Schema(type: "integer")),
        ],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function index(Request $request)
    {
        $query = PpvPurchase::with(['user', 'payment', 'contentCategory']);

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('content_category_id')) {
            $query->where('content_category_id', $request->content_category_id);
        }

        return response()->json(['success' => true, 'data' => $query->latest()->get()]);
    }

    #[OA\Get(
        path: "/ppv-purchases/{id}",
        summary: "Get PPV purchase",
        description: "Retrieve a PPV purchase by ID. Requires ppv-purchases.view permission.",
        tags: ["PPV"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function show(string $id)
    {
        $purchase = PpvPurchase::with(['user', 'payment', 'contentCategory'])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $purchase]);
    }

    #[OA\Post(
        path: "/ppv-purchases/initiate",
        summary: "Initiate PPV payment",
        description: "Initiate a PPV payment and get control number. Requires ppv-purchases.create permission.",
        tags: ["PPV"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["user_id", "billing_profile_id", "pricing_rule_id"],
                properties: [
                    new OA\Property(property: "user_id", type: "integer", example: 6),
                    new OA\Property(property: "billing_profile_id", type: "integer", example: 1),
                    new OA\Property(property: "pricing_rule_id", type: "integer", example: 10),
                    new OA\Property(property: "content_category_id", type: "integer", nullable: true, example: 3),
                    new OA\Property(property: "content_id", type: "string", nullable: true, example: "VIDEO-123"),
                    new OA\Property(property: "payment_method", type: "string", enum: ["mobile_money", "bank", "card"]),
                ]
            )
        ),
        responses: [new OA\Response(response: 201, description: "Initiated")]
    )]
    public function initiate(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'billing_profile_id' => 'required|exists:billing_profiles,id',
            'pricing_rule_id' => 'required|exists:pricing_rules,id',
            'content_category_id' => 'nullable|exists:content_categories,id',
            'content_id' => 'nullable|string|max:255',
            'payment_method' => 'nullable|string|in:mobile_money,bank,card',
        ]);

        $profile = BillingProfile::findOrFail($validated['billing_profile_id']);
        if ((int) $profile->user_id !== (int) $validated['user_id']) {
            return response()->json(['success' => false, 'message' => 'Billing profile does not belong to user.'], 422);
        }

        $rule = PricingRule::findOrFail($validated['pricing_rule_id']);
        if ($rule->model !== 'ppv' || !$rule->is_active) {
            return response()->json(['success' => false, 'message' => 'Pricing rule is not valid for PPV.'], 422);
        }

        $payment = Payment::create([
            'user_id' => $validated['user_id'],
            'billing_profile_id' => $validated['billing_profile_id'],
            'amount' => $rule->amount,
            'currency' => $rule->currency,
            'status' => 'pending',
            'payment_method' => $validated['payment_method'] ?? null,
            'metadata' => [
                'type' => 'ppv',
                'pricing_rule_id' => $rule->id,
                'duration_minutes' => $rule->duration_minutes,
                'content_category_id' => $validated['content_category_id'] ?? null,
                'content_id' => $validated['content_id'] ?? null,
            ],
        ]);

        try {
            $result = $this->gepg->requestControlNumber($payment);
        } catch (\Throwable $e) {
            Log::error('PPV GePG request failed', ['payment_id' => $payment->id, 'error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Failed to obtain control number.'], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'PPV payment initiated.',
            'data' => [
                'payment_id' => $payment->id,
                'status' => $payment->status,
                ...$result,
            ],
        ], 201);
    }
}
