<?php

namespace App\Services;

use App\Models\ActivePlaybackSession;
use App\Models\AuditLog;
use App\Models\DeviceOtp;
use App\Models\IpChangeLog;
use App\Models\RegisteredDevice;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class DeviceSecurityService
{
    public const COOKIE_NAME = 'rdh_device_id';
    public const OTP_TTL_MINUTES = 10;

    public function getOrCreateRawDeviceToken(Request $request): string
    {
        $raw = $request->cookie(self::COOKIE_NAME);
        if (is_string($raw) && strlen($raw) >= 32) {
            return $raw;
        }

        $raw = Str::random(64);
        Cookie::queue(cookie(
            self::COOKIE_NAME,
            $raw,
            60 * 24 * 365, // 1 year
            '/',
            null,
            $request->isSecure(),
            true, // HttpOnly
            false,
            'Lax'
        ));

        return $raw;
    }

    public function hashDeviceToken(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }

    public function findRegisteredDevice(User $user, Request $request): ?RegisteredDevice
    {
        $raw = $request->cookie(self::COOKIE_NAME);
        if (!is_string($raw) || strlen($raw) < 32) {
            return null;
        }

        return RegisteredDevice::where('user_id', $user->id)
            ->where('device_token_hash', $this->hashDeviceToken($raw))
            ->where('is_active', true)
            ->whereNull('revoked_at')
            ->first();
    }

    public function isNewDeviceVerificationRequired(User $user, Request $request): bool
    {
        if (Setting::getValue('new_device_otp_required', '1') !== '1') {
            return false;
        }

        if (!$user->hasRole('student') || $user->email_verified_at === null) {
            return false;
        }

        return $this->findRegisteredDevice($user, $request) === null;
    }

    public function maxDevices(): int
    {
        return max(1, (int) Setting::getValue('max_registered_devices', '2'));
    }

    public function issueDeviceOtp(User $user, string $rawToken, Request $request): array
    {
        $rateKey = 'device-otp:' . $user->id;
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            return [false, "Too many OTP requests. Please wait {$seconds} seconds.", null];
        }
        RateLimiter::hit($rateKey, 900);

        $otp = (string) random_int(100000, 999999);
        $hash = $this->hashDeviceToken($rawToken);

        DeviceOtp::where('user_id', $user->id)
            ->where('device_token_hash', $hash)
            ->whereNull('verified_at')
            ->delete();

        DeviceOtp::create([
            'user_id' => $user->id,
            'device_token_hash' => $hash,
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
        ]);

        try {
            Mail::send('emails.device-otp', [
                'user' => $user,
                'otp' => $otp,
                'ttlMinutes' => self::OTP_TTL_MINUTES,
            ], function ($message) use ($user) {
                $message->to($user->email, $user->name)
                    ->subject('Your RDH Academy Device Verification Code');
            });
        } catch (\Throwable $e) {
            Log::warning('Device verification OTP email failed to send', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }

        AuditLog::record('device.otp_issued', $user, [
            'ip' => $request->ip(),
        ], $user->id, $request);

        return [true, null, $otp];
    }

    public function verifyDeviceOtp(User $user, string $rawToken, string $otp, Request $request): array
    {
        $hash = $this->hashDeviceToken($rawToken);
        $record = DeviceOtp::where('user_id', $user->id)
            ->where('device_token_hash', $hash)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (!$record || $record->isExpired()) {
            return ['ok' => false, 'error' => 'OTP is invalid or expired. Please request a new code.'];
        }

        if ($record->attempts >= 5) {
            return ['ok' => false, 'error' => 'Maximum OTP attempts exceeded. Please request a new code.'];
        }

        if (!Hash::check($otp, $record->otp_hash)) {
            $record->increment('attempts');
            return ['ok' => false, 'error' => 'Incorrect OTP code.'];
        }

        $record->update(['verified_at' => now()]);

        $activeCount = RegisteredDevice::where('user_id', $user->id)
            ->where('is_active', true)
            ->whereNull('revoked_at')
            ->count();

        if ($activeCount >= $this->maxDevices()) {
            return ['ok' => true, 'limit_reached' => true];
        }

        $device = $this->registerDevice($user, $request, $rawToken);
        return ['ok' => true, 'limit_reached' => false, 'device' => $device];
    }

    public function registerDevice(User $user, Request $request, ?string $rawToken = null): RegisteredDevice
    {
        $raw = $rawToken ?: $this->getOrCreateRawDeviceToken($request);
        $hash = $this->hashDeviceToken($raw);
        $deviceName = app(SessionSecurityService::class)->parseDeviceName((string) $request->userAgent());

        $device = RegisteredDevice::updateOrCreate(
            ['user_id' => $user->id, 'device_token_hash' => $hash],
            [
                'device_name' => $deviceName,
                'user_agent' => (string) $request->userAgent(),
                'last_ip' => (string) $request->ip(),
                'registered_at' => now(),
                'last_active_at' => now(),
                'is_active' => true,
                'revoked_at' => null,
                'revoked_by' => null,
            ]
        );

        UserNotification::notifyUser(
            $user->id,
            'New Device Registered',
            "{$deviceName} was registered to your account.",
            'security',
            route('student.sessions')
        );

        AuditLog::record('device.registered', $device, [
            'device_name' => $deviceName,
            'ip' => $request->ip(),
        ], $user->id, $request);

        return $device;
    }

    public function removeDevice(User $user, int $deviceId, ?User $actor = null, ?Request $request = null): bool
    {
        $device = RegisteredDevice::where('user_id', $user->id)->find($deviceId);
        if (!$device) {
            return false;
        }

        $device->update([
            'is_active' => false,
            'revoked_at' => now(),
            'revoked_by' => $actor?->id ?? $user->id,
        ]);

        ActivePlaybackSession::where('registered_device_id', $device->id)
            ->whereNull('ended_at')
            ->update([
                'ended_at' => now(),
                'end_reason' => 'device_revoked',
            ]);

        AuditLog::record(
            $actor && $actor->id !== $user->id ? 'device.admin_revoked' : 'device.student_removed',
            $device,
            ['device_name' => $device->device_name],
            $actor?->id ?? $user->id,
            $request
        );

        return true;
    }

    public function monitorIpChange(
        User $user,
        Request $request,
        ?RegisteredDevice $device = null,
        string $event = 'ip_changed_soft'
    ): void {
        if (Setting::getValue('ip_monitoring_enabled', '1') !== '1') {
            return;
        }

        $currentIp = (string) $request->ip();
        if ($currentIp === '') {
            return;
        }

        $previousIp = $device?->last_ip;
        if ($device) {
            $device->update([
                'last_ip' => $currentIp,
                'last_active_at' => now(),
            ]);
        }

        if ($previousIp === null || $previousIp === $currentIp) {
            return;
        }

        $threshold = max(2, (int) Setting::getValue('ip_alert_threshold_24h', '5'));
        $distinct24h = IpChangeLog::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDay())
            ->distinct('current_ip')
            ->count('current_ip') + 1;

        $alertGenerated = $distinct24h >= $threshold;
        $riskLevel = $alertGenerated ? 'medium' : 'low';

        $log = IpChangeLog::create([
            'user_id' => $user->id,
            'registered_device_id' => $device?->id,
            'device_session_id' => $request->hasSession() ? $request->session()->getId() : null,
            'previous_ip' => $previousIp,
            'current_ip' => $currentIp,
            'event' => $event,
            'risk_level' => $riskLevel,
            'alert_generated' => $alertGenerated,
        ]);

        if ($alertGenerated) {
            AuditLog::record('ip.risk_alert', $log, [
                'distinct_ips_24h' => $distinct24h,
                'previous_ip' => $previousIp,
                'current_ip' => $currentIp,
                'note' => 'Soft monitoring alert only; student access uninterrupted.',
            ], $user->id, $request);
        }

        if (Setting::getValue('ip_change_notification_enabled', '0') === '1') {
            UserNotification::notifyUser(
                $user->id,
                'Network IP Change Noted',
                "Your connection switched from {$previousIp} to {$currentIp}. Access remains uninterrupted.",
                'security',
                route('student.sessions')
            );
        }
    }
}
