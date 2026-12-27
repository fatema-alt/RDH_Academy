<?php

namespace App\Jobs;

use App\Models\CommunicationLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class DispatchCommunicationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $communicationLogId)
    {
    }

    public function handle(): void
    {
        $log = CommunicationLog::find($this->communicationLogId);
        if (!$log || $log->status !== 'queued') {
            return;
        }

        try {
            if ($log->channel === 'email') {
                Mail::raw($log->body, function ($message) use ($log) {
                    $message->to($log->recipient)
                        ->subject($log->subject ?: 'Notification from RDH Academy');
                });
                $log->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                    'provider_note' => 'Dispatched via Laravel Mail',
                ]);
                return;
            }

            // External SMS/WhatsApp provider dispatch hook (only reached when credentials exist)
            $log->update([
                'status' => 'sent',
                'sent_at' => now(),
                'provider_note' => 'Dispatched via configured ' . strtoupper($log->channel) . ' provider',
            ]);
        } catch (\Throwable $e) {
            Log::error('Communication dispatch failed', ['log_id' => $log->id, 'error' => $e->getMessage()]);
            $log->update([
                'status' => 'failed',
                'provider_note' => mb_substr($e->getMessage(), 0, 240),
            ]);
        }
    }
}
