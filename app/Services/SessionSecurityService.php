<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\DeviceSession;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionSecurityService
{
    public function registerLoginSession(User $user, Request $request): DeviceSession
    {
        $sessionId = $request->session()->getId();
        $userAgent = (string) $request->userAgent();
        $ip = (string) $request->ip();
        $deviceName = $this->parseDeviceName($userAgent);

        $isNewDevice = !DeviceSession::where('user_id', $user->id)
            ->where('user_agent', $userAgent)
            ->where('ip_address', $ip)
            ->exists();

        $limit = max(1, (int) ($user->max_concurrent_sessions ?? 2));

        $activeSessions = DeviceSession::where('user_id', $user->id)
            ->where('is_active', true)
            ->where('session_id', '!=', $sessionId)
            ->orderBy('last_active_at', 'asc')
            ->get();

        if ($activeSessions->count() >= $limit) {
            $toRevokeCount = ($activeSessions->count() - $limit) + 1;
            $evicted = $activeSessions->take($toRevokeCount);
            foreach ($evicted as $old) {
                $old->update(['is_active' => false]);
                DB::table('sessions')->where('id', $old->session_id)->delete();
            }

            AuditLog::record('session.concurrent_limit_enforced', $user, [
                'evicted_sessions' => $evicted->pluck('id')->all(),
                'new_ip' => $ip,
                'new_device' => $deviceName,
            ], $user->id, $request);

            UserNotification::notifyUser(
                $user->id,
                'Concurrent Session Limit Reached',
                "A new login from {$deviceName} ({$ip}) signed out your oldest active session.",
                'security',
                route('student.sessions')
            );
        } elseif ($isNewDevice) {
            UserNotification::notifyUser(
                $user->id,
                'New Device Login Alert',
                "New login detected on {$deviceName} from IP {$ip}. If this wasn't you, revoke the session immediately.",
                'security',
                route('student.sessions')
            );
        }

        $deviceSession = DeviceSession::updateOrCreate(
            ['user_id' => $user->id, 'session_id' => $sessionId],
            [
                'device_name' => $deviceName,
                'ip_address' => $ip,
                'user_agent' => $userAgent,
                'is_active' => true,
                'last_active_at' => now(),
            ]
        );

        AuditLog::record('auth.login', $user, [
            'device' => $deviceName,
            'ip' => $ip,
            'new_device' => $isNewDevice,
        ], $user->id, $request);

        return $deviceSession;
    }

    public function revokeSession(User $user, int $deviceSessionId, Request $request): bool
    {
        $session = DeviceSession::where('user_id', $user->id)->find($deviceSessionId);
        if (!$session) {
            return false;
        }

        $session->update(['is_active' => false]);
        DB::table('sessions')->where('id', $session->session_id)->delete();

        AuditLog::record('session.remote_logout', $session, [
            'revoked_session_id' => $session->id,
            'device' => $session->device_name,
        ], $user->id, $request);

        return true;
    }

    public function parseDeviceName(string $ua): string
    {
        $os = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Macintosh') => 'Mac',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        $browser = match (true) {
            str_contains($ua, 'Edg') => 'Edge',
            str_contains($ua, 'Chrome') => 'Chrome',
            str_contains($ua, 'Firefox') => 'Firefox',
            str_contains($ua, 'Safari') => 'Safari',
            default => 'Browser',
        };

        return "{$browser} on {$os}";
    }
}
