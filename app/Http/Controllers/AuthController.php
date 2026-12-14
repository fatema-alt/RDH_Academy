<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Cart;
use App\Models\DeviceSession;
use App\Models\RegisteredDevice;
use App\Models\Role;
use App\Models\Setting;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\DeviceSecurityService;
use App\Services\SessionSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request, SessionSecurityService $sessionSecurity, DeviceSecurityService $deviceSecurity): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginInput = trim($credentials['email']);
        $lowerInput = mb_strtolower($loginInput);
        $rateKey = 'login:' . sha1($lowerInput . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            AuditLog::record('auth.login_rate_limited', null, ['login' => $loginInput], null, $request);
            return back()->withErrors(['email' => "Too many login attempts. Please try again in {$seconds} seconds."])->onlyInput('email');
        }

        if (filter_var($loginInput, FILTER_VALIDATE_EMAIL)) {
            $candidates = User::whereRaw('LOWER(email) = ?', [$lowerInput])->get();
        } else {
            $cleanPhone = preg_replace('/[^0-9+]/', '', $loginInput);
            $hasUsername = Schema::hasColumn('users', 'username');
            $escapedLike = addcslashes($lowerInput, '\\%_');

            $candidates = User::query()
                ->where(function ($q) use ($loginInput, $lowerInput, $cleanPhone, $hasUsername, $escapedLike) {
                    if ($hasUsername) {
                        $q->whereRaw('LOWER(username) = ?', [$lowerInput])->orWhere('phone', $loginInput);
                    } else {
                        $q->where('phone', $loginInput);
                    }
                    if ($cleanPhone !== '' && $cleanPhone !== $loginInput) {
                        $q->orWhere('phone', $cleanPhone);
                    }
                    $q->orWhereRaw('LOWER(name) = ?', [$lowerInput])
                      ->orWhereRaw('LOWER(email) LIKE ?', [$escapedLike . '@%']);
                })
                ->take(10)
                ->get();
        }

        $matchedUser = $candidates->first(fn (User $u) => Hash::check($credentials['password'], $u->password));

        if (!$matchedUser) {
            RateLimiter::hit($rateKey, 60);
            AuditLog::record('auth.login_failed', null, ['login' => $loginInput], null, $request);
            return back()->withErrors(['email' => 'Invalid username, email/mobile number, or password.'])->onlyInput('email');
        }

        RateLimiter::clear($rateKey);

        if ($matchedUser->status !== 'active') {
            return back()->withErrors(['email' => 'Your account is suspended. Contact support.'])->onlyInput('email');
        }

        $rawDeviceToken = $deviceSecurity->getOrCreateRawDeviceToken($request);

        // New Device Email OTP Verification (never triggered by IP change alone)
        if ($deviceSecurity->isNewDeviceVerificationRequired($matchedUser, $request)) {
            [$ok, $err, $otp] = $deviceSecurity->issueDeviceOtp($matchedUser, $rawDeviceToken, $request);
            if (!$ok) {
                return back()->withErrors(['email' => $err]);
            }

            $request->session()->put('pending_device_user_id', $matchedUser->id);
            $request->session()->put('pending_device_remember', $request->boolean('remember'));
            $request->session()->put('pending_device_token', $rawDeviceToken);

            $resp = redirect()->route('device.verify.show')
                ->with('status', "A 6-digit verification code has been sent to {$matchedUser->maskedEmail()}.");
            if (app()->environment('local', 'testing')) {
                $resp->with('demo_device_otp', $otp);
            }
            return $resp;
        }

        Auth::login($matchedUser, $request->boolean('remember'));
        $user = Auth::user();

        // Register device if unverified-email student/staff within limit, or update existing device
        $existingDevice = $deviceSecurity->findRegisteredDevice($user, $request);
        if (!$existingDevice && $user->registeredDevices()->where('is_active', true)->whereNull('revoked_at')->count() < $deviceSecurity->maxDevices()) {
            $existingDevice = $deviceSecurity->registerDevice($user, $request, $rawDeviceToken);
        } elseif ($existingDevice) {
            $deviceSecurity->monitorIpChange($user, $request, $existingDevice, 'login_ip_changed');
        }

        $oldSessionId = $request->session()->getId();
        $request->session()->regenerate();
        $sessionSecurity->registerLoginSession($user, $request);

        $defaultRoute = $user->isStaff() ? route('admin.dashboard') : route('student.dashboard');
        return $this->postAuthRedirect($request, $user, $oldSessionId, $defaultRoute);
    }

    public function showDeviceVerify(Request $request, DeviceSecurityService $deviceSecurity): View|RedirectResponse
    {
        $userId = $request->session()->get('pending_device_user_id');
        if (!$userId) {
            return redirect()->route('login');
        }

        $user = User::findOrFail($userId);
        $devices = $user->registeredDevices()->where('is_active', true)->whereNull('revoked_at')->get();
        $limitReached = $devices->count() >= $deviceSecurity->maxDevices();
        $removalAllowed = Setting::getValue('student_device_removal_allowed', '1') === '1';

        return view('auth.device-verify', compact('user', 'devices', 'limitReached', 'removalAllowed'));
    }

    public function verifyDeviceOtp(Request $request, DeviceSecurityService $deviceSecurity, SessionSecurityService $sessionSecurity): RedirectResponse
    {
        $userId = $request->session()->get('pending_device_user_id');
        $rawToken = $request->session()->get('pending_device_token');
        if (!$userId || !$rawToken) {
            return redirect()->route('login');
        }

        $data = $request->validate(['otp' => ['required', 'string', 'size:6']]);
        $user = User::findOrFail($userId);

        $result = $deviceSecurity->verifyDeviceOtp($user, $rawToken, $data['otp'], $request);
        if (!$result['ok']) {
            return back()->withErrors(['otp' => $result['error']]);
        }

        if (!empty($result['limit_reached'])) {
            $request->session()->put('pending_device_otp_verified', true);
            return back()->withErrors([
                'otp' => 'Maximum registered device limit reached. Remove an existing device below or request admin assistance.',
            ]);
        }

        return $this->completeDeviceLogin($request, $user, $sessionSecurity);
    }

    public function removeDeviceDuringVerify(Request $request, RegisteredDevice $registeredDevice, DeviceSecurityService $deviceSecurity, SessionSecurityService $sessionSecurity): RedirectResponse
    {
        $userId = $request->session()->get('pending_device_user_id');
        $rawToken = $request->session()->get('pending_device_token');
        if (!$userId || !$rawToken || !$request->session()->get('pending_device_otp_verified')) {
            return redirect()->route('login');
        }

        if (Setting::getValue('student_device_removal_allowed', '1') !== '1') {
            return back()->withErrors(['otp' => 'Device removal is disabled by admin policy. Please request admin assistance.']);
        }

        $user = User::findOrFail($userId);
        abort_unless($registeredDevice->user_id === $user->id, 403);

        $deviceSecurity->removeDevice($user, $registeredDevice->id, $user, $request);
        $deviceSecurity->registerDevice($user, $request, $rawToken);

        return $this->completeDeviceLogin($request, $user, $sessionSecurity);
    }

    public function requestDeviceAssistance(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('pending_device_user_id');
        if (!$userId) {
            return redirect()->route('login');
        }

        SupportTicket::create([
            'ticket_number' => 'TKT-' . strtoupper(Str::random(7)),
            'user_id' => $userId,
            'subject' => 'Device Limit Reached — Assistance Requested',
            'category' => 'course_access',
            'message' => 'Student requested admin assistance to reset or manage registered devices.',
            'status' => 'open',
        ]);

        return back()->with('status', 'Admin assistance ticket submitted. Our support team will help you shortly.');
    }

    public function resendDeviceOtp(Request $request, DeviceSecurityService $deviceSecurity): RedirectResponse
    {
        $userId = $request->session()->get('pending_device_user_id');
        $rawToken = $request->session()->get('pending_device_token');
        if (!$userId || !$rawToken) {
            return redirect()->route('login');
        }

        $user = User::findOrFail($userId);
        [$ok, $err, $otp] = $deviceSecurity->issueDeviceOtp($user, $rawToken, $request);
        if (!$ok) {
            return back()->withErrors(['otp' => $err]);
        }

        $resp = back()->with('status', "A new verification code was sent to {$user->maskedEmail()}.");
        if (app()->environment('local', 'testing')) {
            $resp->with('demo_device_otp', $otp);
        }
        return $resp;
    }

    protected function completeDeviceLogin(Request $request, User $user, SessionSecurityService $sessionSecurity): RedirectResponse
    {
        $remember = (bool) $request->session()->pull('pending_device_remember', false);
        $request->session()->forget(['pending_device_user_id', 'pending_device_token', 'pending_device_otp_verified']);

        $oldSessionId = $request->session()->getId();
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $sessionSecurity->registerLoginSession($user, $request);

        $defaultRoute = $user->isStaff() ? route('admin.dashboard') : route('student.dashboard');
        return $this->postAuthRedirect($request, $user, $oldSessionId, $defaultRoute)
            ->with('status', 'New device verified and registered.');
    }

    protected function postAuthRedirect(Request $request, User $user, string $oldSessionId, string $defaultRoute): RedirectResponse
    {
        Cart::whereNull('user_id')
            ->where('session_id', $oldSessionId)
            ->update(['user_id' => $user->id, 'session_id' => null]);

        $redirectTo = (string) $request->input('redirect_to', '');
        $appUrl = rtrim(url('/'), '/');
        $isSafeRelative = str_starts_with($redirectTo, '/')
            && !str_starts_with($redirectTo, '//')
            && !str_starts_with($redirectTo, '/\\');
        $isSameOrigin = $redirectTo === $appUrl || str_starts_with($redirectTo, $appUrl . '/');
        if ($redirectTo !== '' && ($isSafeRelative || $isSameOrigin)) {
            return redirect()->to($redirectTo);
        }

        if (!$user->isStaff() && Cart::where('user_id', $user->id)->exists()) {
            return redirect()->route('checkout.show');
        }

        return redirect()->intended($defaultRoute);
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request, SessionSecurityService $sessionSecurity): RedirectResponse
    {
        $hasUsername = Schema::hasColumn('users', 'username');
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
        if ($hasUsername) {
            $rules['username'] = ['nullable', 'string', 'max:80', 'alpha_dash', 'unique:users,username'];
        }
        $data = $request->validate($rules);

        $attrs = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'status' => 'active',
            'max_concurrent_sessions' => 2,
        ];
        if ($hasUsername) {
            $attrs['username'] = !empty($data['username']) ? $data['username'] : null;
        }

        $user = User::create($attrs);

        $studentRole = Role::where('slug', 'student')->first();
        if ($studentRole) {
            $user->roles()->sync([$studentRole->id]);
        }

        $oldSessionId = $request->session()->getId();
        Auth::login($user);
        $request->session()->regenerate();
        $sessionSecurity->registerLoginSession($user, $request);

        return $this->postAuthRedirect($request, $user, $oldSessionId, route('student.dashboard'))
            ->with('status', 'Welcome to RDH Academy! Complete your enrollment below.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            DeviceSession::where('user_id', $user->id)
                ->where('session_id', $request->session()->getId())
                ->update(['is_active' => false]);
            AuditLog::record('auth.logout', $user, [], $user->id, $request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string']]);
        $input = trim($data['email']);
        $lowerInput = mb_strtolower($input);

        $rateKey = 'password-reset:' . $request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            return back()->withErrors(['email' => "Too many reset requests. Please try again in {$seconds} seconds."]);
        }
        RateLimiter::hit($rateKey, 600);

        $cleanPhone = preg_replace('/[^0-9+]/', '', $input);
        $hasUsername = Schema::hasColumn('users', 'username');

        $user = User::query()
            ->where(function ($q) use ($input, $lowerInput, $cleanPhone, $hasUsername) {
                $q->whereRaw('LOWER(email) = ?', [$lowerInput])
                    ->orWhere('phone', $input);
                if ($cleanPhone !== '' && $cleanPhone !== $input) {
                    $q->orWhere('phone', $cleanPhone);
                }
                if ($hasUsername) {
                    $q->orWhereRaw('LOWER(username) = ?', [$lowerInput]);
                }
                $q->orWhereRaw('LOWER(email) LIKE ?', [$lowerInput . '@%']);
            })
            ->first();

        if ($user) {
            $token = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($token), 'created_at' => now()]
            );

            $baseUrl = rtrim((string) config('app.url'), '/');
            $resetPath = route('password.reset', ['token' => $token, 'email' => $user->email], false);
            $resetUrl = $baseUrl ? ($baseUrl . $resetPath) : url($resetPath);

            try {
                Mail::send('emails.password-reset', ['user' => $user, 'resetUrl' => $resetUrl], function ($message) use ($user) {
                    $message->to($user->email, $user->name)
                        ->subject('Reset Your RDH Academy Password');
                });
            } catch (\Throwable $e) {
                Log::warning('Password reset email failed to send', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }

            AuditLog::record('auth.password_reset_requested', $user, [], $user->id, $request);

            $resp = back()->with('status', 'If an account matches those details, a password reset link has been sent to its registered email address.');
            if (app()->environment('local', 'testing')) {
                $resp->with('demo_reset_url', $resetUrl);
            }
            return $resp;
        }

        return back()->with('status', 'If an account matches those details, a password reset link has been sent to its registered email address.');
    }

    public function showResetPassword(Request $request, string $token): View
    {
        $email = (string) $request->query('email', '');
        $tokenValid = false;
        $tokenError = null;

        if ($email === '') {
            $tokenError = 'Missing email address in reset link. Please request a new password reset.';
        } else {
            $record = DB::table('password_reset_tokens')->where('email', $email)->first();
            if (!$record || !Hash::check($token, $record->token)) {
                $tokenError = 'This password reset link is invalid or has already been used.';
            } elseif ($record->created_at && now()->diffInMinutes($record->created_at) > 60) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
                $tokenError = 'This password reset link has expired. Please request a new one.';
            } else {
                $tokenValid = true;
            }
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
            'tokenValid' => $tokenValid,
            'tokenError' => $tokenError,
        ]);
    }

    public function resetPassword(Request $request, SessionSecurityService $sessionSecurity, DeviceSecurityService $deviceSecurity): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $data['email'])->first();
        if (!$record || !Hash::check($data['token'], $record->token)) {
            return back()->withErrors(['email' => 'Invalid or expired password reset token.']);
        }

        if ($record->created_at && now()->diffInMinutes($record->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $data['email'])->delete();
            return back()->withErrors(['email' => 'This password reset link has expired. Please request a new one.']);
        }

        $user = User::where('email', $data['email'])->firstOrFail();
        $user->update(['password' => Hash::make($data['password'])]);
        DB::table('password_reset_tokens')->where('email', $data['email'])->delete();

        AuditLog::record('auth.password_reset', $user, [], $user->id, $request);

        if ($user->status !== 'active') {
            return redirect()->route('login')->withErrors(['email' => 'Your account is suspended. Contact support.']);
        }

        $oldSessionId = $request->session()->getId();
        Auth::login($user);
        $rawDeviceToken = $deviceSecurity->getOrCreateRawDeviceToken($request);
        $existingDevice = $deviceSecurity->findRegisteredDevice($user, $request);
        if (!$existingDevice && $user->registeredDevices()->where('is_active', true)->whereNull('revoked_at')->count() < $deviceSecurity->maxDevices()) {
            $deviceSecurity->registerDevice($user, $request, $rawDeviceToken);
        }
        $request->session()->regenerate();
        $sessionSecurity->registerLoginSession($user, $request);

        $defaultRoute = $user->isStaff() ? route('admin.dashboard') : route('student.dashboard');
        return $this->postAuthRedirect($request, $user, $oldSessionId, $defaultRoute)
            ->with('status', 'Your password has been updated and you are now signed in!');
    }
}
