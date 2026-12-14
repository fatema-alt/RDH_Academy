<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Course;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DataLayerService
{
    public function currencyCode(): string
    {
        return Setting::getValue('currency_code', 'BDT') ?: 'BDT';
    }

    public function eventId(): string
    {
        return 'rdh_' . Str::uuid()->toString();
    }

    public function formatItem(Course $course, float $price, int $quantity = 1, ?string $variantName = null): array
    {
        $course->loadMissing('category');
        $name = $variantName ? "{$course->title} ({$variantName})" : $course->title;
        $category = $course->category?->name ?? 'Course';
        $roundedPrice = round($price, 2);

        return [
            'ga4' => [
                'item_id' => (string) $course->id,
                'item_name' => $name,
                'item_category' => $category,
                'price' => $roundedPrice,
                'quantity' => $quantity,
            ],
            'ua' => [
                'id' => (string) $course->id,
                'name' => $name,
                'category' => $category,
                'price' => $roundedPrice,
                'quantity' => $quantity,
            ],
        ];
    }

    public function viewItem(Course $course): array
    {
        $price = (float) $course->effectivePrice();
        $formatted = $this->formatItem($course, $price, 1);

        return $this->buildEcommerceEvent('view_item', [$formatted], $price);
    }

    public function addToCart(Course $course, float $unitPrice, int $quantity = 1, ?string $variantName = null): array
    {
        $formatted = $this->formatItem($course, $unitPrice, $quantity, $variantName);

        return $this->buildEcommerceEvent('add_to_cart', [$formatted], $unitPrice * $quantity);
    }

    public function beginCheckout(Collection $cartItems, float $total): array
    {
        $formattedItems = $cartItems->map(function (Cart $item) {
            return $this->formatItem(
                $item->course,
                $item->unitPrice(),
                (int) $item->quantity,
                $item->variant?->name
            );
        })->all();

        return $this->buildEcommerceEvent('begin_checkout', $formattedItems, $total);
    }

    public function purchase(Order $order): array
    {
        $order->loadMissing(['items.course.category', 'items.variant', 'coupon']);

        $formattedItems = $order->items->map(function ($item) {
            if ($item->course) {
                return $this->formatItem(
                    $item->course,
                    (float) $item->price,
                    (int) ($item->quantity ?: 1),
                    $item->variant?->name
                );
            }

            $price = round((float) $item->price, 2);
            $qty = (int) ($item->quantity ?: 1);

            return [
                'ga4' => [
                    'item_id' => (string) $item->course_id,
                    'item_name' => (string) $item->title,
                    'item_category' => 'Course',
                    'price' => $price,
                    'quantity' => $qty,
                ],
                'ua' => [
                    'id' => (string) $item->course_id,
                    'name' => (string) $item->title,
                    'category' => 'Course',
                    'price' => $price,
                    'quantity' => $qty,
                ],
            ];
        })->all();

        $payload = $this->buildEcommerceEvent(
            'purchase',
            $formattedItems,
            (float) $order->total_amount,
            $order->order_number
        );

        $nameParts = preg_split('/\s+/', trim((string) $order->student_name), 2);
        $payload['orderData'] = [
            'customer' => [
                'billing' => [
                    'email' => (string) $order->student_email,
                    'phone' => (string) $order->student_phone,
                    'first_name' => $nameParts[0] ?? '',
                    'last_name' => $nameParts[1] ?? '',
                    'country' => 'BD',
                    'city' => (string) ($order->billing_address ?? ''),
                    'postal_code' => '',
                    'coupon' => (string) ($order->coupon?->code ?? ''),
                ],
            ],
        ];

        return $payload;
    }

    public function flashEvent(Request $request, array $payload): void
    {
        $events = $request->session()->get('datalayer_events', []);
        $events[] = $payload;
        $request->session()->flash('datalayer_events', $events);
    }

    protected function buildEcommerceEvent(
        string $eventName,
        array $formattedItems,
        float $value,
        ?string $transactionId = null
    ): array {
        $currency = $this->currencyCode();
        $ga4Items = array_values(array_column($formattedItems, 'ga4'));
        $uaProducts = array_values(array_column($formattedItems, 'ua'));

        $ecommerce = [
            'currency' => $currency,
            'currencyCode' => $currency,
            'value' => round($value, 2),
            'items' => $ga4Items,
            'detail' => [
                'products' => $uaProducts,
            ],
        ];

        if ($transactionId !== null) {
            $ecommerce['transaction_id'] = $transactionId;
        }

        return [
            'event' => $eventName,
            'event_id' => $this->eventId(),
            'event_time' => time(),
            'ecommerce' => $ecommerce,
        ];
    }
}
