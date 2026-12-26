<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Services\Finance\PaymentService;
use Illuminate\Http\Request;

/**
 * Optional Module 10: Signed Payment Gateway Webhook (Telebirr / CBE Birr / Chapa).
 * Verifies HMAC SHA-256 signature and processes idempotent payment posting.
 */
class GatewayWebhookController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function handle(Request $request)
    {
        $secret = env('FINANCE_WEBHOOK_SECRET', 'dev-local-webhook-secret');
        $signature = $request->header('X-Signature', '');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        if (!hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid webhook signature.'], 401);
        }

        $data = $request->validate([
            'invoice_id'     => 'required|integer|exists:fin_invoices,id',
            'amount_paid'    => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:Telebirr,CBE Birr,Chapa',
            'reference_no'   => 'required|string|max:100',
        ]);

        $actor = (object) ['id' => null, 'name' => "{$data['payment_method']} Webhook", 'role' => 'gateway'];
        $result = $this->payments->collect($data, $actor, $request->ip(), $request->header('X-Request-Id'));

        return response()->json(['status' => 'processed', 'data' => $result], 200);
    }
}
