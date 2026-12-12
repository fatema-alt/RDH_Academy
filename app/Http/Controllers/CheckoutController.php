<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Services\PaymentVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $items = Cart::where('user_id', auth()->id())->with(['course', 'variant', 'batch'])->get();
        if ($items->isEmpty()) {
            return redirect()->route('courses.index')->withErrors(['cart' => 'Your cart is empty.']);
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

        return view('commerce.checkout', compact('items', 'subtotal', 'discount', 'total', 'coupon'));
    }

    public function process(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_name' => ['required', 'string', 'max:120'],
            'student_email' => ['required', 'email', 'max:190'],
            'student_phone' => ['required', 'string', 'max:30'],
            'billing_address' => ['required', 'string', 'max:500'],
            'payment_method' => ['required', 'in:bkash,nagad,rocket'],
            'sender_number' => ['required', 'string', 'max:30'],
            'transaction_reference' => ['required', 'string', 'max:120'],
            'terms_accepted' => ['accepted'],
        ]);

        $user = auth()->user();
        $items = Cart::where('user_id', $user->id)->with(['course', 'variant', 'batch'])->get();
        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Your cart is empty.']);
        }

        $payment = DB::transaction(function () use ($request, $data, $user, $items) {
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

            return $payment;
        });

        $methodLabel = ucfirst($data['payment_method']);
        return redirect()->route('student.orders')
            ->with('status', "Order {$payment->order->order_number} submitted! Your {$methodLabel} payment (TrxID: {$data['transaction_reference']}) is pending admin verification. Your course will unlock once verified.");
    }

    public function gateway(Payment $payment): View
    {
        abort_unless($payment->user_id === auth()->id(), 403);
        $payment->load('order.items');
        return view('commerce.gateway', compact('payment'));
    }

    public function callback(Request $request, PaymentVerificationService $verificationService): RedirectResponse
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
            return redirect()->route('student.courses')
                ->with('status', 'Payment verified! Your course access has been unlocked.');
        }

        return redirect()->route('student.orders')
            ->withErrors(['payment' => "Payment status: {$verifiedPayment->status}. Course access was not granted."]);
    }
}
