<?php

namespace App\Http\Controllers;

use App\Events\RefundProcessed;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use OpenApi\Attributes as OA;

class RefundController extends Controller
{
    #[OA\Get(
        path: "/refunds",
        summary: "List refunds",
        description: "Retrieve refunds. Requires refunds.view permission.",
        tags: ["Refunds"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "status", in: "query", required: false, schema: new OA\Schema(type: "string", enum: ["pending", "approved", "rejected"])),
        ],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function index(Request $request)
    {
        $query = Refund::with(['payment', 'requester', 'approver']);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        return response()->json(['success' => true, 'data' => $query->latest()->get()]);
    }

    #[OA\Post(
        path: "/refunds",
        summary: "Create refund request",
        description: "Create refund request. Requires refunds.create permission.",
        tags: ["Refunds"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["payment_id", "amount"],
                properties: [
                    new OA\Property(property: "payment_id", type: "integer", example: 1),
                    new OA\Property(property: "amount", type: "number", example: 1000),
                    new OA\Property(property: "type", type: "string", enum: ["full", "partial"]),
                    new OA\Property(property: "reason", type: "string"),
                    new OA\Property(property: "notes", type: "string"),
                ]
            )
        ),
        responses: [new OA\Response(response: 201, description: "Created")]
    )]
    public function store(Request $request)
    {
        $user = JWTAuth::parseToken()->authenticate();

        $validated = $request->validate([
            'payment_id' => 'required|exists:payments,id',
            'amount' => 'required|numeric|min:0.01',
            'type' => 'nullable|in:full,partial',
            'reason' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $payment = Payment::findOrFail($validated['payment_id']);
        if ($validated['type'] === 'full' && (float) $validated['amount'] !== (float) $payment->amount) {
            return response()->json(['success' => false, 'message' => 'Full refund amount must match payment amount.'], 422);
        }

        $refund = Refund::create([
            'payment_id' => $payment->id,
            'amount' => $validated['amount'],
            'type' => $validated['type'] ?? 'full',
            'status' => 'pending',
            'requested_by' => $user->id,
            'reason' => $validated['reason'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json(['success' => true, 'data' => $refund], 201);
    }

    #[OA\Get(
        path: "/refunds/{id}",
        summary: "Get refund",
        description: "Retrieve refund by ID. Requires refunds.view permission.",
        tags: ["Refunds"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function show(string $id)
    {
        $refund = Refund::with(['payment', 'requester', 'approver'])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $refund]);
    }

    #[OA\Post(
        path: "/refunds/{id}/approve",
        summary: "Approve refund",
        description: "Approve refund request. Requires refunds.approve permission.",
        tags: ["Refunds"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [new OA\Response(response: 200, description: "Approved")]
    )]
    public function approve(string $id)
    {
        $user = JWTAuth::parseToken()->authenticate();
        $refund = Refund::findOrFail($id);

        $refund->update([
            'status' => 'approved',
            'approved_by' => $user->id,
        ]);

        event(new RefundProcessed($refund));

        return response()->json(['success' => true, 'data' => $refund]);
    }

    #[OA\Post(
        path: "/refunds/{id}/reject",
        summary: "Reject refund",
        description: "Reject refund request. Requires refunds.approve permission.",
        tags: ["Refunds"],
        security: [["bearerAuth" => []]],
        parameters: [new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"))],
        responses: [new OA\Response(response: 200, description: "Rejected")]
    )]
    public function reject(Request $request, string $id)
    {
        $user = JWTAuth::parseToken()->authenticate();
        $refund = Refund::findOrFail($id);

        $validated = $request->validate([
            'notes' => 'nullable|string',
        ]);

        $refund->update([
            'status' => 'rejected',
            'approved_by' => $user->id,
            'notes' => $validated['notes'] ?? $refund->notes,
        ]);

        event(new RefundProcessed($refund));

        return response()->json(['success' => true, 'data' => $refund]);
    }
}
