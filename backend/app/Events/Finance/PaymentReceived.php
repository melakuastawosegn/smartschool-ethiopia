<?php

namespace App\Events\Finance;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Shared Domain Event: finance.payment.received
 * Always dispatched after DB commit (DB::afterCommit()).
 */
class PaymentReceived
{
    use Dispatchable, SerializesModels;

    public const EVENT_NAME = 'finance.payment.received';

    public function __construct(
        public int $schoolId,
        public string $receiptNo,
        public string $invoiceNo,
        public int $studentId,
        public string $amountPaid,
        public string $paymentMethod,
        public string $currency = 'ETB'
    ) {}
}
