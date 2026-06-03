<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Coupon;
use App\Models\CouponUse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Display a list of order records for the authenticated customer.
     */
    public function index(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Smart dynamic query with relational eager loading of ordered items
        $orders = Order::with('items')
            ->where('user_id', Auth::id())
            ->latest()
            ->get()
            ->map(function ($order) {
                return [
                    'id' => '#' . (1000 + $order->id),
                    'real_id' => $order->id,
                    'date' => $order->created_at->format('Y-m-d'),
                    'items_count' => $order->items->sum('quantity'),
                    'price' => (float) $order->total,
                    'status' => $order->status,
                    'items' => $order->items->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'name' => $item->product_name,
                            'price' => (float) $item->price,
                            'qty' => $item->quantity,
                            'size' => $item->size,
                            'color' => $item->color,
                            'custom_name' => $item->custom_name,
                            'custom_number' => $item->custom_number,
                            'image' => $item->image,
                        ];
                    })
                ];
            });

        return response()->json($orders);
    }

    /**
     * Store a newly created order record (Checkout processing).
     */
    public function store(Request $request)
    {
        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'shipping_address' => ['required', 'string'],
            'phone' => ['required', 'string'],
            'payment_method' => ['nullable', 'string'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'shipping' => ['required', 'numeric', 'min:0'],
            'tax' => ['required', 'numeric', 'min:0'],
            'total' => ['required', 'numeric', 'min:0'],
            'coupon_code' => ['nullable', 'string'],
        ]);

        // Smart MVC Best Practice: Wrap order writes inside database transaction to ensure atomicity
        DB::beginTransaction();

        try {
            $user = Auth::user();
            
            // Coupon Processing
            $couponId = null;
            $couponCode = null;
            $discountAmount = 0;

            if ($request->filled('coupon_code')) {
                $code = strtoupper(trim($request->coupon_code));
                $coupon = Coupon::where('code', $code)->first();

                if (!$coupon) {
                    throw new \Exception('Invalid coupon code.');
                }

                $validationResult = $coupon->validateForUser($user, $request->subtotal);
                if ($validationResult !== true) {
                    throw new \Exception($validationResult);
                }

                $couponId = $coupon->id;
                $couponCode = $coupon->code;
                $discountAmount = $coupon->calculateDiscount($request->subtotal);
            }

            // Recalculate server total
            $serverTotal = max(0, $request->subtotal - $discountAmount + $request->shipping + $request->tax);

            $order = Order::create([
                'user_id' => Auth::id(), // Associated with user if logged in
                'billing_name' => $user ? $user->name : 'Anonymous Storefront User',
                'billing_email' => $user ? $user->email : 'anonymous@eaysports.com',
                'shipping_address' => $request->shipping_address,
                'phone' => $request->phone,
                'payment_method' => $request->payment_method ?? 'Cash on Delivery',
                'subtotal' => $request->subtotal,
                'shipping' => $request->shipping,
                'tax' => $request->tax,
                'total' => $serverTotal,
                'status' => 'Processing',
                'coupon_id' => $couponId,
                'coupon_code' => $couponCode,
                'discount_amount' => $discountAmount,
            ]);

            // Save Coupon Usage
            if ($couponId) {
                CouponUse::create([
                    'coupon_id' => $couponId,
                    'user_id' => Auth::id(),
                    'order_id' => $order->id,
                    'discount_amount' => $discountAmount,
                ]);

                // Increment coupon used_count
                $coupon = Coupon::find($couponId);
                $coupon->increment('used_count');
            }

            foreach ($request->items as $cartItem) {
                // Parse specifications from tags if present or read direct properties
                $productId = isset($cartItem['id']) && is_numeric($cartItem['id']) ? $cartItem['id'] : null;

                // Extract custom names, numbers, sizes, and colors from tags or attributes
                $size = isset($cartItem['size']) ? $cartItem['size'] : null;
                $color = isset($cartItem['color']) ? $cartItem['color'] : null;
                $customName = isset($cartItem['customName']) ? $cartItem['customName'] : null;
                $customNumber = isset($cartItem['customNumber']) ? $cartItem['customNumber'] : null;

                // Fallback tags parser
                if (isset($cartItem['tags']) && is_array($cartItem['tags'])) {
                    foreach ($cartItem['tags'] as $tag) {
                        if (str_starts_with($tag['label'], 'Size: ')) {
                            $size = str_replace('Size: ', '', $tag['label']);
                        } elseif (str_starts_with($tag['label'], 'Color: ')) {
                            $color = str_replace('Color: ', '', $tag['label']);
                        } elseif (str_starts_with($tag['label'], 'Name: ')) {
                            $customName = str_replace('Name: ', '', $tag['label']);
                        } elseif (str_starts_with($tag['label'], 'Number: ')) {
                            $customNumber = str_replace('Number: ', '', $tag['label']);
                        }
                    }
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $productId,
                    'product_name' => $cartItem['name'],
                    'price' => $cartItem['price'],
                    'quantity' => $cartItem['qty'],
                    'size' => $size,
                    'color' => $color,
                    'custom_name' => $customName,
                    'custom_number' => $customNumber,
                    'image' => isset($cartItem['image']) ? $cartItem['image'] : null,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order placed successfully!',
                'order_id' => '#' . (1000 + $order->id)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to place order. Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
