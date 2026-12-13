<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RegisteredDevice;
use App\Models\Role;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\DeviceSecurityService;
use App\Services\PaymentVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminCommerceController extends Controller
{
    public function orders(): View
    {
        $orders = Order::with(['user', 'payments', 'items'])->latest()->paginate(20);
        return view('admin.orders.index', compact('orders'));
    }

    public function verifyManualPayment(Request $request, Payment $payment, PaymentVerificationService $service): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', 'in:paid,failed']])['status'];
        $service->verifyAndCompletePayment($payment, $status, ['verified_by_admin' => auth()->user()->email], auth()->user());

        return back()->with('status', "Payment {$payment->transaction_reference} marked as {$status}.");
    }

    public function refundPayment(Request $request, Payment $payment, PaymentVerificationService $service): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $service->refundPayment($payment, (float) $data['amount'], $data['reason'], auth()->user());

        return back()->with('status', 'Refund processed and associated course access revoked.');
    }

    public function students(Request $request): View
    {
        $query = User::with(['roles', 'enrollments.course', 'registeredDevices' => fn ($q) => $q->where('is_active', true)->whereNull('revoked_at')])
            ->whereHas('roles', fn ($q) => $q->where('slug', 'student'));

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $students = $query->latest()->paginate(20)->withQueryString();

        return view('admin.students.index', compact('students'));
    }

    public function revokeDevice(Request $request, RegisteredDevice $registeredDevice, DeviceSecurityService $deviceSecurity): RedirectResponse
    {
        $deviceSecurity->removeDevice($registeredDevice->user, $registeredDevice->id, auth()->user(), $request);
        return back()->with('status', "Device {$registeredDevice->device_name} revoked for {$registeredDevice->user->name}.");
    }

    public function toggleStudentStatus(Request $request, User $user): RedirectResponse
    {
        $newStatus = $user->status === 'active' ? 'suspended' : 'active';
        $user->update(['status' => $newStatus]);

        AuditLog::record('student.status_changed', $user, ['status' => $newStatus], auth()->id(), $request);

        return back()->with('status', "Student {$user->name} is now {$newStatus}.");
    }

    public function destroyStudent(Request $request, User $user): RedirectResponse
    {
        if ($user->id === auth()->id() || $user->isStaff()) {
            return back()->withErrors(['student' => 'Staff or currently signed-in accounts cannot be deleted from here.']);
        }

        $name = $user->name;
        $email = $user->email;
        $userId = $user->id;

        DB::transaction(function () use ($user, $userId, $name, $email, $request) {
            DB::table('sessions')->where('user_id', $userId)->delete();
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            AuditLog::record('student.deleted', null, [
                'deleted_user_id' => $userId,
                'name' => $name,
                'email' => $email,
            ], auth()->id(), $request);
            $user->delete();
        });

        return back()->with('status', "Student account {$name} ({$email}) has been permanently deleted.");
    }

    public function updateEnrollment(Request $request, Enrollment $enrollment): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,suspended,revoked,expired,completed'],
            'expires_at' => ['nullable', 'date'],
            'revoked_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $enrollment->update($data);
        AuditLog::record('enrollment.updated', $enrollment, $data);

        return back()->with('status', 'Enrollment access updated.');
    }

    public function tickets(): View
    {
        $tickets = SupportTicket::with(['user', 'course', 'order'])->latest()->paginate(20);
        return view('admin.tickets.index', compact('tickets'));
    }

    public function replyTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
            'admin_reply' => ['required', 'string', 'max:3000'],
        ]);

        $ticket->update([
            'status' => $data['status'],
            'admin_reply' => $data['admin_reply'],
            'replied_by' => auth()->id(),
            'replied_at' => now(),
        ]);

        UserNotification::notifyUser(
            $ticket->user_id,
            "Support Ticket {$ticket->ticket_number} Updated",
            "Our team replied to your ticket: {$ticket->subject}",
            'info',
            route('student.tickets')
        );

        AuditLog::record('ticket.replied', $ticket, ['status' => $data['status']]);

        return back()->with('status', 'Reply sent to student.');
    }

    public function staffRoles(): View
    {
        $users = User::with('roles')->get();
        $roles = Role::with('permissions')->get();
        return view('admin.roles.index', compact('users', 'roles'));
    }

    public function assignRole(Request $request, User $user): RedirectResponse
    {
        $roleId = $request->validate(['role_id' => ['required', 'exists:roles,id']])['role_id'];
        $user->roles()->sync([$roleId]);

        AuditLog::record('user.role_assigned', $user, ['role_id' => $roleId]);

        return back()->with('status', "Updated role for {$user->name}.");
    }
}
