<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\CrmFollowUp;
use App\Models\DeviceSession;
use App\Models\Enrollment;
use App\Models\IpChangeLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PlaybackLog;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\AdminAnalyticsService;
use App\Services\EpsPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function index(Request $request, AdminAnalyticsService $analytics, EpsPaymentService $eps): View
    {
        $range = (string) $request->query('range', '7d');
        $data = $analytics->executiveDashboard($range);

        $topCourses = Course::published()
            ->with('category')
            ->withCount('enrollments')
            ->orderByDesc('enrollments_count')
            ->take(5)
            ->get();

        $recentOrders = Order::with('user')->latest()->take(6)->get();
        $recentEnrollments = Enrollment::with(['user', 'course'])->latest()->take(5)->get();
        $openTickets = SupportTicket::with('user')->whereIn('status', ['open', 'in_progress'])->latest()->take(5)->get();
        $recentLogs = AuditLog::with('user')->latest()->take(7)->get();

        $upcomingClasses = Schema::hasTable('class_sessions')
            ? ClassSession::with(['batch.course', 'instructor.user'])
                ->where('status', 'scheduled')
                ->whereDate('session_date', '>=', now()->toDateString())
                ->orderBy('session_date')
                ->orderBy('start_time')
                ->take(4)
                ->get()
            : collect();

        $followUpsDueCount = Schema::hasTable('crm_follow_ups')
            ? CrmFollowUp::whereNull('completed_at')
                ->where('scheduled_at', '<=', now()->endOfDay())
                ->count()
            : 0;

        $systemHealth = [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'queue_driver' => config('queue.default'),
            'failed_jobs' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
            'eps_enabled' => $eps->isEnabled(),
            'eps_mode' => $eps->mode(),
        ];

        return view('admin.dashboard', array_merge($data, compact(
            'topCourses',
            'recentOrders',
            'recentEnrollments',
            'openTickets',
            'recentLogs',
            'upcomingClasses',
            'followUpsDueCount',
            'systemHealth'
        )));
    }

    public function reports(Request $request, AdminAnalyticsService $analytics): View
    {
        return view('admin.reports', $analytics->fullReports());
    }

    public function exportSalesCsv(Request $request): StreamedResponse
    {
        $status = (string) $request->query('status', 'all');
        $from = $request->query('from');
        $to = $request->query('to');

        $orders = Order::with('user')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->latest()
            ->get();

        AuditLog::record('report.sales_exported', null, ['count' => $orders->count(), 'status' => $status]);

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order Number', 'Student Name', 'Email', 'Subtotal', 'Discount', 'Total', 'Status', 'Method', 'Date']);
            foreach ($orders as $order) {
                fputcsv($out, [
                    $order->order_number,
                    $order->student_name,
                    $order->student_email,
                    $order->subtotal,
                    $order->discount_amount,
                    $order->total_amount,
                    $order->status,
                    $order->payment_method,
                    $order->created_at->toDateTimeString(),
                ]);
            }
            fclose($out);
        }, 'rdh-sales-report-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function exportStudentsCsv(Request $request): StreamedResponse
    {
        abort_unless(
            auth()->user()->hasAnyPermission('reports.export') && auth()->user()->hasAnyPermission('students.view|students.manage'),
            403,
            'Unauthorized bulk student export.'
        );

        $status = (string) $request->query('status', 'all');
        $students = User::whereHas('roles', fn ($q) => $q->where('slug', 'student'))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->withCount('enrollments')
            ->latest()
            ->get();

        AuditLog::record('report.students_exported', null, ['count' => $students->count()], auth()->id(), $request);

        return response()->streamDownload(function () use ($students) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Name', 'Email', 'Phone', 'Status', 'Enrollments', 'Joined']);
            foreach ($students as $student) {
                fputcsv($out, [
                    $student->id,
                    $student->name,
                    $student->email,
                    $student->phone,
                    $student->status,
                    $student->enrollments_count,
                    $student->created_at->toDateTimeString(),
                ]);
            }
            fclose($out);
        }, 'rdh-students-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function logs(Request $request, EpsPaymentService $eps): View
    {
        $actionFilter = trim((string) $request->query('action', ''));

        $auditLogs = AuditLog::with('user')
            ->when($actionFilter !== '', fn ($q) => $q->where('action', 'like', "%{$actionFilter}%"))
            ->latest()
            ->paginate(20, ['*'], 'audit_page')
            ->withQueryString();

        $playbackLogs = PlaybackLog::with(['user', 'lesson', 'course'])->latest()->paginate(20, ['*'], 'playback_page');
        $ipChangeLogs = IpChangeLog::with(['user', 'device'])->latest()->paginate(20, ['*'], 'ip_page');

        $staffSessions = DeviceSession::with('user')
            ->where('is_active', true)
            ->whereHas('user.roles', fn ($q) => $q->where('is_staff', true))
            ->latest('last_active_at')
            ->take(20)
            ->get();

        $failedJobs = Schema::hasTable('failed_jobs')
            ? DB::table('failed_jobs')->latest('failed_at')->take(10)->get()
            : collect();

        $systemHealth = [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'environment' => app()->environment(),
            'db_driver' => config('database.default'),
            'queue_driver' => config('queue.default'),
            'pending_jobs' => Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0,
            'failed_jobs' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
            'eps_enabled' => $eps->isEnabled(),
            'eps_mode' => $eps->mode(),
        ];

        return view('admin.logs', compact(
            'auditLogs', 'playbackLogs', 'ipChangeLogs', 'staffSessions', 'failedJobs', 'systemHealth', 'actionFilter'
        ));
    }

    public function account(): View
    {
        return view('admin.account', ['user' => auth()->user()]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($request->input('password')),
        ]);

        AuditLog::record('admin.password_updated', $user, ['email' => $user->email]);

        return back()->with('status', 'Admin password updated successfully.');
    }

    public function markNotificationsRead(): RedirectResponse
    {
        UserNotification::where('user_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('status', 'All staff notifications marked as read.');
    }

    public function pollNotifications(): JsonResponse
    {
        $user = auth()->user();
        $latest = UserNotification::where('user_id', $user->id)->latest('id')->first();
        $unreadCount = UserNotification::where('user_id', $user->id)->whereNull('read_at')->count();
        $pendingPayments = $user->hasAnyPermission(['payments.view', 'orders.manage'])
            ? Payment::where('status', 'pending')->count()
            : 0;
        $openTickets = $user->hasAnyPermission(['support.view', 'support.manage'])
            ? SupportTicket::whereIn('status', ['open', 'in_progress'])->count()
            : 0;

        return response()->json([
            'unread_count' => $unreadCount,
            'alerts_count' => $pendingPayments + $openTickets + $unreadCount,
            'latest_id' => $latest?->id ?? 0,
            'latest_title' => $latest?->title,
            'latest_message' => $latest?->message,
        ]);
    }
}
