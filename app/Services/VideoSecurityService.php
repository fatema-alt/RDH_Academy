<?php

namespace App\Services;

use App\Models\AccessToken;
use App\Models\ActivePlaybackSession;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\PlaybackLog;
use App\Models\RegisteredDevice;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VideoSecurityService
{
    public const TOKEN_TTL_MINUTES = 5;

    public function canAccessLesson(?User $user, Lesson $lesson): array
    {
        if (!$lesson->is_active) {
            return [false, 'This lesson is currently unavailable.'];
        }

        if ($lesson->is_preview) {
            return [true, null];
        }

        if (!$user) {
            return [false, 'Please sign in to watch this lesson.'];
        }

        if ($user->status !== 'active') {
            return [false, 'Your account is suspended. Contact support.'];
        }

        if ($user->hasRole(['super-admin', 'course-manager', 'instructor'])) {
            return [true, null];
        }

        $enrollment = Enrollment::with('order')
            ->where('user_id', $user->id)
            ->where('course_id', $lesson->course_id)
            ->first();

        if (!$enrollment) {
            return [false, 'You are not enrolled in this course.'];
        }

        if (!$enrollment->isAccessible()) {
            return [false, 'Your course access is expired, revoked, or pending payment verification.'];
        }

        return [true, null];
    }

    public function playbackTtlMinutes(): int
    {
        return max(2, (int) Setting::getValue('playback_session_ttl_minutes', '10'));
    }

    public function maxConcurrentPlayback(): int
    {
        return max(1, (int) Setting::getValue('max_concurrent_playback', '1'));
    }

    public function cleanupExpiredPlaybackSessions(int $userId): void
    {
        ActivePlaybackSession::where('user_id', $userId)
            ->whereNull('ended_at')
            ->where('expires_at', '<', now())
            ->update([
                'ended_at' => now(),
                'end_reason' => 'expired',
            ]);
    }

    public function startPlaybackSession(
        User $user,
        Lesson $lesson,
        ?RegisteredDevice $device,
        Request $request,
        bool $forceTakeover = false
    ): array {
        return DB::transaction(function () use ($user, $lesson, $device, $request, $forceTakeover) {
            $this->cleanupExpiredPlaybackSessions($user->id);

            $activeSessions = ActivePlaybackSession::with(['device', 'lesson'])
                ->where('user_id', $user->id)
                ->whereNull('ended_at')
                ->where('expires_at', '>=', now())
                ->lockForUpdate()
                ->get();

            $maxPlayback = $this->maxConcurrentPlayback();
            $otherSessions = $activeSessions->filter(function (ActivePlaybackSession $s) use ($device) {
                if ($device && $s->registered_device_id === $device->id) {
                    return false;
                }
                return true;
            });

            // Reuse existing session on the same device if present
            if ($device) {
                $sameDevice = $activeSessions->firstWhere('registered_device_id', $device->id);
                if ($sameDevice && $otherSessions->count() < $maxPlayback) {
                    $sameDevice->update([
                        'lesson_id' => $lesson->id,
                        'ip_address' => (string) $request->ip(),
                        'last_heartbeat_at' => now(),
                        'expires_at' => now()->addMinutes($this->playbackTtlMinutes()),
                    ]);
                    return ['conflict' => false, 'session' => $sameDevice];
                }
            }

            if ($otherSessions->count() >= $maxPlayback) {
                if (!$forceTakeover) {
                    return [
                        'conflict' => true,
                        'active_session' => $otherSessions->first(),
                    ];
                }

                foreach ($otherSessions as $old) {
                    $old->update([
                        'ended_at' => now(),
                        'end_reason' => 'replaced',
                    ]);
                }
            }

            $session = ActivePlaybackSession::create([
                'user_id' => $user->id,
                'lesson_id' => $lesson->id,
                'registered_device_id' => $device?->id,
                'session_token' => hash('sha256', Str::random(48) . '|' . $user->id . '|' . microtime(true)),
                'ip_address' => (string) $request->ip(),
                'started_at' => now(),
                'last_heartbeat_at' => now(),
                'expires_at' => now()->addMinutes($this->playbackTtlMinutes()),
            ]);

            return ['conflict' => false, 'session' => $session];
        });
    }

    public function issuePlaybackToken(User $user, Lesson $lesson, Request $request): AccessToken
    {
        $token = AccessToken::create([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'token' => hash('sha256', Str::random(64) . '|' . $user->id . '|' . microtime(true)),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'expires_at' => now()->addMinutes(self::TOKEN_TTL_MINUTES),
        ]);

        PlaybackLog::create([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'course_id' => $lesson->course_id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'event' => 'token_issued',
            'details' => ['expires_at' => $token->expires_at->toIso8601String()],
        ]);

        return $token;
    }

    public function validatePlaybackToken(string $tokenString, Lesson $lesson, Request $request): ?AccessToken
    {
        $token = AccessToken::with('user')
            ->where('token', $tokenString)
            ->where('lesson_id', $lesson->id)
            ->first();

        if (!$token || !$token->isValid()) {
            PlaybackLog::create([
                'user_id' => $token?->user_id ?? auth()->id(),
                'lesson_id' => $lesson->id,
                'course_id' => $lesson->course_id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'event' => 'access_denied',
                'details' => ['reason' => $token ? 'expired_token' : 'invalid_token'],
            ]);
            return null;
        }

        [$allowed, $reason] = $this->canAccessLesson($token->user, $lesson);
        if (!$allowed) {
            PlaybackLog::create([
                'user_id' => $token->user_id,
                'lesson_id' => $lesson->id,
                'course_id' => $lesson->course_id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'event' => 'access_denied',
                'details' => ['reason' => $reason],
            ]);
            return null;
        }

        // Note: IP changes during playback NEVER block streaming; soft-monitor only
        if ($token->ip_address && $request->ip() && $token->ip_address !== $request->ip() && $token->user) {
            app(DeviceSecurityService::class)->monitorIpChange($token->user, $request, null, 'playback_ip_changed');
        }

        if ($token->used_at === null) {
            $token->update(['used_at' => now()]);
            PlaybackLog::create([
                'user_id' => $token->user_id,
                'lesson_id' => $lesson->id,
                'course_id' => $lesson->course_id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'event' => 'stream_started',
                'details' => ['token_id' => $token->id],
            ]);
        }

        return $token;
    }

    public function watermarkPayload(User $user): array
    {
        return [
            'label' => sprintf('%s (ID:%d) • %s', $user->name, $user->id, $user->maskedEmail()),
            'timestamp' => now()->format('Y-m-d H:i'),
        ];
    }
}
