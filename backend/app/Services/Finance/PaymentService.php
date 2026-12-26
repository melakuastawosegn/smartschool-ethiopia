<?php

namespace App\Services\Finance;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Atomic payment processing with row-level locking, idempotent reference numbers,
 * and sequential verifiable receipt generation.
 */
class PaymentService
{
    public function __construct(private AuditLogService $audit) {}

    public function collect(array $data, ?object $actor = null, ?string $ip = null): array
    {
        return DB::transaction(function () use ($data, $actor, $ip) {
            // Idempotency guard: reject duplicate payment reference numbers
            if (DB::table('payments')->where('reference_no', $data['reference_no'])->exists()) {
                abort(409, 'Duplicate payment reference number.');
            }

            $invoice = DB::table('invoices')
                ->where('id', $data['invoice_id'])
                ->lockForUpdate()
                ->first();

            if (!$invoice) {
                abort(404, 'Invoice not found.');
            }

            if ($invoice->status === 'voided') {
                throw ValidationException::withMessages([
                    'invoice_id' => 'Cannot collect payment against a voided invoice.',
                ]);
            }

            $amountPaid = round((float) $data['amount_paid'], 2);
            $balanceDue = round((float) $invoice->balance_due, 2);

            if ($amountPaid <= 0 || $amountPaid > $balanceDue) {
                throw ValidationException::withMessages([
                    'amount_paid' => "Amount must be between 0.01 and {$balanceDue} ETB.",
                ]);
            }

            $paymentId = DB::table('payments')->insertGetId([
                'invoice_id'     => $invoice->id,
                'student_id'     => $invoice->student_id,
                'amount_paid'    => number_format($amountPaid, 2, '.', ''),
                'payment_method' => $data['payment_method'],
                'reference_no'   => $data['reference_no'],
                'payment_date'   => $data['payment_date'] ?? now()->toDateString(),
                'recorded_by'    => $actor?->id,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            $receiptCount = DB::table('receipts')->count() + 125;
            $receiptNo = 'RCPT-' . now()->format('Y') . '-' . str_pad((string) $receiptCount, 5, '0', STR_PAD_LEFT);
            $hash = hash('sha256', "{$receiptNo}|{$invoice->invoice_no}|{$amountPaid}|{$data['reference_no']}");

            DB::table('receipts')->insert([
                'receipt_no'        => $receiptNo,
                'payment_id'        => $paymentId,
                'verification_hash' => $hash,
                'issued_by'         => $actor?->id,
                'issued_at'         => now(),
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);

            $newPaid = round((float) $invoice->paid_amount + $amountPaid, 2);
            $newBalance = round(max(0, (float) $invoice->total_amount - $newPaid), 2);
            $newStatus = $newBalance == 0.0 ? 'paid' : 'partially_paid';

            DB::table('invoices')->where('id', $invoice->id)->update([
                'paid_amount' => number_format($newPaid, 2, '.', ''),
                'balance_due' => number_format($newBalance, 2, '.', ''),
                'status'      => $newStatus,
                'updated_at'  => now(),
            ]);

            $this->audit->record(
                'payment.recorded',
                'invoice',
                $invoice->invoice_no,
                ['balance_due' => $invoice->balance_due, 'status' => $invoice->status],
                ['balance_due' => number_format($newBalance, 2, '.', ''), 'status' => $newStatus, 'receipt_no' => $receiptNo],
                $actor,
                $ip
            );

            $updatedInvoice = DB::table('invoices')->where('id', $invoice->id)->first();
            $updatedInvoice->subtotal = number_format((float) $updatedInvoice->subtotal, 2, '.', '');
            $updatedInvoice->discount_amount = number_format((float) $updatedInvoice->discount_amount, 2, '.', '');
            $updatedInvoice->total_amount = number_format((float) $updatedInvoice->total_amount, 2, '.', '');
            $updatedInvoice->paid_amount = number_format((float) $updatedInvoice->paid_amount, 2, '.', '');
            $updatedInvoice->balance_due = number_format((float) $updatedInvoice->balance_due, 2, '.', '');

            $savedPayment = DB::table('payments')->where('id', $paymentId)->first();
            $savedPayment->amount_paid = number_format((float) $savedPayment->amount_paid, 2, '.', '');

            return [
                'payment' => $savedPayment,
                'receipt' => DB::table('receipts')->where('payment_id', $paymentId)->first(),
                'invoice' => $updatedInvoice,
            ];
        });
    }
}
