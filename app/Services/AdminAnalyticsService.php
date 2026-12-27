<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\CrmFollowUp;
use App\Models\CrmLead;
use App\Models\Enquiry;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\Instructor;
use App\Models\MarketingCampaign;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PlaybackLog;
use App\Models\ReferralCode;
use App\Models\Refund;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminAnalyticsService
{
    public function executiveDashboard(string $range = '7d'): array
    {
        $rangeDays = match ($range) {
            '30d' => 30,
            '90d' => 90,
            default => 7,
        };
        $range = match ($rangeDays) {
            30 => '30d',
            90 => '90d',
            default => '7d',
        };

        $stats = [
            'students' => User::whereHas('roles', fn ($q) => $q->where('slug', 'student'))->count(),
            'new_students_week' => User::whereHas('roles', fn ($q) => $q->where('slug', 'student'))
                ->where('created_at', '>=', now()->subDays(7))->count(),
            'active_courses' => Course::published()->count(),
            'enrollments' => Enrollment::whereIn('status', ['active', 'completed'])->count(),
            'completed_courses' => Enrollment::where('status', 'completed')->count(),
            'orders' => Order::count(),
            'revenue' => (float) Order::where('status', 'paid')->sum('total_amount'),
            'month_revenue' => (float) Order::where('status', 'paid')
                ->where('created_at', '>=', now()->startOfMonth())->sum('total_amount'),
            'pending_payments' => Payment::where('status', 'pending')->count(),
            'refunds_total' => (float) Refund::where('status', 'processed')->sum('amount'),
            'refunds_count' => Refund::where('status', 'processed')->count(),
            'open_tickets' => SupportTicket::whereIn('status', ['open', 'in_progress'])->count(),
            'new_enquiries' => Enquiry::where('status', 'new')->count(),
        ];

        $startDay = Carbon::today()->subDays($rangeDays - 1);

        // Single aggregated query for range revenue
        $revByDay = Order::where('status', 'paid')
            ->where('created_at', '>=', $startDay->copy()->startOfDay())
            ->selectRaw('DATE(created_at) as day, SUM(total_amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        // Single aggregated query for range enrollments
        $enrByDay = Enrollment::where('created_at', '>=', $startDay->copy()->startOfDay())
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        // Single aggregated query for range student playback activity
        $activityByDay = PlaybackLog::where('created_at', '>=', $startDay->copy()->startOfDay())
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $trendLabels = [];
        $trendRevenue = [];
        $trendEnrollments = [];
        $trendActivity = [];
        for ($i = $rangeDays - 1; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $key = $day->toDateString();
            $trendLabels[] = $day->format('d M');
            $trendRevenue[] = (float) ($revByDay[$key] ?? 0);
            $trendEnrollments[] = (int) ($enrByDay[$key] ?? 0);
            $trendActivity[] = (int) ($activityByDay[$key] ?? 0);
        }

        // Single aggregated query for category enrollments (eliminates N+1)
        $categoryChart = DB::table('categories')
            ->leftJoin('courses', 'courses.category_id', '=', 'categories.id')
            ->leftJoin('enrollments', 'enrollments.course_id', '=', 'courses.id')
            ->where('categories.is_active', true)
            ->groupBy('categories.id', 'categories.name', 'categories.sort_order')
            ->orderBy('categories.sort_order')
            ->selectRaw('categories.name, COUNT(enrollments.id) as count')
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'count' => (int) $row->count])
            ->values();

        // Single GROUP BY query for order statuses
        $statusRaw = Order::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $orderStatusCounts = [
            'paid' => (int) ($statusRaw['paid'] ?? 0),
            'pending' => (int) ($statusRaw['pending'] ?? 0),
            'failed' => (int) ($statusRaw['failed'] ?? 0),
            'refunded' => (int) ($statusRaw['refunded'] ?? 0),
        ];

        $leadStatusRaw = CrmLead::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return compact(
            'range',
            'rangeDays',
            'stats',
            'trendLabels',
            'trendRevenue',
            'trendEnrollments',
            'trendActivity',
            'categoryChart',
            'orderStatusCounts',
            'leadStatusRaw'
        );
    }

    public function fullReports(): array
    {
        // Academic analytics without N+1
        $courseRevenue = Course::withCount([
            'enrollments',
            'enrollments as completed_count' => fn ($q) => $q->where('status', 'completed'),
        ])->get()->map(function (Course $course) {
            $paidRevenue = (float) OrderItem::query()
                ->join('orders', 'order_items.order_id', '=', 'orders.id')
                ->where('order_items.course_id', $course->id)
                ->where('orders.status', 'paid')
                ->sum(DB::raw('order_items.price * order_items.quantity'));

            $total = $course->enrollments_count;
            $completed = $course->completed_count;

            return [
                'course' => $course,
                'enrollments' => $total,
                'completed' => $completed,
                'completion_rate' => $total > 0 ? round(($completed / $total) * 100, 1) : 0.0,
                'revenue' => $paidRevenue,
            ];
        });

        $batches = Batch::with(['course', 'instructor'])
            ->withCount([
                'students',
                'attendances',
                'attendances as present_attendances_count' => fn ($q) => $q->whereIn('status', ['present', 'late', 'excused']),
            ])->get();

        $examStats = [
            'total_attempts' => ExamAttempt::count(),
            'passed_attempts' => ExamAttempt::where('passed', true)->count(),
            'avg_score' => round((float) ExamAttempt::avg('score'), 1),
        ];

        $trainerPerformance = Instructor::withCount(['courses', 'batches', 'practicalAssessments'])->get();

        // Financial analytics
        $paymentMethods = Payment::where('status', 'paid')
            ->selectRaw('gateway, COUNT(*) as count, SUM(amount) as total')
            ->groupBy('gateway')
            ->get();

        $couponPerformance = Coupon::orderByDesc('used_count')->take(10)->get();

        // CRM & Marketing analytics
        $crmBySource = CrmLead::selectRaw("source, COUNT(*) as total, SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted")
            ->groupBy('source')
            ->get();

        $followUpEffectiveness = [
            'total' => CrmFollowUp::count(),
            'completed' => CrmFollowUp::whereNotNull('completed_at')->count(),
            'overdue' => CrmFollowUp::whereNull('completed_at')->where('scheduled_at', '<', now())->count(),
        ];

        $campaigns = MarketingCampaign::latest()->get()->map(function (MarketingCampaign $c) {
            return [
                'campaign' => $c,
                'roi_note' => ((float) $c->spent > 0 && $c->conversions_count > 0)
                    ? "{$c->conversions_count} conversions tracked"
                    : 'ROI unavailable (cost or conversion attribution data incomplete)',
            ];
        });

        $referrals = ReferralCode::orderByDesc('conversions_count')->take(10)->get();

        return compact(
            'courseRevenue',
            'batches',
            'examStats',
            'trainerPerformance',
            'paymentMethods',
            'couponPerformance',
            'crmBySource',
            'followUpEffectiveness',
            'campaigns',
            'referrals'
        );
    }
}
