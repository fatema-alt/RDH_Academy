<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\CourseVariant;
use App\Services\DataLayerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $items = $this->cartQuery($request)->with(['course', 'variant', 'batch'])->get();
        $subtotal = $items->sum(fn (Cart $item) => $item->unitPrice() * $item->quantity);

        $coupon = null;
        $discount = 0.0;
        if ($code = $request->session()->get('cart_coupon')) {
            $coupon = Coupon::where('code', $code)->first();
            if ($coupon && $coupon->isValidForAmount($subtotal)) {
                $discount = $coupon->calculateDiscount($subtotal);
            } else {
                $request->session()->forget('cart_coupon');
                $coupon = null;
            }
        }

        $total = max(0, $subtotal - $discount);

        return view('commerce.cart', compact('items', 'subtotal', 'discount', 'total', 'coupon'));
    }

    public function add(Request $request, Course $course, DataLayerService $dataLayer): RedirectResponse
    {
        abort_if($course->status !== 'published', 404);

        $data = $request->validate([
            'course_variant_id' => ['nullable', 'integer', 'exists:course_variants,id'],
            'batch_id' => ['nullable', 'integer', 'exists:batches,id'],
        ]);

        $variant = null;
        if (!empty($data['course_variant_id'])) {
            $variant = CourseVariant::where('course_id', $course->id)->findOrFail($data['course_variant_id']);
        }

        $attributes = [
            'user_id' => auth()->id(),
            'session_id' => auth()->check() ? null : $request->session()->getId(),
            'course_id' => $course->id,
        ];

        $cartItem = Cart::updateOrCreate($attributes, [
            'course_variant_id' => $data['course_variant_id'] ?? null,
            'batch_id' => $data['batch_id'] ?? null,
            'quantity' => 1,
        ]);

        $unitPrice = (float) ($variant ? $variant->effectivePrice() : $course->effectivePrice());
        $dataLayer->flashEvent($request, $dataLayer->addToCart($course, $unitPrice, 1, $variant?->name));

        return redirect()->route('checkout.show')->with('status', "{$course->title} selected. Complete your enrollment below.");
    }

    public function remove(Request $request, Cart $cart): RedirectResponse
    {
        $owns = (auth()->check() && $cart->user_id === auth()->id())
            || (!auth()->check() && $cart->session_id === $request->session()->getId());

        abort_unless($owns, 403);
        $cart->delete();

        return back()->with('status', 'Item removed from cart.');
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:50']]);
        $coupon = Coupon::where('code', strtoupper(trim($data['code'])))->first();

        $items = $this->cartQuery($request)->with(['course', 'variant'])->get();
        $subtotal = $items->sum(fn (Cart $item) => $item->unitPrice() * $item->quantity);
        $courseIds = $items->pluck('course_id')->all();

        if (!$coupon || !$coupon->isValidForAmount($subtotal) || !$coupon->appliesToCourses($courseIds)) {
            return back()->withErrors(['code' => 'Invalid, expired, or ineligible coupon code.']);
        }

        $request->session()->put('cart_coupon', $coupon->code);
        return back()->with('status', "Coupon {$coupon->code} applied.");
    }

    public function removeCoupon(Request $request): RedirectResponse
    {
        $request->session()->forget('cart_coupon');
        return back()->with('status', 'Coupon removed.');
    }

    protected function cartQuery(Request $request)
    {
        if (auth()->check()) {
            // Merge any guest session cart items into user cart
            Cart::whereNull('user_id')
                ->where('session_id', $request->session()->getId())
                ->update(['user_id' => auth()->id(), 'session_id' => null]);

            return Cart::where('user_id', auth()->id());
        }

        return Cart::where('session_id', $request->session()->getId());
    }
}
