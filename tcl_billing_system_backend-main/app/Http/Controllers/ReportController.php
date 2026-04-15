<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class ReportController extends Controller
{
    #[OA\Get(
        path: "/reports/revenue",
        summary: "Revenue report",
        description: "Revenue report by period. Requires reports.view permission.",
        tags: ["Reports"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "period", in: "query", required: false, schema: new OA\Schema(type: "string", enum: ["daily", "weekly", "monthly"])),
        ],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function revenue(Request $request)
    {
        $period = $request->get('period', 'daily');

        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            $format = match ($period) {
                'weekly' => '%Y-%W',
                'monthly' => '%Y-%m',
                default => '%Y-%m-%d',
            };
            $periodExpr = "strftime('{$format}', paid_at)";
        } elseif ($driver === 'pgsql') {
            $format = match ($period) {
                'weekly' => 'IYYY-"W"IW',
                'monthly' => 'YYYY-MM',
                default => 'YYYY-MM-DD',
            };
            $periodExpr = "to_char(paid_at, '{$format}')";
        } else {
            $format = match ($period) {
                'weekly' => '%x-W%v',
                'monthly' => '%Y-%m',
                default => '%Y-%m-%d',
            };
            $periodExpr = "DATE_FORMAT(paid_at, '{$format}')";
        }

        $rows = Payment::where('status', 'success')
            ->selectRaw("{$periodExpr} as period, SUM(amount) as total")
            ->groupBy('period')
            ->orderBy('period', 'desc')
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    #[OA\Get(
        path: "/reports/transactions",
        summary: "Transactions report",
        description: "Payment status counts. Requires reports.view permission.",
        tags: ["Reports"],
        security: [["bearerAuth" => []]],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function transactions()
    {
        $rows = Payment::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    #[OA\Get(
        path: "/reports/subscriptions",
        summary: "Subscriptions report",
        description: "Active vs expired subscriptions. Requires reports.view permission.",
        tags: ["Reports"],
        security: [["bearerAuth" => []]],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function subscriptions()
    {
        $active = Subscription::active()->count();
        $expired = Subscription::expired()->count();

        return response()->json(['success' => true, 'data' => [
            'active' => $active,
            'expired' => $expired,
        ]]);
    }

    #[OA\Get(
        path: "/reports/user-payment-history",
        summary: "User payment history",
        description: "Payment history for a user. Requires reports.view permission.",
        tags: ["Reports"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "user_id", in: "query", required: true, schema: new OA\Schema(type: "integer")),
        ],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function userPaymentHistory(Request $request)
    {
        $request->validate(['user_id' => 'required|exists:users,id']);

        $payments = Payment::with(['invoice', 'receipt'])
            ->where('user_id', $request->user_id)
            ->latest()
            ->get();

        return response()->json(['success' => true, 'data' => $payments]);
    }

    #[OA\Get(
        path: "/reports/reconciliation",
        summary: "Reconciliation report",
        description: "Basic reconciliation summary. Requires reports.view permission.",
        tags: ["Reports"],
        security: [["bearerAuth" => []]],
        responses: [new OA\Response(response: 200, description: "Success")]
    )]
    public function reconciliation()
    {
        $total = Payment::count();
        $success = Payment::where('status', 'success')->count();
        $failed = Payment::where('status', 'failed')->count();
        $pending = Payment::where('status', 'pending')->count();

        return response()->json(['success' => true, 'data' => [
            'total' => $total,
            'success' => $success,
            'failed' => $failed,
            'pending' => $pending,
        ]]);
    }
}
