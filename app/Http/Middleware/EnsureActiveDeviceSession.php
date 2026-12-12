<?php

namespace App\Http\Middleware;

use App\Models\DeviceSession;
use App\Models\RegisteredDevice;
use App\Services\DeviceSecurityService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveDeviceSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->status !== 'active') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->withErrors(['email' => 'Your account has been suspended.']);
            }

            $sessionId = $request->session()->getId();
            $record = DeviceSession::where('user_id', $user->id)
                ->where('session_id', $sessionId)
                ->first();

            if ($record && !$record->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->withErrors([
                    'email' => 'This session was signed out remotely or exceeded your concurrent device limit.',
                ]);
            }

            if ($record) {
                $record->update(['last_active_at' => now()]);
            }

            // Check if the registered device cookie was explicitly revoked by student/admin
            $deviceSecurity = app(DeviceSecurityService::class);
            $rawDeviceToken = $request->cookie(DeviceSecurityService::COOKIE_NAME);
            if (is_string($rawDeviceToken) && strlen($rawDeviceToken) >= 32) {
                $hash = $deviceSecurity->hashDeviceToken($rawDeviceToken);
                $device = RegisteredDevice::where('user_id', $user->id)
                    ->where('device_token_hash', $hash)
                    ->first();

                if ($device && (!$device->is_active || $device->revoked_at !== null)) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                    return redirect()->route('login')->withErrors([
                        'email' => 'This device has been removed or revoked. Please sign in again.',
                    ]);
                }

                if ($device) {
                    // Soft IP monitoring only — NEVER blocks or terminates playback on IP change
                    $deviceSecurity->monitorIpChange($user, $request, $device, 'ip_changed_soft');
                }
            }
        }

        return $next($request);
    }
}
