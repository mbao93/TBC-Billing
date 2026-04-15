<?php

namespace App\Http\Controllers;

use App\Models\Advert;
use App\Models\BillingProfile;
use App\Models\Payment;
use App\Models\PricingRule;
use App\Services\GePGService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;

class AdvertController extends Controller
{
    public function __construct(
        protected GePGService $gepg
    ) {}

    #[OA\Get(
        path: "/adverts",
        summary: "List adverts",
        description: "Retrieve adverts with optional filters. Requires adverts.view permission.",
        tags: ["Adverts"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "user_id", in: "query", required: false, schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "status", in: "query", required: false, schema: new OA\Schema(type: "string", enum: ["pending", "active", "rejected", "expired"])),
        ],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function index(Request $request)
    {
        $query = Advert::with(['user', 'pricingRule', 'payment']);

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json(['success' => true, 'data' => $query->latest()->get()]);
    }

    #[OA\Get(
        path: "/adverts/{id}",
        summary: "Get advert",
        description: "Retrieve an advert by ID. Requires adverts.view permission.",
        tags: ["Adverts"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function show(string $id)
    {
        $advert = Advert::with(['user', 'pricingRule', 'payment'])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $advert]);
    }

    #[OA\Post(
        path: "/adverts",
        summary: "Create advert and initiate payment",
        description: "Create an advert and initiate payment. Requires adverts.create permission.",
        tags: ["Adverts"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["user_id", "billing_profile_id", "pricing_rule_id", "type"],
                properties: [
                    new OA\Property(property: "user_id", type: "integer", example: 6),
                    new OA\Property(property: "billing_profile_id", type: "integer", example: 1),
                    new OA\Property(property: "pricing_rule_id", type: "integer", example: 20),
                    new OA\Property(property: "type", type: "string", enum: ["video", "still_picture"]),
                    new OA\Property(property: "format", type: "string", nullable: true, example: "mp4"),
                    new OA\Property(property: "size_bytes", type: "integer", nullable: true, example: 5000000),
                    new OA\Property(property: "comment", type: "string", nullable: true),
                    new OA\Property(property: "media_url", type: "string", nullable: true),
                    new OA\Property(property: "payment_method", type: "string", enum: ["mobile_money", "bank", "card"]),
                ]
            )
        ),
        responses: [new OA\Response(response: 201, description: "Created")]
    )]
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'billing_profile_id' => 'required|exists:billing_profiles,id',
            'pricing_rule_id' => 'required|exists:pricing_rules,id',
            'type' => 'required|in:video,still_picture',
            'format' => 'nullable|string|max:20',
            'size_bytes' => 'nullable|integer|min:0',
            'comment' => 'nullable|string',
            'media_url' => 'nullable|string|max:255',
            'payment_method' => 'nullable|string|in:mobile_money,bank,card',
        ]);

        $profile = BillingProfile::findOrFail($validated['billing_profile_id']);
        if ((int) $profile->user_id !== (int) $validated['user_id']) {
            return response()->json(['success' => false, 'message' => 'Billing profile does not belong to user.'], 422);
        }

        $rule = PricingRule::findOrFail($validated['pricing_rule_id']);
        if ($rule->model !== 'advert' || !$rule->is_active) {
            return response()->json(['success' => false, 'message' => 'Pricing rule is not valid for adverts.'], 422);
        }

        if ($validated['type'] === 'video' && isset($validated['size_bytes']) && $validated['size_bytes'] < 4 * 1024 * 1024) {
            return response()->json(['success' => false, 'message' => 'Video advert size must be at least 4MB.'], 422);
        }

        if ($validated['type'] === 'still_picture') {
            if (!empty($validated['format']) && strtolower($validated['format']) !== 'png') {
                return response()->json(['success' => false, 'message' => 'Still picture format must be PNG.'], 422);
            }
            if (isset($validated['size_bytes']) && $validated['size_bytes'] < 1024 * 1024) {
                return response()->json(['success' => false, 'message' => 'Still picture size must be at least 1MB.'], 422);
            }
        }

        $advert = Advert::create([
            'user_id' => $validated['user_id'],
            'type' => $validated['type'],
            'format' => $validated['format'] ?? null,
            'size_bytes' => $validated['size_bytes'] ?? null,
            'comment' => $validated['comment'] ?? null,
            'pricing_rule_id' => $rule->id,
            'status' => 'pending',
            'media_url' => $validated['media_url'] ?? null,
        ]);

        $payment = Payment::create([
            'user_id' => $validated['user_id'],
            'billing_profile_id' => $validated['billing_profile_id'],
            'amount' => $rule->amount,
            'currency' => $rule->currency,
            'status' => 'pending',
            'payment_method' => $validated['payment_method'] ?? null,
            'metadata' => [
                'type' => 'advert',
                'advert_id' => $advert->id,
                'duration_days' => $rule->duration_days,
            ],
        ]);

        $advert->update(['payment_id' => $payment->id]);

        try {
            $result = $this->gepg->requestControlNumber($payment);
        } catch (\Throwable $e) {
            Log::error('Advert GePG request failed', ['payment_id' => $payment->id, 'error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Failed to obtain control number.'], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'Advert created and payment initiated.',
            'data' => [
                'advert' => $advert->fresh(['pricingRule']),
                'payment_id' => $payment->id,
                'status' => $payment->status,
                ...$result,
            ],
        ], 201);
    }

    #[OA\Put(
        path: "/adverts/{id}",
        summary: "Update advert",
        description: "Update advert status or metadata. Requires adverts.update permission.",
        tags: ["Adverts"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "status", type: "string", enum: ["pending", "active", "rejected", "expired"]),
                    new OA\Property(property: "comment", type: "string"),
                    new OA\Property(property: "media_url", type: "string"),
                ]
            )
        ),
        responses: [new OA\Response(response: 200, description: "Updated")]
    )]
    public function update(Request $request, string $id)
    {
        $advert = Advert::findOrFail($id);
        $validated = $request->validate([
            'status' => 'nullable|in:pending,active,rejected,expired',
            'comment' => 'nullable|string',
            'media_url' => 'nullable|string|max:255',
        ]);

        $advert->update($validated);
        return response()->json(['success' => true, 'data' => $advert]);
    }
}
