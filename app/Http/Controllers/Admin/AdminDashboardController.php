<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Course;
use App\Models\Enquiry;
use App\Models\Enrollment;
use App\Models\IpChangeLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PlaybackLog;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'students' => User::whereHas('roles', fn ($q) => $q->where('slug', 'student'))->count(),
            'new_students_week' => User::whereHas('roles', fn ($q) => $q->where('slug', 'student'))
                ->where('created_at', '>=', now()->subDays(7))->count(),
            'active_courses' => Course::published()->count(),
            'enrollments' => Enrollment::whereIn('status', ['active', 'completed'])->count(),
            'orders' => Order::count(),
            'revenue' => (float) Order::where('status', 'paid')->sum('total_amount'),
            'month_revenue' => (float) Order::where('status', 'paid')
                ->where('created_at', '>=', now()->startOfMonth())->sum('total_amount'),
            'pending_payments' => Payment::where('status', 'pending')->count(),
            'open_tickets' => SupportTicket::whereIn('status', ['open', 'in_progress'])->count(),
            'new_enquiries' => Enquiry::where('status', 'new')->count(),
        ];

        // 7-day Revenue & Enrollment trend for Chart.js
        $trendLabels = [];
        $trendRevenue = [];
        $trendEnrollments = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $trendLabels[] = $day->format('d M');
            $trendRevenue[] = (float) Order::where('status', 'paid')
                ->whereDate('created_at', $day)->sum('total_amount');
            $trendEnrollments[] = Enrollment::whereDate('created_at', $day)->count();
        }

        // Category enrollment breakdown
        $categoryChart = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Category $cat) {
                $count = Enrollment::whereHas('course', fn ($q) => $q->where('category_id', $cat->id))->count();
                return ['name' => $cat->name, 'count' => $count];
            });

        $orderStatusCounts = [
            'paid' => Order::where('status', 'paid')->count(),
            'pending' => Order::where('status', 'pending')->count(),
            'failed' => Order::where('status', 'failed')->count(),
            'refunded' => Order::where('status', 'refunded')->count(),
        ];

        $topCourses = Course::published()
            ->with('category')
            ->withCount('enrollments')
            ->orderByDesc('enrollments_count')
            ->take(5)
            ->get();

        $recentOrders = Order::with('user')->latest()->take(6)->get();
        $openTickets = SupportTicket::with('user')->whereIn('status', ['open', 'in_progress'])->latest()->take(5)->get();
        $recentLogs = AuditLog::with('user')->latest()->take(7)->get();

        return view('admin.dashboard', compact(
            'stats',
            'trendLabels',
            'trendRevenue',
            'trendEnrollments',
            'categoryChart',
            'orderStatusCounts',
            'topCourses',
            'recentOrders',
            'openTickets',
            'recentLogs'
        ));
    }

    public function reports(Request $request): View
    {
        $courseRevenue = Course::withCount(['enrollments'])
            ->get()
            ->map(function (Course $course) {
                $paidRevenue = $course->enrollments()
                    ->whereHas('order', fn ($q) => $q->where('status', 'paid'))
                    ->with('order')
                    ->get()
                    ->sum(fn ($e) => $e->order?->total_amount ?? 0);

                $completedCount = $course->enrollments()->where('status', 'completed')->count();

                return [
                    'course' => $course,
                    'enrollments' => $course->enrollments_count,
                    'completed' => $completedCount,
                    'revenue' => $paidRevenue,
                ];
            });

        $batches = Batch::with(['course', 'students', 'attendances'])->get();

        return view('admin.reports', compact('courseRevenue', 'batches'));
    }

    public function exportSalesCsv(): StreamedResponse
    {
        $orders = Order::with('user')->latest()->get();

        AuditLog::record('report.sales_exported', null, ['count' => $orders->count()]);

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
        }, 'rdh-sales-report-' . now()->format('Y-m-d') . '.csv');
    }

    public function logs(): View
    {
        $auditLogs = AuditLog::with('user')->latest()->paginate(20, ['*'], 'audit_page');
        $playbackLogs = PlaybackLog::with(['user', 'lesson', 'course'])->latest()->paginate(20, ['*'], 'playback_page');
        $ipChangeLogs = IpChangeLog::with(['user', 'device'])->latest()->paginate(20, ['*'], 'ip_page');

        return view('admin.logs', compact('auditLogs', 'playbackLogs', 'ipChangeLogs'));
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
}
