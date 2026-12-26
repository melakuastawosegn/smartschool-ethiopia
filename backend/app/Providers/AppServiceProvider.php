<?php

namespace App\Providers;

use App\Events\Hr\PayrollPosted;
use App\Listeners\Finance\RecordPayrollExpenseListener;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Event::listen(PayrollPosted::class, RecordPayrollExpenseListener::class);
    }
}
