<?php

namespace App\Services;

use App\Jobs\DispatchCommunicationJob;
use App\Models\CommunicationLog;
use App\Models\CommunicationTemplate;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class CommunicationService
{
    public function renderVariables(string $text, array $variables = []): string
    {
        foreach ($variables as $key => $value) {
            $text = str_replace('{{' . $key . '}}', (string) $value, $text);
        }

        return $text;
    }

    public function send(
        ?User $user,
        string $channel,
        string $recipient,
        string $eventKey,
        ?string $subject,
        string $body,
        array $variables = [],
        ?Carbon $scheduledAt = null,
        ?int $actorId = null
    ): CommunicationLog {
        $renderedSubject = $subject ? $this->renderVariables($subject, $variables) : null;
        $renderedBody = $this->renderVariables($body, $variables);

        // Enforce user consent preferences
        if ($user) {
            if ($channel === 'email' && !$user->email_opt_in) {
                return CommunicationLog::create([
                    'user_id' => $user->id,
                    'recipient' => $recipient,
                    'channel' => $channel,
                    'event_key' => $eventKey,
                    'subject' => $renderedSubject,
                    'body' => $renderedBody,
                    'status' => 'skipped_no_consent',
                    'provider_note' => 'User has opted out of email notifications.',
                    'created_by' => $actorId,
                ]);
            }

            if ($channel === 'whatsapp' && !$user->whatsapp_opt_in) {
                return CommunicationLog::create([
                    'user_id' => $user->id,
                    'recipient' => $recipient,
                    'channel' => $channel,
                    'event_key' => $eventKey,
                    'subject' => $renderedSubject,
                    'body' => $renderedBody,
                    'status' => 'skipped_no_consent',
                    'provider_note' => 'User has not opted in to WhatsApp messages.',
                    'created_by' => $actorId,
                ]);
            }

            if ($channel === 'sms' && !$user->sms_opt_in) {
                return CommunicationLog::create([
                    'user_id' => $user->id,
                    'recipient' => $recipient,
                    'channel' => $channel,
                    'event_key' => $eventKey,
                    'subject' => $renderedSubject,
                    'body' => $renderedBody,
                    'status' => 'skipped_no_consent',
                    'provider_note' => 'User has not opted in to SMS messages.',
                    'created_by' => $actorId,
                ]);
            }
        }

        // Never pretend external SMS/WhatsApp providers are connected when credentials are missing
        if ($channel === 'whatsapp' && trim((string) Setting::getValue('whatsapp_provider_token', '')) === '') {
            return CommunicationLog::create([
                'user_id' => $user?->id,
                'recipient' => $recipient,
                'channel' => $channel,
                'event_key' => $eventKey,
                'subject' => $renderedSubject,
                'body' => $renderedBody,
                'status' => 'skipped_no_provider',
                'provider_note' => 'Authorized WhatsApp provider credentials are not configured.',
                'created_by' => $actorId,
            ]);
        }

        if ($channel === 'sms' && trim((string) Setting::getValue('sms_api_key', '')) === '') {
            return CommunicationLog::create([
                'user_id' => $user?->id,
                'recipient' => $recipient,
                'channel' => $channel,
                'event_key' => $eventKey,
                'subject' => $renderedSubject,
                'body' => $renderedBody,
                'status' => 'skipped_no_provider',
                'provider_note' => 'SMS gateway API credentials are not configured.',
                'created_by' => $actorId,
            ]);
        }

        $log = CommunicationLog::create([
            'user_id' => $user?->id,
            'recipient' => $recipient,
            'channel' => $channel,
            'event_key' => $eventKey,
            'subject' => $renderedSubject,
            'body' => $renderedBody,
            'status' => 'queued',
            'scheduled_at' => $scheduledAt,
            'created_by' => $actorId,
        ]);

        if ($scheduledAt && $scheduledAt->isFuture()) {
            DispatchCommunicationJob::dispatch($log->id)->delay($scheduledAt);
        } else {
            DispatchCommunicationJob::dispatch($log->id);
        }

        return $log;
    }

    /**
     * Send an event-driven notification using an active CommunicationTemplate if available,
     * falling back to the supplied subject and body, without interrupting primary workflows.
     */
    public function sendTemplateOrFallback(
        ?User $user,
        string $channel,
        string $recipient,
        string $eventKey,
        string $fallbackSubject,
        string $fallbackBody,
        array $variables = [],
        ?int $actorId = null
    ): ?CommunicationLog {
        $recipient = trim($recipient);
        if ($recipient === '') {
            return null;
        }

        try {
            $template = CommunicationTemplate::where('event_key', $eventKey)
                ->where('channel', $channel)
                ->where('is_active', true)
                ->latest()
                ->first();

            $subject = $template?->subject ?: $fallbackSubject;
            $body = $template?->body ?: $fallbackBody;

            return $this->send(
                $user,
                $channel,
                $recipient,
                $eventKey,
                $subject,
                $body,
                $variables,
                null,
                $actorId
            );
        } catch (\Throwable $e) {
            Log::warning('Automated communication dispatch skipped', [
                'event_key' => $eventKey,
                'channel' => $channel,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
