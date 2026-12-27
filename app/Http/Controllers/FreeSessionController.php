<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BatchStudent;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Instructor;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\LandingPageBuilderService;
use App\Services\SessionSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FreeSessionController extends Controller
{
    public function show(Request $request, LandingPageBuilderService $builder): View
    {
        $utmKeys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid', 'ttclid'];
        $captured = array_filter($request->only($utmKeys));
        if (!empty($captured)) {
            $request->session()->put('ad_attribution', $captured);
        }

        $course = Course::with(['instructor', 'batches.schedules', 'modules.lessons'])
            ->where('slug', 'free-beautification-career-session')
            ->firstOrFail();

        $batch = $course->batches()->whereIn('status', ['upcoming', 'ongoing'])->latest()->first();
        $founder = Instructor::where('is_founder', true)->first();
        $testimonials = Testimonial::where('is_featured', true)->orderBy('sort_order')->take(3)->get();
        $sections = $builder->getSections();

        return view('public.free-session', compact('course', 'batch', 'founder', 'testimonials', 'sections'));
    }

    public function book(Request $request, SessionSecurityService $sessionSecurity): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'mobile_number' => ['required', 'string', 'max:30'],
            'whatsapp_number' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ]);

        $course = Course::with('batches')
            ->where('slug', 'free-beautification-career-session')
            ->firstOrFail();

        $batch = $course->batches()->whereIn('status', ['upcoming', 'ongoing'])->latest()->first();
        $attribution = $request->session()->get('ad_attribution', []);

        [$user, $order, $isNewUser, $tempPassword] = DB::transaction(function () use ($data, $course, $batch, $attribution, $request) {
            $isNewUser = false;
            $tempPassword = null;

            if (Auth::check()) {
                $user = Auth::user();
                $user->update([
                    'name' => $user->name ?: $data['full_name'],
                    'phone' => $user->phone ?: $data['mobile_number'],
                    'whatsapp' => $data['whatsapp_number'],
                ]);
            } else {
                $cleanPhone = preg_replace('/[^0-9+]/', '', $data['mobile_number']);
                $user = null;
                if (!empty($data['email'])) {
                    $user = User::where('email', $data['email'])->first();
                }
                if (!$user) {
                    $user = User::where('phone', $data['mobile_number'])
                        ->orWhere('phone', $cleanPhone)
                        ->first();
                }

                if (!$user) {
                    $isNewUser = true;
                    $chosenPassword = $data['password'] ?? null;
                    $tempPassword = $chosenPassword ? null : ('RDH-' . strtoupper(Str::random(6)));
                    $email = $data['email'] ?? ('student.' . preg_replace('/\D/', '', $cleanPhone) . '.' . Str::lower(Str::random(4)) . '@rdhacademy.local');
                    $user = User::create([
                        'name' => $data['full_name'],
                        'email' => $email,
                        'phone' => $data['mobile_number'],
                        'whatsapp' => $data['whatsapp_number'],
                        'password' => Hash::make($chosenPassword ?: $tempPassword),
                        'status' => 'active',
                        'max_concurrent_sessions' => 2,
                    ]);

                    $studentRole = Role::where('slug', 'student')->first();
                    if ($studentRole) {
                        $user->roles()->sync([$studentRole->id]);
                    }
                } else {
                    $user->update(['whatsapp' => $data['whatsapp_number']]);
                }
            }

            $existingEnrollment = Enrollment::where('user_id', $user->id)
                ->where('course_id', $course->id)
                ->first();

            if ($existingEnrollment && $existingEnrollment->order) {
                return [$user, $existingEnrollment->order, $isNewUser, $tempPassword];
            }

            $orderNumber = 'RDH-FREE-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => $user->id,
                'student_name' => $data['full_name'],
                'student_email' => $user->email,
                'student_phone' => $data['mobile_number'],
                'billing_address' => 'WhatsApp: ' . $data['whatsapp_number'],
                'subtotal' => 0,
                'discount_amount' => 0,
                'total_amount' => 0,
                'status' => 'paid',
                'payment_method' => 'free_session',
                'terms_accepted_at' => now(),
                'notes' => json_encode([
                    'whatsapp' => $data['whatsapp_number'],
                    'attribution' => $attribution,
                ], JSON_UNESCAPED_UNICODE),
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'course_id' => $course->id,
                'batch_id' => $batch?->id,
                'title' => $course->title,
                'price' => 0,
                'quantity' => 1,
            ]);

            Payment::create([
                'order_id' => $order->id,
                'user_id' => $user->id,
                'gateway' => 'free_session',
                'transaction_reference' => 'FREE-' . strtoupper(Str::random(10)),
                'idempotency_key' => (string) Str::uuid(),
                'amount' => 0,
                'currency' => 'BDT',
                'status' => 'paid',
                'verified_at' => now(),
            ]);

            $enrollment = Enrollment::updateOrCreate(
                ['user_id' => $user->id, 'course_id' => $course->id],
                [
                    'order_id' => $order->id,
                    'batch_id' => $batch?->id,
                    'status' => 'active',
                    'enrolled_at' => now(),
                    'expires_at' => now()->addDays($course->access_duration_days ?? 30),
                ]
            );

            if ($batch) {
                BatchStudent::updateOrCreate(
                    ['batch_id' => $batch->id, 'user_id' => $user->id],
                    ['enrollment_id' => $enrollment->id, 'joined_at' => now(), 'status' => 'active']
                );
            }

            UserNotification::notifyUser(
                $user->id,
                'Free Session Seat Confirmed!',
                "Your seat for {$course->title} (Booking {$order->order_number}) is confirmed. We will send reminders to your WhatsApp ({$data['whatsapp_number']}).",
                'enrollment',
                route('student.courses')
            );

            app(\App\Services\CrmService::class)->captureFromFreeSession($user, $course);

            AuditLog::record('free_session.booked', $order, [
                'course_id' => $course->id,
                'whatsapp' => $data['whatsapp_number'],
                'is_new_user' => $isNewUser,
                'attribution' => $attribution,
            ], $user->id, $request);

            return [$user, $order, $isNewUser, $tempPassword];
        });

        if (!Auth::check() || Auth::id() !== $user->id) {
            Auth::login($user);
            $request->session()->regenerate();
            $sessionSecurity->registerLoginSession($user, $request);
        }

        return redirect()->route('free-session.confirmation')
            ->with('free_session_order_id', $order->id)
            ->with('free_session_new_user', $isNewUser)
            ->with('free_session_temp_password', $tempPassword);
    }

    public function confirmation(Request $request): View|RedirectResponse
    {
        $orderId = $request->session()->get('free_session_order_id');
        if (!$orderId && Auth::check()) {
            $enrollment = Enrollment::with('order')
                ->where('user_id', Auth::id())
                ->whereHas('course', fn ($q) => $q->where('slug', 'free-beautification-career-session'))
                ->first();
            $orderId = $enrollment?->order_id;
        }

        if (!$orderId) {
            return redirect()->route('free-session.show');
        }

        $order = Order::with(['items.course', 'items.batch'])->findOrFail($orderId);
        $isNewUser = (bool) $request->session()->get('free_session_new_user', false);
        $tempPassword = $request->session()->get('free_session_temp_password');

        return view('public.free-session-confirmed', compact('order', 'isNewUser', 'tempPassword'));
    }
}
