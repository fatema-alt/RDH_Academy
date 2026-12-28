<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AbandonedCart;
use App\Models\AuditLog;
use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Refund;
use App\Models\RegisteredDevice;
use App\Models\Role;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\DeviceSecurityService;
use App\Services\EpsPaymentService;
use App\Services\PaymentVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminCommerceController extends Controller
{
    public function orders(): View
    {
        $orders = Order::with(['user', 'payments.refunds.initiator', 'items'])->latest()->paginate(20);
        return view('admin.orders.index', compact('orders'));
    }

    public function verifyManualPayment(Request $request, Payment $payment, PaymentVerificationService $service): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', 'in:paid,failed']])['status'];
        $service->verifyAndCompletePayment($payment, $status, ['verified_by_admin' => auth()->user()->email], auth()->user());

        return back()->with('status', "Payment {$payment->transaction_reference} marked as {$status}.");
    }

    public function updateOrderStatus(Request $request, Order $order, PaymentVerificationService $service): RedirectResponse
    {
        $newStatus = $request->validate([
            'status' => ['required', 'in:pending,paid,failed,refunded,cancelled'],
        ])['status'];

        $oldStatus = $order->status;

        if ($oldStatus === $newStatus) {
            return back()->with('status', "Order {$order->order_number} is already {$newStatus}.");
        }

        $payment = $order->payments()->latest('id')->first();

        if ($newStatus === 'paid') {
            if ($payment) {
                $service->verifyAndCompletePayment($payment, 'paid', [
                    'status_changed_by_admin' => auth()->user()->email,
                ], auth()->user());
            } else {
                DB::transaction(function () use ($order, $oldStatus, $request) {
                    $order->update(['status' => 'paid']);
                    foreach ($order->items as $item) {
                        $durationDays = $item->variant?->access_duration_days ?? $item->course?->access_duration_days;
                        Enrollment::updateOrCreate(
                            ['user_id' => $order->user_id, 'course_id' => $item->course_id],
                            [
                                'course_variant_id' => $item->course_variant_id,
                                'order_id' => $order->id,
                                'batch_id' => $item->batch_id,
                                'status' => 'active',
                                'enrolled_at' => now(),
                                'expires_at' => $durationDays ? now()->addDays($durationDays) : null,
                                'revoked_reason' => null,
                            ]
                        );
                    }
                    AuditLog::record('order.status_updated', $order, ['from' => $oldStatus, 'to' => 'paid'], auth()->id(), $request);
                });
            }

            return back()->with('status', "Order {$order->order_number} updated to Paid and course access unlocked.");
        }

        DB::transaction(function () use ($order, $payment, $oldStatus, $newStatus, $request) {
            $order->update(['status' => $newStatus]);

            if ($payment) {
                $payment->update([
                    'status' => $newStatus,
                    'gateway_payload' => array_merge($payment->gateway_payload ?? [], [
                        'status_changed_by_admin' => auth()->user()->email,
                        'status_changed_at' => now()->toIso8601String(),
                    ]),
                ]);
            }

            if ($oldStatus === 'paid' || $order->enrollments()->where('status', 'active')->exists()) {
                $order->enrollments()
                    ->where('status', 'active')
                    ->update([
                        'status' => 'revoked',
                        'revoked_reason' => "Order status changed to {$newStatus} by admin",
                    ]);
            }

            AuditLog::record('order.status_updated', $order, [
                'from' => $oldStatus,
                'to' => $newStatus,
            ], auth()->id(), $request);
        });

        return back()->with('status', "Order {$order->order_number} status updated from {$oldStatus} to {$newStatus}.");
    }

    public function destroyOrder(Request $request, Order $order): RedirectResponse
    {
        $orderNumber = $order->order_number;
        $orderId = $order->id;

        DB::transaction(function () use ($order, $orderId, $orderNumber, $request) {
            $order->enrollments()->delete();
            AuditLog::record('order.deleted', null, [
                'deleted_order_id' => $orderId,
                'order_number' => $orderNumber,
                'student_email' => $order->student_email,
                'total_amount' => $order->total_amount,
            ], auth()->id(), $request);
            $order->delete();
        });

        return redirect()->route('admin.orders.index')->with('status', "Order {$orderNumber} and its related records have been deleted.");
    }

    public function destroyPayment(Request $request, Payment $payment): RedirectResponse
    {
        $ref = $payment->transaction_reference;
        $paymentId = $payment->id;
        $order = $payment->order;

        DB::transaction(function () use ($payment, $paymentId, $ref, $order, $request) {
            AuditLog::record('payment.deleted', null, [
                'deleted_payment_id' => $paymentId,
                'transaction_reference' => $ref,
                'amount' => $payment->amount,
                'order_id' => $order?->id,
            ], auth()->id(), $request);

            $payment->delete();

            if ($order && !$order->payments()->where('status', 'paid')->exists() && $order->status === 'paid') {
                $order->update(['status' => 'pending']);
            }
        });

        return back()->with('status', "Payment {$ref} deleted.");
    }

    public function destroyRefund(Request $request, Refund $refund): RedirectResponse
    {
        $refundId = $refund->id;

        DB::transaction(function () use ($refund, $refundId, $request) {
            AuditLog::record('refund.deleted', null, [
                'deleted_refund_id' => $refundId,
                'order_id' => $refund->order_id,
                'amount' => $refund->amount,
            ], auth()->id(), $request);
            $refund->delete();
        });

        return back()->with('status', "Refund #{$refundId} deleted.");
    }

    public function syncEpsPayment(
        Request $request,
        Payment $payment,
        EpsPaymentService $eps,
        PaymentVerificationService $service
    ): RedirectResponse {
        if ($payment->gateway !== 'eps') {
            return back()->withErrors(['payment' => 'Selected payment is not an EPS payment.']);
        }

        try {
            $updated = $eps->syncPendingPayment($payment, $service, [
                'callback_ip' => $request->ip(),
                'verified_via' => 'admin_eps_sync',
            ]);
        } catch (\Throwable $e) {
            return back()->withErrors(['payment' => 'EPS sync failed: ' . $e->getMessage()]);
        }

        if ($updated->status === 'paid') {
            return back()->with('status', "EPS payment {$payment->transaction_reference} verified as Paid and course access unlocked.");
        }

        if ($updated->status === 'pending') {
            return back()->with('status', "EPS reports {$payment->transaction_reference} is still pending.");
        }

        return back()->with('status', "EPS payment {$payment->transaction_reference} synced with status: {$updated->status}.");
    }

    public function initiateRefund(Request $request, Payment $payment, PaymentVerificationService $service): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:' . max(1, (float) $payment->amount)],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $service->initiateRefund($payment, (float) $data['amount'], $data['reason'], auth()->user());

        return back()->with('status', 'Refund request initiated and awaiting approval.');
    }

    public function approveRefund(Request $request, Refund $refund, PaymentVerificationService $service): RedirectResponse
    {
        $data = $request->validate([
            'gateway_refund_reference' => ['nullable', 'string', 'max:120'],
        ]);

        $service->approveRefund($refund, auth()->user(), $data['gateway_refund_reference'] ?? null);

        return back()->with('status', 'Refund approved, processed, and course access revoked.');
    }

    public function refundPayment(Request $request, Payment $payment, PaymentVerificationService $service): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:' . max(1, (float) $payment->amount)],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $service->refundPayment($payment, (float) $data['amount'], $data['reason'], auth()->user());

        return back()->with('status', 'Refund processed and associated course access revoked.');
    }

    public function students(Request $request): View
    {
        $query = User::with(['roles', 'enrollments.course', 'registeredDevices' => fn ($q) => $q->where('is_active', true)->whereNull('revoked_at')])
            ->whereHas('roles', fn ($q) => $q->where('slug', 'student'));

        if (auth()->user()->isScopedTrainer()) {
            $courseIds = auth()->user()->assignedCourseIds();
            $query->whereHas('enrollments', fn ($q) => $q->whereIn('course_id', $courseIds ?: [-1]));
        }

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
        Gate::authorize('update', $enrollment);

        $data = $request->validate([
            'status' => ['required', 'in:active,suspended,revoked,expired,completed'],
            'expires_at' => ['nullable', 'date'],
            'revoked_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $enrollment->update($data);
        AuditLog::record('enrollment.updated', $enrollment, $data);

        return back()->with('status', 'Enrollment access updated.');
    }

    public function tickets(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $priority = (string) $request->query('priority', 'all');

        $query = SupportTicket::with(['user', 'course', 'order', 'assignee', 'replies.user'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if ($priority !== 'all') {
            $query->where('priority', $priority);
        }

        $tickets = $query->paginate(20)->withQueryString();
        $staffUsers = User::whereHas('roles', fn ($q) => $q->where('is_staff', true))->orderBy('name')->get();
        $staffPerformance = SupportTicket::whereNotNull('replied_by')
            ->with('replier:id,name')
            ->selectRaw("replied_by, COUNT(*) as replies_count, SUM(CASE WHEN status IN ('resolved', 'closed') THEN 1 ELSE 0 END) as resolved_count")
            ->groupBy('replied_by')
            ->get();

        return view('admin.tickets.index', compact('tickets', 'staffUsers', 'staffPerformance', 'status', 'priority'));
    }

    public function replyTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
            'priority' => ['sometimes', 'in:low,normal,high,urgent'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'admin_reply' => ['required', 'string', 'max:3000'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
            'is_internal' => ['nullable', 'boolean'],
        ]);

        $isInternal = $request->boolean('is_internal');

        \App\Models\SupportTicketReply::create([
            'support_ticket_id' => $ticket->id,
            'user_id' => auth()->id(),
            'message' => $data['admin_reply'],
            'is_internal' => $isInternal,
        ]);

        $ticket->update([
            'status' => $data['status'],
            'priority' => $data['priority'] ?? $ticket->priority,
            'assigned_to' => array_key_exists('assigned_to', $data) ? $data['assigned_to'] : $ticket->assigned_to,
            'admin_reply' => $isInternal ? $ticket->admin_reply : $data['admin_reply'],
            'internal_notes' => $data['internal_notes'] ?? $ticket->internal_notes,
            'replied_by' => auth()->id(),
            'replied_at' => now(),
            'resolved_at' => in_array($data['status'], ['resolved', 'closed'], true) ? ($ticket->resolved_at ?? now()) : null,
        ]);

        if (!$isInternal) {
            UserNotification::notifyUser(
                $ticket->user_id,
                "Support Ticket {$ticket->ticket_number} Updated",
                "Our team replied to your ticket: {$ticket->subject}",
                'info',
                route('student.tickets')
            );

            $ticket->loadMissing('user');
            if ($ticket->user?->email) {
                app(\App\Services\CommunicationService::class)->sendTemplateOrFallback(
                    $ticket->user,
                    'email',
                    $ticket->user->email,
                    'support_ticket_reply',
                    "Update on Ticket {$ticket->ticket_number}: {$ticket->subject}",
                    "Hello {{name}},\n\nOur support team has replied to your ticket ({$ticket->ticket_number}):\n\n{$data['admin_reply']}\n\nView your tickets in the Student Portal.",
                    ['name' => $ticket->user->name, 'ticket_number' => $ticket->ticket_number],
                    auth()->id()
                );
            }
        }

        AuditLog::record('ticket.replied', $ticket, ['status' => $data['status'], 'is_internal' => $isInternal]);

        return back()->with('status', $isInternal ? 'Internal note saved.' : 'Reply sent to student.');
    }

    public function staffRoles(): View
    {
        Gate::authorize('viewAny', Role::class);

        $users = User::with('roles')->orderBy('name')->get();
        $roles = Role::with('permissions')->orderBy('id')->get();
        $permissionGroups = Permission::orderBy('group')->orderBy('name')->get()->groupBy('group');

        return view('admin.roles.index', compact('users', 'roles', 'permissionGroups'));
    }

    public function storeRole(Request $request): RedirectResponse
    {
        Gate::authorize('create', Role::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_staff' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $slug = Str::slug($data['name']);
        if ($slug === '' || Role::where('slug', $slug)->exists()) {
            return back()->withErrors(['role' => 'A role with this name/slug already exists.']);
        }

        $permissionIds = $this->filterAllowedPermissionIds($data['permissions'] ?? []);

        $role = Role::create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'is_staff' => $request->boolean('is_staff', true),
            'is_system' => false,
        ]);

        $role->permissions()->sync($permissionIds);

        AuditLog::record('role.created', $role, [
            'slug' => $role->slug,
            'is_staff' => $role->is_staff,
            'permission_count' => count($permissionIds),
        ], auth()->id(), $request);

        return back()->with('status', "Custom role {$role->name} created.");
    }

    public function updateRole(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('update', $role);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_staff' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $permissionIds = $this->filterAllowedPermissionIds($data['permissions'] ?? []);

        $role->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_staff' => $role->slug === 'student' ? false : ($role->slug === 'super-admin' ? true : $request->boolean('is_staff', $role->is_staff)),
        ]);

        if ($role->slug !== 'super-admin') {
            $role->permissions()->sync($permissionIds);
        }

        AuditLog::record('role.updated', $role, [
            'slug' => $role->slug,
            'permission_count' => count($permissionIds),
        ], auth()->id(), $request);

        return back()->with('status', "Role {$role->name} permissions updated.");
    }

    public function destroyRole(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('delete', $role);

        if ($role->users()->exists()) {
            return back()->withErrors(['role' => 'Reassign users away from this role before deleting it.']);
        }

        $name = $role->name;
        $slug = $role->slug;
        $role->delete();

        AuditLog::record('role.deleted', null, ['name' => $name, 'slug' => $slug], auth()->id(), $request);

        return back()->with('status', "Role {$name} deleted.");
    }

    public function assignRole(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('viewAny', Role::class);

        abort_if($user->id === auth()->id(), 403, 'You cannot modify your own role.');
        abort_if($user->hasRole('super-admin') && !auth()->user()->hasRole('super-admin'), 403, 'Only Super Admin can modify a Super Admin account.');

        $roleIds = $request->has('role_ids')
            ? $request->validate(['role_ids' => ['required', 'array', 'min:1'], 'role_ids.*' => ['integer', 'exists:roles,id']])['role_ids']
            : [$request->validate(['role_id' => ['required', 'exists:roles,id']])['role_id']];

        $targetRoles = Role::whereIn('id', $roleIds)->get();
        if ($targetRoles->contains('slug', 'super-admin') && !auth()->user()->hasRole('super-admin')) {
            abort(403, 'Only Super Admin can assign the Super Admin role.');
        }

        $user->roles()->sync($roleIds);

        AuditLog::record('user.role_assigned', $user, [
            'role_ids' => $roleIds,
            'roles' => $targetRoles->pluck('slug')->values()->all(),
        ], auth()->id(), $request);

        return back()->with('status', "Updated role for {$user->name}.");
    }

    /**
     * Prevent privilege self-escalation by ensuring non-super-admins can only grant permissions they hold.
     */
    protected function filterAllowedPermissionIds(array $requestedIds): array
    {
        if (auth()->user()->hasRole('super-admin')) {
            return $requestedIds;
        }

        $permissions = Permission::whereIn('id', $requestedIds)->get();
        foreach ($permissions as $permission) {
            abort_unless(
                auth()->user()->hasPermission($permission->slug),
                403,
                "Cannot grant permission '{$permission->slug}' that you do not hold."
            );
        }

        return $permissions->pluck('id')->all();
    }

    public function abandonedCarts(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $query = AbandonedCart::with(['user', 'recoveredOrder'])->latest('last_activity_at')->latest('id');

        if ($status !== 'all' && in_array($status, ['abandoned', 'contacted', 'recovered', 'archived'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('student_name', 'like', "%{$search}%")
                    ->orWhere('student_email', 'like', "%{$search}%")
                    ->orWhere('student_phone', 'like', "%{$search}%")
                    ->orWhere('sender_number', 'like', "%{$search}%")
                    ->orWhere('transaction_reference', 'like', "%{$search}%");
            });
        }

        $abandonedCarts = $query->paginate(20)->withQueryString();

        $summary = [
            'abandoned' => AbandonedCart::where('status', 'abandoned')->count(),
            'with_contact' => AbandonedCart::where('status', 'abandoned')
                ->where(fn ($q) => $q->whereNotNull('student_phone')->orWhereNotNull('student_email'))
                ->count(),
            'recovered' => AbandonedCart::where('status', 'recovered')->count(),
            'potential_value' => (float) AbandonedCart::whereIn('status', ['abandoned', 'contacted'])->sum('cart_total'),
        ];

        return view('admin.abandoned-carts.index', compact('abandonedCarts', 'summary', 'status', 'search'));
    }

    public function updateAbandonedCartStatus(Request $request, AbandonedCart $abandonedCart): RedirectResponse
    {
        $newStatus = $request->validate([
            'status' => ['required', 'in:abandoned,contacted,recovered,archived'],
        ])['status'];

        $abandonedCart->update(['status' => $newStatus]);
        AuditLog::record('abandoned_cart.status_updated', $abandonedCart, ['status' => $newStatus]);

        return back()->with('status', 'Abandoned cart status updated.');
    }

    public function destroyAbandonedCart(AbandonedCart $abandonedCart): RedirectResponse
    {
        $abandonedCart->delete();
        return back()->with('status', 'Abandoned cart record deleted.');
    }

    public function exportAbandonedCarts(Request $request): StreamedResponse
    {
        $status = (string) $request->query('status', 'all');
        $query = AbandonedCart::latest('last_activity_at')->latest('id');
        if ($status !== 'all' && in_array($status, ['abandoned', 'contacted', 'recovered', 'archived'], true)) {
            $query->where('status', $status);
        }

        $rows = $query->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'ID',
                'Status',
                'Student Name',
                'Email',
                'Phone',
                'Billing Address',
                'Courses',
                'Cart Total',
                'Coupon',
                'Payment Method',
                'Sender Number',
                'Transaction Ref',
                'Last Activity',
            ]);

            foreach ($rows as $row) {
                $courses = collect($row->cart_items ?? [])
                    ->map(fn ($i) => ($i['title'] ?? 'Course') . ' x' . ($i['quantity'] ?? 1))
                    ->implode(' | ');

                fputcsv($out, [
                    $row->id,
                    $row->status,
                    $row->student_name,
                    $row->student_email,
                    $row->student_phone,
                    $row->billing_address,
                    $courses,
                    $row->cart_total,
                    $row->coupon_code,
                    $row->payment_method,
                    $row->sender_number,
                    $row->transaction_reference,
                    $row->last_activity_at?->toDateTimeString(),
                ]);
            }
            fclose($out);
        }, 'abandoned-carts-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function coupons(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $query = Coupon::query()->latest();

        if ($status === 'active') {
            $query->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>', now()));
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        } elseif ($status === 'expired') {
            $query->whereNotNull('valid_until')->where('valid_until', '<=', now());
        }

        if ($search !== '') {
            $query->where('code', 'like', '%' . strtoupper($search) . '%');
        }

        $coupons = $query->paginate(20)->withQueryString();

        $summary = [
            'total' => Coupon::count(),
            'active' => Coupon::where('is_active', true)
                ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>', now()))
                ->count(),
            'total_uses' => (int) Coupon::sum('used_count'),
            'expired' => Coupon::whereNotNull('valid_until')->where('valid_until', '<=', now())->count(),
        ];

        return view('admin.coupons.index', [
            'coupons' => $coupons,
            'status' => $status,
            'search' => $search,
            'summary' => $summary,
            'courses' => \App\Models\Course::orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function storeCoupon(Request $request): RedirectResponse
    {
        $data = $this->validateCouponData($request);
        $coupon = Coupon::create($data);

        AuditLog::record('coupon.created', $coupon, [
            'code' => $coupon->code,
            'type' => $coupon->type,
            'value' => $coupon->value,
        ], auth()->id(), $request);

        return back()->with('status', "Coupon {$coupon->code} created.");
    }

    public function updateCoupon(Request $request, Coupon $coupon): RedirectResponse
    {
        $data = $this->validateCouponData($request, $coupon);
        $coupon->update($data);

        AuditLog::record('coupon.updated', $coupon, [
            'code' => $coupon->code,
            'type' => $coupon->type,
            'value' => $coupon->value,
            'is_active' => $coupon->is_active,
        ], auth()->id(), $request);

        return back()->with('status', "Coupon {$coupon->code} updated.");
    }

    public function toggleCoupon(Request $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update(['is_active' => !$coupon->is_active]);

        AuditLog::record('coupon.toggled', $coupon, [
            'code' => $coupon->code,
            'is_active' => $coupon->is_active,
        ], auth()->id(), $request);

        $state = $coupon->is_active ? 'activated' : 'deactivated';

        return back()->with('status', "Coupon {$coupon->code} {$state}.");
    }

    public function destroyCoupon(Request $request, Coupon $coupon): RedirectResponse
    {
        $code = $coupon->code;
        $couponId = $coupon->id;

        $coupon->delete();

        AuditLog::record('coupon.deleted', null, [
            'coupon_id' => $couponId,
            'code' => $code,
        ], auth()->id(), $request);

        return back()->with('status', "Coupon {$code} deleted.");
    }

    /**
     * Normalize and validate coupon fields for create and update requests.
     */
    protected function validateCouponData(Request $request, ?Coupon $coupon = null): array
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('coupons', 'code')->ignore($coupon?->id),
            ],
            'type' => ['required', 'in:percentage,fixed'],
            'value' => [
                'required',
                'numeric',
                'min:0.01',
                function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                    if ($request->input('type') === 'percentage' && (float) $value > 100) {
                        $fail('Percentage discount cannot exceed 100%.');
                    }
                },
            ],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'course_ids' => ['nullable', 'array'],
            'course_ids.*' => ['integer', 'exists:courses,id'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['min_order_amount'] = $data['min_order_amount'] ?? 0;
        $data['course_ids'] = !empty($data['course_ids']) ? array_values(array_map('intval', $data['course_ids'])) : null;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
