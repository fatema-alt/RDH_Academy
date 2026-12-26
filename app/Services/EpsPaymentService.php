<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class EpsPaymentService
{
    public function isEnabled(): bool
    {
        if (Setting::getValue('eps_enabled', '0') !== '1') {
            return false;
        }

        foreach ($this->credentials() as $value) {
            if ($value === '') {
                return false;
            }
        }

        return true;
    }

    public function credentials(): array
    {
        return [
            'username' => trim((string) Setting::getValue('eps_username', '')),
            'password' => (string) Setting::getValue('eps_password', ''),
            'hash_key' => trim((string) Setting::getValue('eps_hash_key', '')),
            'merchant_id' => trim((string) Setting::getValue('eps_merchant_id', '')),
            'store_id' => trim((string) Setting::getValue('eps_store_id', '')),
        ];
    }

    public function mode(): string
    {
        return Setting::getValue('eps_mode', 'sandbox') === 'live' ? 'live' : 'sandbox';
    }

    public function baseUrl(): string
    {
        return $this->mode() === 'live'
            ? 'https://pgapi.eps.com.bd'
            : 'https://sandboxpgapi.eps.com.bd';
    }

    public function generateHash(string $data): string
    {
        $hashKey = $this->credentials()['hash_key'];
        if ($hashKey === '') {
            throw new RuntimeException('EPS Hash Key is not configured.');
        }

        return base64_encode(hash_hmac('sha512', $data, $hashKey, true));
    }

    public function getToken(): string
    {
        $creds = $this->credentials();
        if ($creds['username'] === '' || $creds['password'] === '' || $creds['hash_key'] === '') {
            throw new RuntimeException('EPS credentials are incomplete. Please configure them in Admin > Content & Settings.');
        }

        $response = Http::timeout(20)
            ->retry(2, 400, null, false)
            ->acceptJson()
            ->withHeaders([
                'x-hash' => $this->generateHash($creds['username']),
            ])
            ->post($this->baseUrl() . '/v1/Auth/GetToken', [
                'userName' => $creds['username'],
                'password' => $creds['password'],
            ]);

        $json = $response->json();
        if (!$response->successful() || empty($json['token'])) {
            Log::warning('EPS GetToken failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            $msg = $this->extractErrorMessage($json, $response->status(), $response->body(), 'Unable to authenticate with EPS.');
            throw new RuntimeException('EPS Auth Error: ' . $msg);
        }

        return (string) $json['token'];
    }

    public function initializePayment(Payment $payment, Order $order, string $ipAddress): array
    {
        $creds = $this->credentials();
        $token = $this->getToken();
        $merchantTransactionId = (string) $payment->transaction_reference;
        $order->loadMissing('items');

        $productList = $order->items->map(fn ($item) => [
            'ProductName' => mb_substr((string) $item->title, 0, 100),
            'NoOfItem' => (string) max(1, (int) $item->quantity),
            'ProductProfile' => 'general',
            'ProductCategory' => 'Education',
            'ProductPrice' => (string) round((float) $item->price, 2),
        ])->values()->all();

        $totalItems = max(1, (int) $order->items->sum('quantity'));
        $firstProductName = $order->items->pluck('title')->implode(', ') ?: 'RDH Academy Course';
        $address = trim((string) ($order->billing_address ?: 'Dhaka, Bangladesh'));

        $payload = [
            'merchantId' => $creds['merchant_id'],
            'storeId' => $creds['store_id'],
            'CustomerOrderId' => $order->order_number,
            'merchantTransactionId' => $merchantTransactionId,
            'transactionTypeId' => 1,
            'financialEntityId' => 0,
            'transitionStatusId' => 0,
            'totalAmount' => round((float) $order->total_amount, 2),
            'ipAddress' => $ipAddress ?: '127.0.0.1',
            'version' => '1',
            'successUrl' => route('payment.eps.success'),
            'failUrl' => route('payment.eps.fail'),
            'cancelUrl' => route('payment.eps.cancel'),
            'customerName' => $order->student_name,
            'customerEmail' => $order->student_email,
            'customerAddress' => $address,
            'customerAddress2' => '',
            'customerCity' => 'Dhaka',
            'customerState' => 'Dhaka',
            'customerPostcode' => '1200',
            'customerCountry' => 'BD',
            'customerPhone' => $order->student_phone,
            'shipmentName' => $order->student_name,
            'shipmentAddress' => $address,
            'shipmentAddress2' => '',
            'shipmentCity' => 'Dhaka',
            'shipmentState' => 'Dhaka',
            'shipmentPostcode' => '1200',
            'shipmentCountry' => 'BD',
            'valueA' => (string) $payment->id,
            'valueB' => (string) $order->order_number,
            'valueC' => '',
            'valueD' => '',
            'shippingMethod' => 'NO',
            'noOfItem' => (string) $totalItems,
            'productName' => mb_substr($firstProductName, 0, 120),
            'productProfile' => 'general',
            'productCategory' => 'Education',
            'ProductList' => $productList,
        ];

        $response = Http::timeout(25)
            ->acceptJson()
            ->withToken($token)
            ->withHeaders([
                'x-hash' => $this->generateHash($merchantTransactionId),
            ])
            ->post($this->baseUrl() . '/v1/EPSEngine/InitializeEPS', $payload);

        $json = $response->json();
        if (!$response->successful() || empty($json['RedirectURL'])) {
            Log::warning('EPS InitializeEPS failed', [
                'status' => $response->status(),
                'body' => $response->body(),
                'mode' => $this->mode(),
            ]);
            $msg = $this->extractErrorMessage($json, $response->status(), $response->body(), 'Failed to initialize EPS payment.');
            throw new RuntimeException('EPS Initialize Error: ' . $msg);
        }

        return [
            'transaction_id' => $json['TransactionId'] ?? null,
            'redirect_url' => (string) $json['RedirectURL'],
            'raw' => $json,
        ];
    }

    public function verifyTransaction(string $merchantTransactionId): array
    {
        $token = $this->getToken();

        $response = Http::timeout(20)
            ->retry(2, 400, null, false)
            ->acceptJson()
            ->withToken($token)
            ->withHeaders([
                'x-hash' => $this->generateHash($merchantTransactionId),
            ])
            ->get($this->baseUrl() . '/v1/EPSEngine/CheckMerchantTransactionStatus', [
                'merchantTransactionId' => $merchantTransactionId,
            ]);

        $json = $response->json();
        if (!$response->successful() || !is_array($json)) {
            Log::warning('EPS CheckMerchantTransactionStatus failed', [
                'merchant_transaction_id' => $merchantTransactionId,
                'status' => $response->status(),
                'body' => $response->body(),
                'mode' => $this->mode(),
            ]);
            $msg = $this->extractErrorMessage($json, $response->status(), $response->body(), 'Unable to verify transaction status with EPS.');
            throw new RuntimeException('EPS Verify Error: ' . $msg);
        }

        return $json;
    }

    /**
     * Query EPS for a pending payment and automatically complete or fail it.
     */
    public function syncPendingPayment(
        Payment $payment,
        PaymentVerificationService $verificationService,
        array $context = [],
        bool $failOnNonSuccess = false
    ): Payment {
        if ($payment->gateway !== 'eps' || $payment->status !== 'pending') {
            return $payment;
        }

        $epsData = $this->verifyTransaction((string) $payment->transaction_reference);

        $epsStatus = trim((string) ($epsData['Status'] ?? $epsData['status'] ?? ''));
        $returnedMerchantId = trim((string) ($epsData['MerchantTransactionId'] ?? $epsData['merchantTransactionId'] ?? $payment->transaction_reference));
        $returnedAmount = (float) ($epsData['TotalAmount'] ?? $epsData['totalAmount'] ?? 0);

        $payload = array_merge([
            'eps_verification' => $epsData,
            'eps_transaction_id' => $epsData['EpsTransactionId'] ?? $epsData['epsTransactionId'] ?? ($payment->gateway_payload['eps_transaction_id'] ?? null),
            'financial_entity' => $epsData['FinancialEntity'] ?? $epsData['financialEntity'] ?? null,
            'verified_via' => $context['verified_via'] ?? 'eps_api',
        ], $context);

        $isValidSuccess = strcasecmp($epsStatus, 'Success') === 0
            && $returnedMerchantId === (string) $payment->transaction_reference
            && ($returnedAmount + 0.01) >= (float) $payment->amount;

        if ($isValidSuccess) {
            return $verificationService->verifyAndCompletePayment($payment, 'paid', $payload);
        }

        $isCancelled = in_array(strtolower($epsStatus), ['cancel', 'cancelled', 'canceled'], true);
        $isExplicitFail = in_array(strtolower($epsStatus), ['fail', 'failed', 'declined', 'expired', 'error'], true);

        if ($isCancelled) {
            return $verificationService->verifyAndCompletePayment($payment, 'cancelled', $payload);
        }

        if ($isExplicitFail || ($failOnNonSuccess && !in_array(strtolower($epsStatus), ['', 'pending', 'initiated', 'processing'], true))) {
            return $verificationService->verifyAndCompletePayment($payment, 'failed', $payload);
        }

        return $payment;
    }

    /**
     * Automatically reconcile recent pending EPS payments for a student.
     */
    public function syncPendingPaymentsForUser(int $userId, PaymentVerificationService $verificationService, int $limit = 3): int
    {
        if (!$this->isEnabled()) {
            return 0;
        }

        $pending = Payment::with('order')
            ->where('user_id', $userId)
            ->where('gateway', 'eps')
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subHours(48))
            ->latest('id')
            ->limit($limit)
            ->get();

        $unlocked = 0;
        foreach ($pending as $payment) {
            try {
                $updated = $this->syncPendingPayment($payment, $verificationService, [
                    'verified_via' => 'student_orders_auto_sync',
                ]);
                if ($updated->status === 'paid') {
                    $unlocked++;
                }
            } catch (\Throwable $e) {
                Log::warning('EPS auto-sync failed', [
                    'payment_id' => $payment->id,
                    'merchant_trx_id' => $payment->transaction_reference,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $unlocked;
    }

    protected function extractErrorMessage(mixed $json, int $status, string $rawBody, string $fallback): string
    {
        if (is_array($json)) {
            foreach (['ErrorMessage', 'errorMessage', 'Message', 'message', 'title'] as $key) {
                $val = $json[$key] ?? null;
                if (is_string($val) && trim($val) !== '') {
                    $code = $json['ErrorCode'] ?? $json['errorCode'] ?? null;
                    $suffix = ($code !== null && $code !== '') ? " (Code: {$code})" : '';
                    return trim($val) . $suffix . " [HTTP {$status}]";
                }
            }

            if (!empty($json['errors']) && is_array($json['errors'])) {
                $flat = [];
                foreach ($json['errors'] as $field => $msgs) {
                    $flat[] = $field . ': ' . (is_array($msgs) ? implode(', ', $msgs) : (string) $msgs);
                }
                if ($flat !== []) {
                    return implode(' | ', $flat) . " [HTTP {$status}]";
                }
            }
        }

        $trimmedBody = trim($rawBody);
        if ($trimmedBody !== '') {
            return mb_substr($trimmedBody, 0, 220) . " [HTTP {$status}]";
        }

        return "{$fallback} [HTTP {$status}]";
    }
}
