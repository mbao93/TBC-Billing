<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf as PdfFacade;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class InvoiceController extends Controller
{
    #[OA\Get(
        path: "/invoices",
        summary: "List invoices",
        description: "Retrieve invoices with optional filters. Requires invoices.view permission.",
        tags: ["Invoices"],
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
        $query = Invoice::with(['user', 'billingProfile', 'payment']);

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->has('billing_profile_id')) {
            $query->where('billing_profile_id', $request->billing_profile_id);
        }
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $invoices = $query->latest()->get();

        return response()->json(['success' => true, 'data' => $invoices]);
    }

    #[OA\Get(
        path: "/invoices/{id}",
        summary: "Get invoice",
        description: "Retrieve an invoice by ID. Requires invoices.view permission.",
        tags: ["Invoices"],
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
        $invoice = Invoice::with(['user', 'billingProfile', 'payment', 'receipt'])->findOrFail($id);

        return response()->json(['success' => true, 'data' => $invoice]);
    }

    #[OA\Get(
        path: "/invoices/{id}/pdf",
        summary: "Download invoice PDF",
        description: "Download invoice PDF. Requires invoices.view permission.",
        tags: ["Invoices"],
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
        $invoice = Invoice::with(['user', 'billingProfile', 'payment'])->findOrFail($id);
        $pdf = PdfFacade::loadView('pdf.invoice', ['invoice' => $invoice]);

        return $pdf->download('invoice-' . $invoice->invoice_number . '.pdf');
    }
}
