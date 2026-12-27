<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Setting;
use App\Models\User;
use App\Services\PaymentVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminFinanceController extends Controller
{
    public function showOrder(Order $order): View
    {
        $order->load(['user', 'coupon', 'items.course', 'items.variant', 'payments.verifier', 'payments.reconciler', 'payments.refunds.initiator', 'payments.refunds.approver', 'enrollments.course']);

        return view('admin.orders.show', compact('order'));
    }

    public function payments(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $gateway = (string) $request->query('gateway', 'all');
        $search = trim((string) $request->query('q', ''));

        $query = Payment::with(['order', 'user', 'verifier'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if ($gateway !== 'all') {
            $query->where('gateway', $gateway);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_reference', 'like', "%{$search}%")
                    ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', "%{$search}%"))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $payments = $query->paginate(20)->withQueryString();
        $students = User::whereHas('roles', fn ($q) => $q->where('slug', 'student'))->orderBy('name')->get();
        $courses = Course::orderBy('title')->get();

        $summary = [
            'paid' => (float) Payment::where('status', 'paid')->sum('amount'),
            'pending' => (float) Payment::where('status', 'pending')->sum('amount'),
            'failed' => Payment::where('status', 'failed')->count(),
            'offline' => Payment::where('is_offline', true)->where('status', 'paid')->count(),
        ];

        return view('admin.finance.payments', compact('payments', 'students', 'courses', 'summary', 'status', 'gateway', 'search'));
    }

    public function storeOfflinePayment(Request $request, PaymentVerificationService $service): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'course_id' => ['required', 'exists:courses,id'],
            'gateway' => ['required', 'in:cash,bank_transfer,bkash,nagad,rocket'],
            'amount' => ['required', 'numeric', 'min:1'],
            'transaction_reference' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['gateway'] === 'cash' && Setting::getValue('offline_cash_enabled', '1') !== '1') {
            return back()->withErrors(['payment' => 'Offline Cash payments are currently disabled in Payment Settings.']);
        }

        if ($data['gateway'] === 'bank_transfer' && Setting::getValue('offline_bank_enabled', '1') !== '1') {
            return back()->withErrors(['payment' => 'Offline Bank Transfer payments are currently disabled in Payment Settings.']);
        }

        if (Payment::where('transaction_reference', $data['transaction_reference'])->exists()) {
            return back()->withErrors(['payment' => 'Duplicate transaction reference detected. Each payment reference must be unique.']);
        }

        $student = User::findOrFail($data['user_id']);
        $course = Course::findOrFail($data['course_id']);

        $payment = DB::transaction(function () use ($data, $student, $course) {
            $order = Order::create([
                'order_number' => 'RDH-OFF-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
                'user_id' => $student->id,
                'student_name' => $student->name,
                'student_email' => $student->email,
                'student_phone' => $student->phone ?? 'N/A',
                'subtotal' => $data['amount'],
                'discount_amount' => 0,
                'total_amount' => $data['amount'],
                'status' => 'pending',
                'payment_method' => $data['gateway'],
                'terms_accepted_at' => now(),
                'notes' => $data['notes'] ?? 'Offline payment recorded by admin',
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'course_id' => $course->id,
                'title' => $course->title,
                'price' => $data['amount'],
                'quantity' => 1,
            ]);

            return Payment::create([
                'order_id' => $order->id,
                'user_id' => $student->id,
                'gateway' => $data['gateway'],
                'is_offline' => true,
                'transaction_reference' => $data['transaction_reference'],
                'idempotency_key' => (string) Str::uuid(),
                'amount' => $data['amount'],
                'currency' => 'BDT',
                'status' => 'pending',
                'gateway_payload' => ['recorded_offline_by' => auth()->user()->email, 'notes' => $data['notes'] ?? null],
            ]);
        });

        $service->verifyAndCompletePayment($payment, 'paid', ['verified_via' => 'offline_admin_entry'], auth()->user());

        return back()->with('status', "Offline payment {$payment->transaction_reference} recorded, verified, and course unlocked.");
    }

    public function reconciliation(Request $request): View
    {
        $payments = Payment::with(['order', 'user', 'reconciler'])->latest()->paginate(25);

        // Detect duplicate submitted_trx_id or transaction_reference
        $duplicateRefs = Payment::selectRaw('transaction_reference, COUNT(*) as cnt')
            ->groupBy('transaction_reference')
            ->having('cnt', '>', 1)
            ->pluck('transaction_reference')
            ->all();

        $exceptions = Payment::with('order')
            ->where(function ($q) use ($duplicateRefs) {
                $q->where('reconciliation_status', 'exception')
                    ->orWhereHas('order', fn ($o) => $o->whereColumn('payments.amount', '!=', 'orders.total_amount'));
                if ($duplicateRefs !== []) {
                    $q->orWhereIn('transaction_reference', $duplicateRefs);
                }
            })
            ->latest()
            ->take(20)
            ->get();

        return view('admin.finance.reconciliation', compact('payments', 'duplicateRefs', 'exceptions'));
    }

    public function reconcilePayment(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate([
            'reconciliation_status' => ['required', 'in:matched,exception,resolved'],
            'reconciliation_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $payment->update([
            'reconciliation_status' => $data['reconciliation_status'],
            'reconciliation_notes' => $data['reconciliation_notes'] ?? null,
            'reconciled_at' => now(),
            'reconciled_by' => auth()->id(),
        ]);

        AuditLog::record('payment.reconciled', $payment, [
            'status' => $data['reconciliation_status'],
            'notes' => $data['reconciliation_notes'] ?? null,
        ], auth()->id(), $request);

        return back()->with('status', "Payment {$payment->transaction_reference} marked as {$data['reconciliation_status']}.");
    }

    public function refunds(): View
    {
        $refunds = Refund::with(['payment', 'order', 'initiator', 'approver'])->latest()->paginate(20);

        return view('admin.finance.refunds', compact('refunds'));
    }

    public function financialReport(Request $request): View
    {
        $from = $request->query('from');
        $to = $request->query('to');

        $paidOrders = Order::where('status', 'paid')
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to));

        $grossSales = (float) (clone $paidOrders)->sum('subtotal');
        $discounts = (float) (clone $paidOrders)->sum('discount_amount');
        $netCollections = (float) (clone $paidOrders)->sum('total_amount');

        $refundTotal = (float) Refund::where('status', 'processed')
            ->when($from, fn ($q) => $q->whereDate('processed_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('processed_at', '<=', $to))
            ->sum('amount');

        $pendingAmount = (float) Payment::where('status', 'pending')->sum('amount');

        $byMethod = Payment::where('status', 'paid')
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->selectRaw('gateway, COUNT(*) as count, SUM(amount) as total')
            ->groupBy('gateway')
            ->get();

        $byCourse = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.status', 'paid')
            ->when($from, fn ($q) => $q->whereDate('orders.created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('orders.created_at', '<=', $to))
            ->selectRaw('order_items.title, COUNT(*) as sales_count, SUM(order_items.price * order_items.quantity) as revenue')
            ->groupBy('order_items.title')
            ->orderByDesc('revenue')
            ->get();

        return view('admin.finance.reports', compact(
            'grossSales', 'discounts', 'netCollections', 'refundTotal', 'pendingAmount', 'byMethod', 'byCourse', 'from', 'to'
        ));
    }

    public function paymentSettings(): View
    {
        $settings = [
            'eps_enabled' => Setting::getValue('eps_enabled', '0'),
            'eps_mode' => Setting::getValue('eps_mode', 'sandbox'),
            'eps_username' => Setting::getValue('eps_username', ''),
            'eps_password' => Setting::getValue('eps_password', ''),
            'eps_hash_key' => Setting::getValue('eps_hash_key', ''),
            'eps_merchant_id' => Setting::getValue('eps_merchant_id', ''),
            'eps_store_id' => Setting::getValue('eps_store_id', ''),
            'bkash_enabled' => Setting::getValue('bkash_enabled', '1'),
            'bkash_number' => Setting::getValue('bkash_number', ''),
            'nagad_enabled' => Setting::getValue('nagad_enabled', '1'),
            'nagad_number' => Setting::getValue('nagad_number', '01816692115'),
            'rocket_enabled' => Setting::getValue('rocket_enabled', '1'),
            'rocket_number' => Setting::getValue('rocket_number', '01886092117'),
            'offline_cash_enabled' => Setting::getValue('offline_cash_enabled', '1'),
            'offline_bank_enabled' => Setting::getValue('offline_bank_enabled', '1'),
        ];

        return view('admin.finance.payment-settings', compact('settings'));
    }

    public function updatePaymentSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'eps_enabled' => ['required', 'in:0,1'],
            'eps_mode' => ['required', 'in:sandbox,live'],
            'eps_username' => ['nullable', 'string', 'max:255'],
            'eps_password' => ['nullable', 'string', 'max:255'],
            'eps_hash_key' => ['nullable', 'string', 'max:255'],
            'eps_merchant_id' => ['nullable', 'string', 'max:255'],
            'eps_store_id' => ['nullable', 'string', 'max:255'],
            'bkash_enabled' => ['required', 'in:0,1'],
            'bkash_number' => ['nullable', 'string', 'max:40'],
            'nagad_enabled' => ['required', 'in:0,1'],
            'nagad_number' => ['nullable', 'string', 'max:40'],
            'rocket_enabled' => ['required', 'in:0,1'],
            'rocket_number' => ['nullable', 'string', 'max:40'],
            'offline_cash_enabled' => ['required', 'in:0,1'],
            'offline_bank_enabled' => ['required', 'in:0,1'],
        ]);

        $nonSecretKeys = [
            'eps_enabled',
            'eps_mode',
            'eps_username',
            'eps_merchant_id',
            'eps_store_id',
            'bkash_enabled',
            'bkash_number',
            'nagad_enabled',
            'nagad_number',
            'rocket_enabled',
            'rocket_number',
            'offline_cash_enabled',
            'offline_bank_enabled',
        ];

        foreach ($nonSecretKeys as $key) {
            Setting::setValue($key, trim((string) ($data[$key] ?? '')), 'payment');
        }

        foreach (['eps_password', 'eps_hash_key'] as $secretKey) {
            $value = trim((string) ($data[$secretKey] ?? ''));
            if ($value !== '') {
                Setting::setValue($secretKey, $value, 'payment');
            }
        }

        AuditLog::record('finance.payment_settings.updated', null, [
            'eps_enabled' => $data['eps_enabled'],
            'eps_mode' => $data['eps_mode'],
            'bkash_enabled' => $data['bkash_enabled'],
            'nagad_enabled' => $data['nagad_enabled'],
            'rocket_enabled' => $data['rocket_enabled'],
            'offline_cash_enabled' => $data['offline_cash_enabled'],
            'offline_bank_enabled' => $data['offline_bank_enabled'],
        ], $request->user()?->id, $request);

        return back()->with('status', 'Payment gateway and method settings updated successfully.');
    }
}
