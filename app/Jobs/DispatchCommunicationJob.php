<?php

namespace App\Jobs;

use App\Models\CommunicationLog;
use App\Models\Setting;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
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

            // External SMS/WhatsApp provider dispatch when endpoint & credentials are configured
            $endpoint = $log->channel === 'whatsapp'
                ? trim((string) Setting::getValue('whatsapp_provider_url', ''))
                : trim((string) Setting::getValue('sms_gateway_url', ''));
            $token = $log->channel === 'whatsapp'
                ? trim((string) Setting::getValue('whatsapp_provider_token', ''))
                : trim((string) Setting::getValue('sms_api_key', ''));

            if ($endpoint === '' || $token === '') {
                $log->update([
                    'status' => 'skipped_no_provider',
                    'provider_note' => strtoupper($log->channel) . ' gateway endpoint URL or API token is not configured.',
                ]);
                return;
            }

            $response = Http::timeout(10)
                ->withToken($token)
                ->acceptJson()
                ->post($endpoint, [
                    'to' => $log->recipient,
                    'channel' => $log->channel,
                    'event_key' => $log->event_key,
                    'subject' => $log->subject,
                    'message' => $log->body,
                ]);

            if ($response->successful()) {
                $log->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                    'provider_note' => 'Dispatched via ' . strtoupper($log->channel) . ' API (HTTP ' . $response->status() . ')',
                ]);
                return;
            }

            $log->update([
                'status' => 'failed',
                'provider_note' => 'Gateway HTTP ' . $response->status() . ': ' . mb_substr($response->body(), 0, 180),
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
