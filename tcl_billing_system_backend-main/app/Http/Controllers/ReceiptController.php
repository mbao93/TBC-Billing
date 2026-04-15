<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use Barryvdh\DomPDF\Facade\Pdf as PdfFacade;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ReceiptController extends Controller
{
    #[OA\Get(
        path: "/receipts",
        summary: "List receipts",
        description: "Retrieve receipts with optional filters. Requires receipts.view permission.",
        tags: ["Receipts"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "payment_id", in: "query", required: false, schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "invoice_id", in: "query", required: false, schema: new OA\Schema(type: "integer")),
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
        $query = Receipt::with(['payment', 'invoice']);

        if ($request->has('payment_id')) {
            $query->where('payment_id', $request->payment_id);
        }
        if ($request->has('invoice_id')) {
            $query->where('invoice_id', $request->invoice_id);
        }

        $receipts = $query->latest()->get();

        return response()->json(['success' => true, 'data' => $receipts]);
    }

    #[OA\Get(
        path: "/receipts/{id}",
        summary: "Get receipt",
        description: "Retrieve a receipt by ID. Requires receipts.view permission.",
        tags: ["Receipts"],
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
        $receipt = Receipt::with(['payment', 'invoice'])->findOrFail($id);

        return response()->json(['success' => true, 'data' => $receipt]);
    }

    #[OA\Get(
        path: "/receipts/{id}/pdf",
        summary: "Download receipt PDF",
        description: "Download receipt PDF. Requires receipts.view permission.",
        tags: ["Receipts"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer")),
        ],
        responses: [
            new OA\Response(response: 200, description: "PDF file"),
            new OA\Response(response: 404, description: "Not found"),
        ]
    )]
    public function pdf(string $id)
    {
        $receipt = Receipt::with(['payment', 'invoice'])->findOrFail($id);
        $pdf = PdfFacade::loadView('pdf.receipt', ['receipt' => $receipt]);

        return $pdf->download('receipt-' . $receipt->receipt_number . '.pdf');
    }
}
