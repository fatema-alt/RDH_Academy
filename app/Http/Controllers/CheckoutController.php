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
use App\Models\Setting;
use App\Models\User;
use App\Services\DataLayerService;
use App\Services\EpsPaymentService;
use App\Services\PaymentVerificationService;
use App\Services\SessionSecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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

    public function show(Request $request, EpsPaymentService $eps): View|RedirectResponse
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

        $enabledMethods = $this->resolveEnabledMethods($eps);
        $epsEnabled = in_array('eps', $enabledMethods, true);

        return view('commerce.checkout', compact('items', 'subtotal', 'discount', 'total', 'coupon', 'addOnCourses', 'epsEnabled', 'enabledMethods'));
    }

    public function process(
        Request $request,
        SessionSecurityService $sessionSecurity,
        DataLayerService $dataLayer,
        EpsPaymentService $eps
    ): RedirectResponse {
        $enabledMethods = $this->resolveEnabledMethods($eps);
        $epsEnabled = in_array('eps', $enabledMethods, true);
        $allowedMethods = $enabledMethods;
        $isEps = $epsEnabled && $request->input('payment_method') === 'eps';

        $rules = [
            'student_name' => ['required', 'string', 'max:120'],
            'student_email' => ['required', 'email', 'max:190'],
            'student_phone' => ['required', 'string', 'max:30'],
            'billing_address' => ['required', 'string', 'max:500'],
            'payment_method' => ['required', Rule::in($allowedMethods)],
            'sender_number' => $isEps ? ['nullable', 'string', 'max:30'] : ['required', 'string', 'max:30'],
            'transaction_reference' => $isEps ? ['nullable', 'string', 'max:120'] : ['required', 'string', 'max:120'],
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

        [$user, $payment] = DB::transaction(function () use ($request, $data, $items, $isNewGuestUser, $oldSessionId, $isEps) {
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
                if ($coupon && $coupon->isValidForAmount($subtotal) && $coupon->appliesToCourses($items->pluck('course_id')->all())) {
                    $discount = $coupon->calculateDiscount($subtotal);
                } else {
                    $coupon = null;
                }
            }

            $total = max(0, $subtotal - $discount);
            $orderNumber = 'RDH-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));

            if ($isEps) {
                $merchantTrxId = now()->format('YmdHis') . random_int(100000, 999999);
                $orderNotes = 'EPS Online Payment | Ref: ' . $merchantTrxId;
                $uniqueRef = $merchantTrxId;
                $gatewayPayload = [
                    'method' => 'eps',
                    'merchant_transaction_id' => $merchantTrxId,
                ];
            } else {
                $orderNotes = strtoupper($data['payment_method']) . ' from ' . $data['sender_number'] . ' | TrxID: ' . $data['transaction_reference'];
                $submittedTrx = trim((string) $data['transaction_reference']);
                $uniqueRef = strtoupper($data['payment_method']) . '-' . $submittedTrx . '-' . strtoupper(Str::random(4));
                $gatewayPayload = [
                    'method' => $data['payment_method'],
                    'sender_number' => trim((string) $data['sender_number']),
                    'submitted_trx_id' => $submittedTrx,
                ];
            }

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
                'notes' => $orderNotes,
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

            $payment = Payment::create([
                'order_id' => $order->id,
                'user_id' => $user->id,
                'gateway' => $data['payment_method'],
                'transaction_reference' => $uniqueRef,
                'idempotency_key' => (string) Str::uuid(),
                'amount' => $total,
                'currency' => 'BDT',
                'status' => 'pending',
                'gateway_payload' => $gatewayPayload,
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

        if ($isEps) {
            try {
                $init = $eps->initializePayment($payment, $payment->order, (string) $request->ip());
                $payment->update([
                    'gateway_payload' => array_merge($payment->gateway_payload ?? [], [
                        'eps_transaction_id' => $init['transaction_id'],
                        'redirect_url' => $init['redirect_url'],
                    ]),
                ]);

                return redirect()->away($init['redirect_url']);
            } catch (\Throwable $e) {
                Log::error('EPS initialization failed', [
                    'payment_id' => $payment->id,
                    'error' => $e->getMessage(),
                ]);

                $payment->update([
                    'status' => 'failed',
                    'gateway_payload' => array_merge($payment->gateway_payload ?? [], ['eps_error' => $e->getMessage()]),
                ]);
                $payment->order->update(['status' => 'failed']);

                return redirect()->route('student.orders')
                    ->withErrors(['payment' => 'Could not connect to EPS payment gateway: ' . $e->getMessage()]);
            }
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
        app(\App\Services\CrmService::class)->captureFromAbandonedCart($record);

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

    public function epsSuccess(
        Request $request,
        EpsPaymentService $eps,
        PaymentVerificationService $verificationService,
        DataLayerService $dataLayer
    ): RedirectResponse {
        $merchantTrxId = $this->extractEpsMerchantTransactionId($request);
        $fallbackRoute = Auth::check() ? 'student.orders' : 'login';

        if (!$merchantTrxId) {
            return redirect()->route($fallbackRoute)
                ->withErrors(['payment' => 'Missing EPS transaction reference in callback.']);
        }

        $payment = Payment::with('order')
            ->where('gateway', 'eps')
            ->where('transaction_reference', $merchantTrxId)
            ->first();

        if (!$payment) {
            return redirect()->route($fallbackRoute)
                ->withErrors(['payment' => 'Payment record not found for EPS transaction.']);
        }

        try {
            $verifiedPayment = $eps->syncPendingPayment(
                $payment,
                $verificationService,
                ['callback_ip' => $request->ip(), 'verified_via' => 'eps_api'],
                true
            );
        } catch (\Throwable $e) {
            Log::error('EPS verification failed', ['merchant_trx_id' => $merchantTrxId, 'error' => $e->getMessage()]);
            return redirect()->route($fallbackRoute)
                ->withErrors(['payment' => 'Unable to verify EPS payment right now. Please contact support with Ref: ' . $merchantTrxId]);
        }

        if ($verifiedPayment->status === 'paid') {
            $dataLayer->flashEvent($request, $dataLayer->purchase($verifiedPayment->order));
            $successRoute = Auth::check() ? 'student.courses' : 'login';

            return redirect()->route($successRoute)
                ->with('status', 'Payment verified via EPS! Your course access has been unlocked.');
        }

        if ($verifiedPayment->status === 'pending') {
            return redirect()->route($fallbackRoute)
                ->with('status', 'Your EPS payment is still processing. Your course will unlock automatically once confirmed.');
        }

        $epsStatus = (string) ($verifiedPayment->gateway_payload['eps_verification']['Status']
            ?? $verifiedPayment->gateway_payload['eps_verification']['status']
            ?? ucfirst($verifiedPayment->status));

        return redirect()->route($fallbackRoute)
            ->withErrors(['payment' => 'EPS payment could not be verified as paid (Status: ' . ($epsStatus ?: 'Failed') . ').']);
    }

    public function epsFail(Request $request, PaymentVerificationService $verificationService): RedirectResponse
    {
        return $this->handleEpsNonSuccess($request, $verificationService, 'failed', 'Your EPS payment failed. Please try again.');
    }

    public function epsCancel(Request $request, PaymentVerificationService $verificationService): RedirectResponse
    {
        return $this->handleEpsNonSuccess($request, $verificationService, 'cancelled', 'Your EPS payment was cancelled.');
    }

    protected function handleEpsNonSuccess(
        Request $request,
        PaymentVerificationService $verificationService,
        string $status,
        string $message
    ): RedirectResponse {
        $merchantTrxId = $this->extractEpsMerchantTransactionId($request);
        if ($merchantTrxId) {
            $payment = Payment::where('gateway', 'eps')
                ->where('transaction_reference', $merchantTrxId)
                ->first();

            if ($payment) {
                $verificationService->verifyAndCompletePayment($payment, $status, [
                    'eps_callback_query' => $request->query(),
                    'callback_ip' => $request->ip(),
                    'verified_via' => 'eps_redirect_' . $status,
                ]);
            }
        }

        $fallbackRoute = Auth::check() ? 'student.orders' : 'login';
        return redirect()->route($fallbackRoute)->withErrors(['payment' => $message]);
    }

    protected function extractEpsMerchantTransactionId(Request $request): ?string
    {
        $value = $request->query('MerchantTransactionId')
            ?? $request->query('merchantTransactionId')
            ?? $request->input('MerchantTransactionId')
            ?? $request->input('merchantTransactionId');

        $trimmed = is_string($value) ? trim($value) : '';
        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * Resolve currently enabled checkout payment methods in display order.
     *
     * @return array<int, string>
     */
    protected function resolveEnabledMethods(EpsPaymentService $eps): array
    {
        $methods = [];

        if ($eps->isEnabled()) {
            $methods[] = 'eps';
        }
        if (Setting::getValue('bkash_enabled', '1') === '1') {
            $methods[] = 'bkash';
        }
        if (Setting::getValue('nagad_enabled', '1') === '1') {
            $methods[] = 'nagad';
        }
        if (Setting::getValue('rocket_enabled', '1') === '1') {
            $methods[] = 'rocket';
        }

        return $methods;
    }
}
