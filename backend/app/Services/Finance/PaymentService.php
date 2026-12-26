<?php

namespace App\Services\Finance;

use App\Events\Finance\PaymentReceived;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Atomic payment processing on fin_payments / fin_receipts / fin_invoices with
 * row-level locking, idempotent reference numbers, and DECIMAL(12,2) formatting.
 */
class PaymentService
{
    public function __construct(private AuditLogService $audit) {}

    public function collect(array $data, ?object $actor = null, ?string $ip = null, ?string $requestId = null): array
    {
        return DB::transaction(function () use ($data, $actor, $ip, $requestId) {
            if (DB::table('fin_payments')->where('reference_no', $data['reference_no'])->exists()) {
                abort(409, 'Duplicate payment reference number.');
            }

            $invoice = DB::table('fin_invoices')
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

            $amountPaid = $this->decimalString($data['amount_paid']);
            $balanceDue = $this->decimalString($invoice->balance_due);

            if ($this->toScaled($amountPaid) <= 0 || $this->toScaled($amountPaid) > $this->toScaled($balanceDue)) {
                throw ValidationException::withMessages([
                    'amount_paid' => "Amount must be between 0.01 and {$balanceDue} ETB.",
                ]);
            }

            $paymentId = DB::table('fin_payments')->insertGetId([
                'school_id'      => $invoice->school_id,
                'invoice_id'     => $invoice->id,
                'student_id'     => $invoice->student_id,
                'amount_paid'    => $amountPaid,
                'payment_method' => $data['payment_method'],
                'reference_no'   => $data['reference_no'],
                'payment_date'   => $data['payment_date'] ?? now()->toDateString(),
                'recorded_by'    => $actor?->id,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            $receiptCount = DB::table('fin_receipts')->count() + 125;
            $receiptNo = 'RCPT-' . now()->format('Y') . '-' . str_pad((string) $receiptCount, 5, '0', STR_PAD_LEFT);
            $hash = hash('sha256', "{$receiptNo}|{$invoice->invoice_no}|{$amountPaid}|{$data['reference_no']}");

            DB::table('fin_receipts')->insert([
                'receipt_no'        => $receiptNo,
                'payment_id'        => $paymentId,
                'verification_hash' => $hash,
                'issued_by'         => $actor?->id,
                'issued_at'         => now(),
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);

            $newPaidScaled = $this->toScaled($invoice->paid_amount) + $this->toScaled($amountPaid);
            $newBalanceScaled = max(0, $this->toScaled($invoice->total_amount) - $newPaidScaled);
            $newPaid = $this->fromScaled($newPaidScaled);
            $newBalance = $this->fromScaled($newBalanceScaled);
            $newStatus = $newBalanceScaled === 0 ? 'paid' : 'partially_paid';

            DB::table('fin_invoices')->where('id', $invoice->id)->update([
                'paid_amount' => $newPaid,
                'balance_due' => $newBalance,
                'status'      => $newStatus,
                'updated_at'  => now(),
            ]);

            $this->audit->record(
                'payment.recorded',
                'invoice',
                $invoice->invoice_no,
                ['balance_due' => $balanceDue, 'status' => $invoice->status],
                ['balance_due' => $newBalance, 'status' => $newStatus, 'receipt_no' => $receiptNo, 'amount_paid' => $amountPaid],
                $actor,
                $ip,
                (int) $invoice->school_id,
                $requestId
            );

            $updatedInvoice = DB::table('fin_invoices')->where('id', $invoice->id)->first();
            $updatedInvoice->subtotal = $this->decimalString($updatedInvoice->subtotal);
            $updatedInvoice->discount_amount = $this->decimalString($updatedInvoice->discount_amount);
            $updatedInvoice->total_amount = $this->decimalString($updatedInvoice->total_amount);
            $updatedInvoice->paid_amount = $this->decimalString($updatedInvoice->paid_amount);
            $updatedInvoice->balance_due = $this->decimalString($updatedInvoice->balance_due);

            $savedPayment = DB::table('fin_payments')->where('id', $paymentId)->first();
            $savedPayment->amount_paid = $this->decimalString($savedPayment->amount_paid);

            // Dispatch domain event strictly after DB commit
            DB::afterCommit(function () use ($invoice, $receiptNo, $amountPaid, $data) {
                event(new PaymentReceived(
                    schoolId: (int) $invoice->school_id,
                    receiptNo: $receiptNo,
                    invoiceNo: $invoice->invoice_no,
                    studentId: (int) $invoice->student_id,
                    amountPaid: $amountPaid,
                    paymentMethod: $data['payment_method']
                ));
            });

            return [
                'payment' => $savedPayment,
                'receipt' => DB::table('fin_receipts')->where('payment_id', $paymentId)->first(),
                'invoice' => $updatedInvoice,
            ];
        });
    }

    public function decimalString(string|int|float $value): string
    {
        return number_format(round((float) $value, 2), 2, '.', '');
    }

    private function toScaled(string|int|float $value): int
    {
        return (int) round((float) $value * 100);
    }

    private function fromScaled(int $scaled): string
    {
        return number_format($scaled / 100, 2, '.', '');
    }
}
