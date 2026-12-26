<?php

use App\Models\Payment;
use App\Services\EpsPaymentService;
use App\Services\PaymentVerificationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('payments:reconcile-eps', function (EpsPaymentService $eps, PaymentVerificationService $verificationService) {
    if (!$eps->isEnabled()) {
        $this->info('EPS gateway is disabled.');
        return;
    }

    $pending = Payment::with('order')
        ->where('gateway', 'eps')
        ->where('status', 'pending')
        ->whereBetween('created_at', [now()->subHours(48), now()->subMinute()])
        ->orderBy('id')
        ->limit(50)
        ->get();

    $synced = 0;
    foreach ($pending as $payment) {
        try {
            $updated = $eps->syncPendingPayment($payment, $verificationService, [
                'verified_via' => 'eps_cron_reconcile',
            ]);
            if ($updated->status !== 'pending') {
                $synced++;
            }
        } catch (\Throwable $e) {
            $this->warn("Payment {$payment->transaction_reference}: {$e->getMessage()}");
        }
    }

    $this->info("Reconciled {$synced} of {$pending->count()} pending EPS payments.");
})->purpose('Automatically verify pending EPS payments via EPS API');

Schedule::command('payments:reconcile-eps')->everyFiveMinutes();
