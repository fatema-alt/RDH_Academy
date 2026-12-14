<?php

namespace App\Http\Controllers;

use App\Models\AbandonedCart;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Services\DataLayerService;
use App\Services\PaymentVerificationService;
use App\Services\SessionSecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    protected function resolveCheckoutItems(Request $request)
    {
        if (Auth::check()) {
            Cart::whereNull('user_id')
                ->where('session_id', $request->session()->getId())
                ->update(['user_id' => Auth::id(), 'session_id' => null]);

            return Cart::where('user_id', Auth::id())->with(['course', 'variant', 'batch'])->get();
        }

        return Cart::where('session_id', $request->session()->getId())->with(['course', 'variant', 'batch'])->get();
    }

    public function show(Request $request): View|RedirectResponse
    {
        $items = $this->resolveCheckoutItems($request);
        if ($items->isEmpty()) {
            return redirect()->route('courses.index')->withErrors(['cart' => 'Please select a course to proceed to checkout.']);
        }

        $subtotal = $items->sum(fn (Cart $item) => $item->unitPrice() * $item->quantity);
        $coupon = null;
        $discount = 0.0;
        if ($code = $request->session()->get('cart_coupon')) {
            $coupon = Coupon::where('code', $code)->first();
            if ($coupon && $coupon->isValidForAmount($subtotal)) {
                $discount = $coupon->calculateDiscount($subtotal);
            }
        }
        $total = max(0, $subtotal - $discount);

        $selectedCourseIds = $items->pluck('course_id')->all();
        $addOnCourses = Course::published()
            ->whereNotIn('id', $selectedCourseIds)
            ->orderBy('sort_order')
            ->get(['id', 'title', 'slug', 'regular_price', 'sale_price']);

        return view('commerce.checkout', compact('items', 'subtotal', 'discount', 'total', 'coupon', 'addOnCourses'));
    }

    public function process(Request $request, SessionSecurityService $sessionSecurity, DataLayerService $dataLayer): RedirectResponse
    {
        $rules = [
            'student_name' => ['required', 'string', 'max:120'],
            'student_email' => ['required', 'email', 'max:190'],
            'student_phone' => ['required', 'string', 'max:30'],
            'billing_address' => ['required', 'string', 'max:500'],
            'payment_method' => ['required', 'in:bkash,nagad,rocket'],
            'sender_number' => ['required', 'string', 'max:30'],
            'transaction_reference' => ['required', 'string', 'max:120'],
            'terms_accepted' => ['accepted'],
        ];

        if (!Auth::check()) {
            $rules['student_email'][] = 'unique:users,email';
            $rules['password'] = ['required', 'string', 'min:8'];
        }

        $data = $request->validate($rules, [
            'student_email.unique' => 'An account with this email already exists. Please use the Existing Student Sign In tab above.',
        ]);

        $items = $this->resolveCheckoutItems($request);
        if ($items->isEmpty()) {
            return redirect()->route('courses.index')->withErrors(['cart' => 'Please select a course first.']);
        }

        $isNewGuestUser = !Auth::check();
        $oldSessionId = $request->session()->getId();

        [$user, $payment] = DB::transaction(function () use ($request, $data, $items, $isNewGuestUser, $oldSessionId) {
            if ($isNewGuestUser) {
                $user = User::create([
                    'name' => $data['student_name'],
                    'email' => $data['student_email'],
                    'phone' => $data['student_phone'],
                    'password' => Hash::make($data['password']),
                    'status' => 'active',
                    'max_concurrent_sessions' => 2,
                ]);
                $studentRole = Role::where('slug', 'student')->first();
                if ($studentRole) {
                    $user->roles()->sync([$studentRole->id]);
                }

                Cart::whereNull('user_id')
                    ->where('session_id', $oldSessionId)
                    ->update(['user_id' => $user->id, 'session_id' => null]);
            } else {
                $user = Auth::user();
            }

            $subtotal = $items->sum(fn (Cart $item) => $item->unitPrice() * $item->quantity);
            $coupon = null;
            $discount = 0.0;

            if ($code = $request->session()->get('cart_coupon')) {
                $coupon = Coupon::where('code', $code)->first();
                if ($coupon && $coupon->isValidForAmount($subtotal)) {
                    $discount = $coupon->calculateDiscount($subtotal);
                } else {
                    $coupon = null;
                }
            }

            $total = max(0, $subtotal - $discount);
            $orderNumber = 'RDH-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));

            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => $user->id,
                'student_name' => $data['student_name'],
                'student_email' => $data['student_email'],
                'student_phone' => $data['student_phone'],
                'billing_address' => $data['billing_address'],
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total_amount' => $total,
                'coupon_id' => $coupon?->id,
                'status' => 'pending',
                'payment_method' => $data['payment_method'],
                'terms_accepted_at' => now(),
                'notes' => strtoupper($data['payment_method']) . ' from ' . $data['sender_number'] . ' | TrxID: ' . $data['transaction_reference'],
            ]);

            foreach ($items as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'course_id' => $item->course_id,
                    'course_variant_id' => $item->course_variant_id,
                    'batch_id' => $item->batch_id,
                    'title' => $item->course->title . ($item->variant ? " ({$item->variant->name})" : ''),
                    'price' => $item->unitPrice(),
                    'quantity' => $item->quantity,
                ]);
            }

            $submittedTrx = trim((string) $data['transaction_reference']);
            $uniqueRef = strtoupper($data['payment_method']) . '-' . $submittedTrx . '-' . strtoupper(Str::random(4));

            $payment = Payment::create([
                'order_id' => $order->id,
                'user_id' => $user->id,
                'gateway' => $data['payment_method'],
                'transaction_reference' => $uniqueRef,
                'idempotency_key' => (string) Str::uuid(),
                'amount' => $total,
                'currency' => 'BDT',
                'status' => 'pending',
                'gateway_payload' => [
                    'method' => $data['payment_method'],
                    'sender_number' => trim((string) $data['sender_number']),
                    'submitted_trx_id' => $submittedTrx,
                ],
            ]);

            Cart::where('user_id', $user->id)->delete();
            $request->session()->forget('cart_coupon');

            if (Schema::hasTable('abandoned_carts')) {
                AbandonedCart::where('status', '!=', 'recovered')
                    ->where(function ($q) use ($user, $oldSessionId) {
                        $q->where('user_id', $user->id)
                            ->orWhere('session_id', $oldSessionId);
                    })
                    ->update([
                        'status' => 'recovered',
                        'recovered_order_id' => $order->id,
                    ]);
            }

            return [$user, $payment];
        });

        if ($isNewGuestUser) {
            Auth::login($user);
            $request->session()->regenerate();
            $sessionSecurity->registerLoginSession($user, $request);
        }

        $dataLayer->flashEvent($request, $dataLayer->purchase($payment->order));

        $methodLabel = ucfirst($data['payment_method']);
        return redirect()->route('student.orders')
            ->with('status', "Order {$payment->order->order_number} submitted! Your {$methodLabel} payment (TrxID: {$data['transaction_reference']}) is pending admin verification. Your course will unlock once verified.");
    }

    public function captureAbandoned(Request $request): JsonResponse
    {
        if (!Schema::hasTable('abandoned_carts')) {
            return response()->json(['ok' => false, 'reason' => 'not_migrated']);
        }

        $data = $request->validate([
            'student_name' => ['nullable', 'string', 'max:120'],
            'student_email' => ['nullable', 'string', 'max:190'],
            'student_phone' => ['nullable', 'string', 'max:30'],
            'billing_address' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'sender_number' => ['nullable', 'string', 'max:30'],
            'transaction_reference' => ['nullable', 'string', 'max:120'],
        ]);

        $items = $this->resolveCheckoutItems($request);
        if ($items->isEmpty()) {
            return response()->json(['ok' => false, 'reason' => 'empty_cart']);
        }

        $subtotal = $items->sum(fn (Cart $item) => $item->unitPrice() * $item->quantity);
        $couponCode = $request->session()->get('cart_coupon');
        $discount = 0.0;
        if ($couponCode) {
            $coupon = Coupon::where('code', $couponCode)->first();
            if ($coupon && $coupon->isValidForAmount($subtotal)) {
                $discount = $coupon->calculateDiscount($subtotal);
            } else {
                $couponCode = null;
            }
        }
        $total = max(0, $subtotal - $discount);

        $cartItems = $items->map(fn (Cart $item) => [
            'course_id' => $item->course_id,
            'title' => $item->course->title . ($item->variant ? " ({$item->variant->name})" : ''),
            'price' => round($item->unitPrice(), 2),
            'quantity' => (int) $item->quantity,
        ])->values()->all();

        $sessionId = $request->session()->getId();
        $userId = Auth::id();

        $record = AbandonedCart::where('status', '!=', 'recovered')
            ->where(function ($q) use ($sessionId, $userId) {
                $q->where('session_id', $sessionId);
                if ($userId) {
                    $q->orWhere('user_id', $userId);
                }
            })
            ->latest('id')
            ->first() ?? new AbandonedCart();

        $record->fill([
            'user_id' => $userId ?? $record->user_id,
            'session_id' => $sessionId,
            'student_name' => $this->pickNonEmpty($data['student_name'] ?? null, $record->student_name, Auth::user()?->name),
            'student_email' => $this->pickNonEmpty($data['student_email'] ?? null, $record->student_email, Auth::user()?->email),
            'student_phone' => $this->pickNonEmpty($data['student_phone'] ?? null, $record->student_phone, Auth::user()?->phone),
            'billing_address' => $this->pickNonEmpty($data['billing_address'] ?? null, $record->billing_address),
            'payment_method' => $this->pickNonEmpty($data['payment_method'] ?? null, $record->payment_method),
            'sender_number' => $this->pickNonEmpty($data['sender_number'] ?? null, $record->sender_number),
            'transaction_reference' => $this->pickNonEmpty($data['transaction_reference'] ?? null, $record->transaction_reference),
            'cart_items' => $cartItems,
            'cart_total' => $total,
            'coupon_code' => $couponCode,
            'status' => $record->exists ? $record->status : 'abandoned',
            'last_activity_at' => now(),
        ]);
        $record->save();

        return response()->json(['ok' => true, 'id' => $record->id]);
    }

    protected function pickNonEmpty(?string ...$values): ?string
    {
        foreach ($values as $value) {
            $trimmed = is_string($value) ? trim($value) : '';
            if ($trimmed !== '') {
                return $trimmed;
            }
        }
        return null;
    }

    public function gateway(Payment $payment): View
    {
        abort_unless($payment->user_id === auth()->id(), 403);
        $payment->load('order.items');
        return view('commerce.gateway', compact('payment'));
    }

    public function callback(Request $request, PaymentVerificationService $verificationService, DataLayerService $dataLayer): RedirectResponse
    {
        $data = $request->validate([
            'transaction_reference' => ['required', 'string'],
            'idempotency_key' => ['required', 'string'],
            'gateway_status' => ['required', 'in:paid,failed,cancelled'],
            'signature' => ['required', 'string'],
        ]);

        $payment = Payment::where('transaction_reference', $data['transaction_reference'])
            ->where('idempotency_key', $data['idempotency_key'])
            ->firstOrFail();

        // Server-side HMAC signature verification
        $expectedSig = hash_hmac('sha256', $payment->transaction_reference . '|' . $payment->amount . '|' . $data['gateway_status'], config('app.key'));
        if (!hash_equals($expectedSig, $data['signature'])) {
            abort(403, 'Invalid payment gateway signature.');
        }

        $verifiedPayment = $verificationService->verifyAndCompletePayment(
            $payment,
            $data['gateway_status'],
            ['callback_ip' => $request->ip(), 'verified_via' => 'server_callback']
        );

        if ($verifiedPayment->status === 'paid') {
            $dataLayer->flashEvent($request, $dataLayer->purchase($verifiedPayment->order));

            return redirect()->route('student.courses')
                ->with('status', 'Payment verified! Your course access has been unlocked.');
        }

        return redirect()->route('student.orders')
            ->withErrors(['payment' => "Payment status: {$verifiedPayment->status}. Course access was not granted."]);
    }
}
