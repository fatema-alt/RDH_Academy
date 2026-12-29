<?php

namespace App\Http\Controllers;

use App\Models\ActivePlaybackSession;
use App\Models\AuditLog;
use App\Models\DeviceSession;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\RegisteredDevice;
use App\Models\Setting;
use App\Models\SupportTicket;
use App\Models\UserNotification;
use App\Services\DeviceSecurityService;
use App\Services\EpsPaymentService;
use App\Services\PaymentVerificationService;
use App\Services\SessionSecurityService;
use App\Services\UpgradeAlertService;
use App\Services\VideoSecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function dashboard(UpgradeAlertService $upgradeAlertService): View
    {
        $user = auth()->user();

        $enrollments = Enrollment::with(['course.courseType', 'course.category', 'batch.schedules', 'certificate'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $activeEnrollments = $enrollments->filter(fn (Enrollment $e) => $e->isAccessible());
        $completedCount = $enrollments->where('status', 'completed')->count();
        $certificatesCount = $user->certificates()->where('status', 'valid')->count();
        $completedLessonsCount = $user->lessonProgress()->where('is_completed', true)->count();
        $activeDevicesCount = $user->deviceSessions()->where('is_active', true)->count();

        $avgProgress = $activeEnrollments->isNotEmpty()
            ? (int) round($activeEnrollments->avg(fn (Enrollment $e) => $e->completionPercentage()))
            : 0;

        $upcomingBatches = $activeEnrollments->pluck('batch')->filter()->unique('id');
        $recentOrders = Order::with('items')->where('user_id', $user->id)->latest()->take(5)->get();
        $notifications = UserNotification::where('user_id', $user->id)->latest()->take(6)->get();
        $upgradeAlert = $upgradeAlertService->getAlertForUser($user);

        return view('student.dashboard', compact(
            'user',
            'activeEnrollments',
            'completedCount',
            'certificatesCount',
            'completedLessonsCount',
            'activeDevicesCount',
            'avgProgress',
            'upcomingBatches',
            'recentOrders',
            'notifications',
            'upgradeAlert'
        ));
    }

    public function courses(UpgradeAlertService $upgradeAlertService): View
    {
        $user = auth()->user();
        $enrollments = Enrollment::with(['course.courseType', 'course.instructor', 'order', 'certificate'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $active = $enrollments->filter(fn (Enrollment $e) => $e->status === 'active' && $e->isAccessible());
        $completed = $enrollments->filter(fn (Enrollment $e) => $e->status === 'completed');
        $expired = $enrollments->filter(fn (Enrollment $e) => in_array($e->status, ['expired', 'suspended', 'revoked'], true) || ($e->expires_at && $e->expires_at->isPast()));
        $pendingOrders = Order::with('items.course')->where('user_id', $user->id)->where('status', 'pending')->latest()->get();
        $upgradeAlert = $upgradeAlertService->getAlertForUser($user);

        return view('student.courses', compact('active', 'completed', 'expired', 'pendingOrders', 'upgradeAlert'));
    }

    public function orders(EpsPaymentService $eps, PaymentVerificationService $verificationService): View
    {
        $unlocked = $eps->syncPendingPaymentsForUser((int) auth()->id(), $verificationService);
        if ($unlocked > 0) {
            session()->flash('status', 'EPS payment verified automatically! Your course access has been unlocked.');
        }

        $orders = Order::with(['items.course', 'payments'])
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(10);

        return view('student.orders', compact('orders'));
    }

    public function verifyEpsOrder(
        Request $request,
        Order $order,
        EpsPaymentService $eps,
        PaymentVerificationService $verificationService
    ): RedirectResponse {
        abort_unless($order->user_id === auth()->id(), 403);

        $payment = $order->payments()->where('gateway', 'eps')->latest('id')->first();
        if (!$payment) {
            return back()->withErrors(['payment' => 'No EPS payment record found for this order.']);
        }

        if ($payment->status === 'paid') {
            return back()->with('status', 'This order is already paid and unlocked.');
        }

        try {
            $updated = $eps->syncPendingPayment($payment, $verificationService, [
                'callback_ip' => $request->ip(),
                'verified_via' => 'student_manual_eps_check',
            ]);
        } catch (\Throwable $e) {
            return back()->withErrors(['payment' => 'Could not reach EPS right now: ' . $e->getMessage()]);
        }

        if ($updated->status === 'paid') {
            return redirect()->route('student.courses')
                ->with('status', 'Payment verified via EPS! Your course access has been unlocked.');
        }

        if ($updated->status === 'pending') {
            return back()->with('status', 'EPS reports this payment is still pending. Please check again shortly.');
        }

        return back()->withErrors(['payment' => 'EPS reported payment status: ' . ucfirst($updated->status) . '.']);
    }

    public function invoice(Order $order): View
    {
        abort_unless($order->user_id === auth()->id() || auth()->user()->isStaff(), 403);
        $order->load(['items.course', 'payments', 'coupon']);
        return view('student.invoice', compact('order'));
    }

    public function profile(): View
    {
        return view('student.profile', ['user' => auth()->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $payload = [
            'name' => $data['name'],
            'phone' => $data['phone'],
            'bio' => $data['bio'] ?? null,
        ];

        if (!empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);
        AuditLog::record('student.profile_updated', $user, [], $user->id, $request);

        return back()->with('status', 'Profile updated successfully.');
    }

    public function verifyContact(Request $request): RedirectResponse
    {
        $type = $request->validate(['type' => ['required', 'in:email,phone']])['type'];
        $user = auth()->user();

        if ($type === 'email') {
            $user->update(['email_verified_at' => now()]);
        } else {
            $user->update(['phone_verified_at' => now()]);
        }

        return back()->with('status', ucfirst($type) . ' verified successfully.');
    }

    public function sessions(Request $request, DeviceSecurityService $deviceSecurity, VideoSecurityService $videoSecurity): View
    {
        $user = auth()->user();
        $videoSecurity->cleanupExpiredPlaybackSessions($user->id);

        $sessions = DeviceSession::where('user_id', $user->id)
            ->orderByDesc('is_active')
            ->orderByDesc('last_active_at')
            ->get();

        $registeredDevices = RegisteredDevice::where('user_id', $user->id)
            ->where('is_active', true)
            ->whereNull('revoked_at')
            ->orderByDesc('last_active_at')
            ->get();

        $activePlaybackSessions = ActivePlaybackSession::with(['lesson.course', 'device'])
            ->where('user_id', $user->id)
            ->whereNull('ended_at')
            ->where('expires_at', '>=', now())
            ->latest('last_heartbeat_at')
            ->get();

        $currentDevice = $deviceSecurity->findRegisteredDevice($user, $request);

        return view('student.sessions', [
            'sessions' => $sessions,
            'registeredDevices' => $registeredDevices,
            'activePlaybackSessions' => $activePlaybackSessions,
            'currentDeviceId' => $currentDevice?->id,
            'currentSessionId' => session()->getId(),
            'maxDevices' => $deviceSecurity->maxDevices(),
            'maxSessions' => $user->max_concurrent_sessions,
            'removalAllowed' => Setting::getValue('student_device_removal_allowed', '1') === '1',
        ]);
    }

    public function removeRegisteredDevice(Request $request, RegisteredDevice $registeredDevice, DeviceSecurityService $deviceSecurity): RedirectResponse
    {
        abort_unless($registeredDevice->user_id === auth()->id(), 403);
        if (Setting::getValue('student_device_removal_allowed', '1') !== '1') {
            return back()->withErrors(['device' => 'Device removal is currently restricted by admin policy.']);
        }

        $deviceSecurity->removeDevice(auth()->user(), $registeredDevice->id, auth()->user(), $request);
        return back()->with('status', 'Registered device removed.');
    }

    public function endPlaybackSession(ActivePlaybackSession $activePlaybackSession): RedirectResponse
    {
        abort_unless($activePlaybackSession->user_id === auth()->id(), 403);
        $activePlaybackSession->update([
            'ended_at' => now(),
            'end_reason' => 'manual',
        ]);

        return back()->with('status', 'Active playback session ended.');
    }

    public function revokeSession(Request $request, DeviceSession $deviceSession, SessionSecurityService $service): RedirectResponse
    {
        abort_unless($deviceSession->user_id === auth()->id(), 403);
        $service->revokeSession(auth()->user(), $deviceSession->id, $request);

        return back()->with('status', 'Device session signed out remotely.');
    }

    public function notifications(): View
    {
        $notifications = UserNotification::where('user_id', auth()->id())->latest()->paginate(15);
        return view('student.notifications', compact('notifications'));
    }

    public function markNotificationsRead(): RedirectResponse
    {
        UserNotification::where('user_id', auth()->id())->whereNull('read_at')->update(['read_at' => now()]);
        return back()->with('status', 'All notifications marked as read.');
    }

    public function pollNotifications(): JsonResponse
    {
        $userId = auth()->id();
        $latest = UserNotification::where('user_id', $userId)->latest('id')->first();
        $unreadCount = UserNotification::where('user_id', $userId)->whereNull('read_at')->count();

        return response()->json([
            'unread_count' => $unreadCount,
            'alerts_count' => $unreadCount,
            'latest_id' => $latest?->id ?? 0,
            'latest_title' => $latest?->title,
            'latest_message' => $latest?->message,
        ]);
    }

    public function tickets(): View
    {
        $user = auth()->user();
        $tickets = SupportTicket::with(['course', 'order'])->where('user_id', $user->id)->latest()->get();
        $courses = Enrollment::with('course')->where('user_id', $user->id)->get()->pluck('course')->filter();
        $orders = Order::where('user_id', $user->id)->latest()->get();

        return view('student.tickets', compact('tickets', 'courses', 'orders'));
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:190'],
            'category' => ['required', 'in:course_access,payment,technical,general'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $ticket = SupportTicket::create([
            'ticket_number' => 'TKT-' . strtoupper(Str::random(7)),
            'user_id' => auth()->id(),
            'course_id' => $data['course_id'] ?? null,
            'order_id' => $data['order_id'] ?? null,
            'subject' => $data['subject'],
            'category' => $data['category'],
            'message' => $data['message'],
            'status' => 'open',
        ]);

        // Notify support staff in-app
        $staffRecipients = \App\Models\User::where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->where('is_staff', true))
            ->take(15)
            ->get()
            ->filter(fn ($staff) => $staff->hasAnyPermission(['support.manage', 'support.view']));

        foreach ($staffRecipients as $staff) {
            UserNotification::notifyUser(
                $staff->id,
                "New Support Ticket {$ticket->ticket_number}",
                auth()->user()->name . ": {$ticket->subject}",
                'support',
                route('admin.tickets.index')
            );
        }

        return back()->with('status', 'Support ticket submitted. Our team will respond shortly.');
    }
}
