<?php

namespace App\Http\Controllers;

use App\Models\BillingProfile;
use App\Models\Payment;
use App\Models\SubscriptionType;
use App\Services\GePGService;
use App\Services\InvoiceReceiptService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;

class PaymentController extends Controller
{
    public function __construct(
        protected GePGService $gepg
    ) {}

    #[OA\Get(
        path: "/payments",
        summary: "List payments",
        description: "Retrieve payments with optional filters. Requires payments.view permission.",
        tags: ["Payments"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "user_id", in: "query", required: false, schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "billing_profile_id", in: "query", required: false, schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "status", in: "query", required: false, schema: new OA\Schema(type: "string")),
        ],
        responses: [
            new OA\Response(response: 200, description: "Success", content: new OA\JsonContent(properties: [
                new OA\Property(property: "success", type: "boolean", example: true),
                new OA\Property(property: "data", type: "array", items: new OA\Items(type: "object")),
            ])),
        ]
    )]
    public function index(Request $request)
    {
        $query = Payment::with(['user', 'billingProfile', 'invoice', 'receipt']);

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->has('billing_profile_id')) {
            $query->where('billing_profile_id', $request->billing_profile_id);
        }
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $payments = $query->latest()->get();

        return response()->json(['success' => true, 'data' => $payments]);
    }

    /**
     * Initiate payment: create pending payment, request GePG control number.
     * Expects subscription_type_id when paying for a subscription.
     */
    #[OA\Post(
        path: "/payments/initiate",
        summary: "Initiate a payment",
        description: "Create a pending payment and request a GePG control number. Requires payments.initiate permission.",
        tags: ["Payments"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["user_id", "billing_profile_id", "amount"],
                properties: [
                    new OA\Property(property: "user_id", type: "integer", example: 6),
                    new OA\Property(property: "billing_profile_id", type: "integer", example: 1),
                    new OA\Property(property: "amount", type: "number", format: "float", example: 7000),
                    new OA\Property(property: "currency", type: "string", example: "TZS"),
                    new OA\Property(property: "payment_method", type: "string", enum: ["mobile_money", "bank", "card"]),
                    new OA\Property(property: "subscription_type_id", type: "integer", nullable: true, example: 2),
                    new OA\Property(property: "metadata", type: "object", nullable: true, properties: [
                        new OA\Property(property: "national_id", type: "string", example: "19890912111010000221"),
                        new OA\Property(property: "cust_id", type: "string", example: "19890912111010000221"),
                        new OA\Property(property: "cust_id_typ", type: "string", example: "1"),
                        new OA\Property(property: "cust_tin", type: "string", example: "190724719"),
                        new OA\Property(property: "cust_accnt", type: "string", example: "19890912111010000221"),
                        new OA\Property(property: "cust_cell_num", type: "string", example: "255739309394"),
                        new OA\Property(property: "description", type: "string", example: "Payment for service"),
                    ]),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Initiated", content: new OA\JsonContent(properties: [
                new OA\Property(property: "success", type: "boolean", example: true),
                new OA\Property(property: "message", type: "string"),
                new OA\Property(property: "data", type: "object"),
            ])),
            new OA\Response(response: 422, description: "Validation error"),
            new OA\Response(response: 502, description: "GePG error"),
        ]
    )]
    public function initiate(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'billing_profile_id' => 'required|exists:billing_profiles,id',
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'nullable|string|size:3',
            'payment_method' => 'nullable|string|in:mobile_money,bank,card',
            'subscription_type_id' => 'nullable|exists:subscription_types,id',
            'metadata' => 'nullable|array',
            'metadata.national_id' => 'nullable|string',
            'metadata.cust_id' => 'nullable|string',
            'metadata.cust_id_typ' => 'nullable|string',
            'metadata.cust_tin' => 'nullable|string',
            'metadata.cust_accnt' => 'nullable|string',
            'metadata.cust_cell_num' => 'nullable|string',
            'metadata.description' => 'nullable|string',
        ]);

        $profile = BillingProfile::findOrFail($validated['billing_profile_id']);
        if ((int) $profile->user_id !== (int) $validated['user_id']) {
            return response()->json(['success' => false, 'message' => 'Billing profile does not belong to user.'], 422);
        }

        $metadata = array_filter([
            'subscription_type_id' => $validated['subscription_type_id'] ?? null,
            ...($validated['metadata'] ?? []),
        ], static fn ($value) => $value !== null && $value !== '');

        $payment = Payment::create([
            'user_id' => $validated['user_id'],
            'billing_profile_id' => $validated['billing_profile_id'],
            'amount' => $validated['amount'],
            'currency' => $validated['currency'] ?? config('gepg.currency', 'TZS'),
            'status' => 'pending',
            'payment_method' => $validated['payment_method'] ?? null,
            'metadata' => $metadata ?: null,
        ]);

          try {
                    $result = $this->gepg->requestControlNumber($payment);
                } catch (\Throwable $e) {

                    Log::error('🚨 GEPG ERROR', [
                        'payment_id' => $payment->id,
                        'error' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                        'trace' => $e->getTraceAsString(),
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'GePG request failed',
                        'error' => $e->getMessage(),
                        'debug' => [
                            'file' => $e->getFile(),
                            'line' => $e->getLine(),
                        ]
                    ], 500);
                }
        return response()->json([
            'success' => true,
            'message' => ($result['status'] ?? '') === 'pending_control_number'
                ? 'Payment initiated. Awaiting control number callback from GePG.'
                : 'Payment initiated. Use control number to complete payment.',
            'data' => [
                'payment_id' => $payment->id,
                'status' => $payment->status,
                ...$result,
            ],
        ], 201);
    }

    #[OA\Get(
        path: "/payments/{id}",
        summary: "Get payment details",
        description: "Retrieve payment details by ID. Requires payments.view permission.",
        tags: ["Payments"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer")),
        ],
        responses: [
            new OA\Response(response: 200, description: "Success", content: new OA\JsonContent(properties: [
                new OA\Property(property: "success", type: "boolean", example: true),
                new OA\Property(property: "data", type: "object"),
            ])),
            new OA\Response(response: 404, description: "Not found"),
        ]
    )]
    public function show(string $id)
    {
        $payment = Payment::with(['user', 'billingProfile', 'invoice', 'receipt'])->findOrFail($id);

        return response()->json(['success' => true, 'data' => $payment]);
    }

    /**
     * Retry failed payment: request new GePG control number.
     */
    #[OA\Post(
        path: "/payments/{id}/retry",
        summary: "Retry failed payment",
        description: "Retry a failed payment and get a new control number. Requires payments.retry permission.",
        tags: ["Payments"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer")),
        ],
        responses: [
            new OA\Response(response: 200, description: "Success", content: new OA\JsonContent(properties: [
                new OA\Property(property: "success", type: "boolean", example: true),
                new OA\Property(property: "data", type: "object"),
            ])),
            new OA\Response(response: 422, description: "Only failed payments can be retried"),
        ]
    )]
    public function retry(string $id)
    {
        $payment = Payment::findOrFail($id);

        if ($payment->status !== 'failed') {
            return response()->json([
                'success' => false,
                'message' => 'Only failed payments can be retried.',
            ], 422);
        }

        $payment->update(['status' => 'pending', 'gepg_control_number' => null, 'gepg_reference' => null, 'gepg_response' => null]);

        try {
            $result = $this->gepg->requestControlNumber($payment);
        } catch (\Throwable $e) {
            Log::error('GePG retry failed', ['payment_id' => $payment->id, 'error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to obtain control number. Please try again.',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'Retry initiated. Use new control number to pay.',
            'data' => [
                'payment_id' => $payment->id,
                'status' => $payment->status,
                ...$result,
            ],
        ]);
    }

    /**
     * GePG webhook/callback – public, no auth. Process confirmation and create invoice/receipt/subscription.
     */
   
 #[OA\Post(
    path: "/payments/callback",
    summary: "GePG callback",
    description: "Public webhook endpoint for GePG payment confirmation.",
    tags: ["Payments"],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: "application/xml",
            schema: new OA\Schema(
                xml: new OA\Xml(name: "Gepg"),
                properties: [
                    new OA\Property(
                        property: "BillTrxInf",
                        type: "object",
                        xml: new OA\Xml(name: "BillTrxInf"),
                        properties: [
                            new OA\Property(
                                property: "BillId",
                                type: "string",
                                example: "44"
                            ),
                            new OA\Property(
                                property: "ControlNumber",
                                type: "string",
                                example: "991234567890"
                            ),
                            new OA\Property(
                                property: "TrxSts",
                                type: "string",
                                example: "SUCCESS"
                            ),
                        ]
                    )
                ]
            )
        )
    ),
    responses: [
        new OA\Response(response: 200, description: "Processed"),
        new OA\Response(response: 400, description: "Invalid callback payload"),
    ]
)]
public function callback(Request $request)
{
    $raw = trim((string) $request->getContent());

    Log::info('📥 GEPG CALLBACK RECEIVED', [
        'raw' => $raw
    ]);

    try {

    // ==============================
    // 1️⃣ PARSE XML OR JSON (SAFE)
    // ==============================
    $data = [];

    if (str_starts_with($raw, '<')) {

        libxml_use_internal_errors(true);

        $xml = simplexml_load_string($raw, \SimpleXMLElement::class, LIBXML_NOCDATA);

        if ($xml === false) {

            Log::warning('⚠️ XML PARSE FAILED', [
                'errors' => array_map(fn($e) => trim($e->message), libxml_get_errors()),
                'raw' => $raw
            ]);

            libxml_clear_errors();

            // fallback: don't break flow
            $data = [];

        } else {

            $json = json_encode($xml);
            $data = json_decode($json, true);

            Log::info('📊 XML PARSED SUCCESSFULLY', $data);
        }

    } else {

        $data = $request->all();

        Log::info('📊 JSON CALLBACK RECEIVED', $data);
    }

        Log::info('📊 GEPG CALLBACK PARSED', $data);
    
        // ==============================
        // 2️⃣ CONTROL NUMBER
        // ==============================
        if (
            (isset($data['ControlNumber']) || isset($data['controlNumber'])) &&
            (isset($data['BillId']) || isset($data['billId']))
        ) {

            $control = $data['ControlNumber'] ?? $data['controlNumber'];
            $billId  = $data['BillId'] ?? $data['billId'];

           $payment = Payment::find($billId);

            if ($payment && !$payment->gepg_control_number) {

                $payment->update([
                    'gepg_control_number' => $control,
                    'status' => 'control_number_received'
                ]);

                Log::info('✅ CONTROL NUMBER SAVED', [
                    'payment_id' => $payment->id,
                    'control_number' => $control
                ]);
            }
        }

        // ==============================
        // 3️⃣ PAYMENT STATUS
        // ==============================
       
        // $trx = $data['BillTrxInf'] ?? null;

        // if ($trx) {

        //     $billId = $trx['BillId'] ?? null;
        //     $control = $trx['ControlNumber'] ?? null;
        //     $status = $trx['TrxSts'] ?? null;

        //     if ($control) {

        //         $payment = Payment::where('gepg_control_number', $control)->first();

        //         if ($payment) {

        //             $finalStatus = strtoupper($status) === 'SUCCESS'
        //                 ? 'paid'
        //                 : 'failed';

        //             $payment->update([
        //                 'status' => $finalStatus
        //             ]);

        //             Log::info('💰 PAYMENT UPDATED (BillTrxInf)', [
        //                 'payment_id' => $payment->id,
        //                 'control' => $control,
        //                 'status' => $finalStatus
        //             ]);
        //         }
        //     }
        // }
        // ==============================
        // 3️⃣ PAYMENT STATUS (SECURE)
        // ==============================

       $trx = $data['BillTrxInf'] ?? null;

        // handle array-wrapped XML
        if (is_array($trx) && isset($trx[0])) {
            $trx = $trx[0];
        }

        if ($trx) {

            $control = $trx['ControlNumber'] ?? null;
            $status  = $trx['TrxSts'] ?? null;
            $amount  = $trx['PaidAmt'] ?? null;

            Log::info('DEBUG EXTRACTED TRX', [
                'control' => $control,
                'status' => $status,
                'amount' => $amount
            ]);

            if ($control) {

                $payment = Payment::where('gepg_control_number', $control)->first();

                Log::info('DEBUG PAYMENT FOUND', [
                    'found' => $payment ? true : false
                ]);

                if ($payment) {

                    // duplicate check
                    if ($payment->status === 'paid') {
                        return;
                    }

                    // amount check
                    if ($amount && (float)$payment->amount !== (float)$amount) {
                        Log::warning('❌ AMOUNT MISMATCH');
                        return;
                    }

                $newStatus = strtoupper($status) === 'SUCCESS' ? 'paid' : 'failed';

                if ($payment->status !== $newStatus) {

                    $payment->status = $newStatus;

                    if ($newStatus === 'paid') {
                        $payment->paid_at = now();
                    }

                    $payment->save();

                    Log::info('✅ PAYMENT UPDATED + TIMESTAMP', [
                        'payment_id' => $payment->id,
                        'status' => $newStatus
                    ]);

                    
                }
                }

            }
        }
        // ==============================
        // 4️⃣ OPTIONAL SERVICE CALL
        // ==============================
        try {
            $this->gepg->processCallback($data);
        } catch (\Throwable $e) {
            Log::warning('GePG service processing skipped', [
                'error' => $e->getMessage()
            ]);
        }

    // ==============================
    // ✅ 5️⃣ RETURN GEPG ACK (FIXED)
    // ==============================
    
    // 1️⃣ Build body (NO spaces, NO line breaks)
    $ackBody = '<billSubResAck>'
        . '<AckId>' . time() . '</AckId>'
        . '<ResId>' . ($data['billSubRes']['BillHdr']['ResId'] ?? '') . '</ResId>'
        . '<AckStsCode>7101</AckStsCode>'
        . '<AckStsDesc>Successful</AckStsDesc>'
        . '</billSubResAck>';

    // 2️⃣ Sign EXACT body
    $signature = app(GePGService::class)->signXml($ackBody);

    // 3️⃣ Build final XML (NO formatting issues)
    $ackXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Gepg>'
        . $ackBody
        . '<signature>' . $signature . '</signature>'
        . '</Gepg>';

    // 4️⃣ Debug log
    Log::info('📤 FINAL ACK SENT TO GEPG', [
        'xml' => $ackXml
    ]);

    // 5️⃣ Return
    return response($ackXml, 200)
        ->header('Content-Type', 'application/xml');
        } catch (\Throwable $e) {

            Log::error('🚨 CALLBACK ERROR', [
                'error' => $e->getMessage(),
                'raw' => $raw
            ]);

        
      // Even on error → MUST return XML
      $errorBody = '<billSubResAck>'
    . '<AckId>' . time() . '</AckId>'
    . '<ResId>' . ($data['billSubRes']['BillHdr']['ResId'] ?? '') . '</ResId>'
    . '<AckStsCode>7202</AckStsCode>'
    . '<AckStsDesc>FAILED</AckStsDesc>'
    . '</billSubResAck>';

$signature = app(GePGService::class)->signXml($errorBody);

$errorXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Gepg>'
    . $errorBody
    . '<signature>' . $signature . '</signature>'
    . '</Gepg>';

return response($errorXml, 200)
    ->header('Content-Type', 'application/xml');
            }
        }
public function reconciliation(Request $request)
{
    try {
        $raw = trim((string) $request->getContent());

        Log::info('📥 GEPG RECONCILIATION RECEIVED', [
            'raw' => $raw,
        ]);

        // Parse XML
        $data = @simplexml_load_string($raw, \SimpleXMLElement::class, LIBXML_NOCDATA);

        if ($data === false) {
            throw new \RuntimeException('Invalid XML received from GePG reconciliation.');
        }

        $json = json_encode($data);
        $parsed = json_decode($json, true);

        Log::info('📊 GEPG RECONCILIATION PARSED', $parsed);

        // OPTIONAL: loop transactions if exist
        // (depends on GePG structure)
        // Example:
        // foreach ($parsed['transactions'] ?? [] as $txn) {
        //     // match with your payments
        // }

        // Respond with ACK (IMPORTANT for GePG)
        return response()->xml([
            'status' => 'success',
            'message' => 'Reconciliation received'
        ]);

    } catch (\Throwable $e) {

        Log::error('🚨 GEPG RECONCILIATION ERROR', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);

        return response()->xml([
            'status' => 'error',
            'message' => $e->getMessage()
        ], 500);
    }
}
// private function xmlResponse(array $data, int $status = 200)
// {
//     $xml = new \SimpleXMLElement('<response/>');

//     foreach ($data as $key => $value) {
//         $xml->addChild($key, htmlspecialchars((string)$value));
//     }

//     return response($xml->asXML(), $status)
//         ->header('Content-Type', 'application/xml');
// }
}
