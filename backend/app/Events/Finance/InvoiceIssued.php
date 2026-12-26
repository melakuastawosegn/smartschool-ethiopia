<?php

namespace App\Events\Finance;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Shared Domain Event: finance.invoice.issued
 * Always dispatched after DB commit (DB::afterCommit()).
 */
class InvoiceIssued
{
    use Dispatchable, SerializesModels;

    public const EVENT_NAME = 'finance.invoice.issued';

    public function __construct(
        public int $schoolId,
        public string $invoiceNo,
        public int $studentId,
        public string $totalAmount,
        public string $currency = 'ETB'
    ) {}
}
