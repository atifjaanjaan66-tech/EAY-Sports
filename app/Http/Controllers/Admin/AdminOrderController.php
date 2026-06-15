<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class AdminOrderController extends Controller
{
    /**
     * Display a listing of storefront customer orders in admin panel.
     */
    public function index()
    {
        $orders = Order::with('user')
            ->withCount('items')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('admin.orders.index', compact('orders'));
    }

    /**
     * Display storefront customer order details in admin panel.
     */
    public function show($id)
    {
        $order = Order::with(['user', 'items.savedDesign'])->findOrFail($id);
        
        foreach ($order->items as $item) {
            if ($item->savedDesign) {
                $builderModel = \App\Models\BuilderModel::whereRaw('LOWER(name) = ?', [strtolower($item->savedDesign->model_name)])->first();
                $item->model_url = $builderModel ? $builderModel->model_url : 'http://localhost:5174/shirt.glb';
            }
        }

        return view('admin.orders.show', compact('order'));
    }

    /**
     * Update storefront customer order delivery status.
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => ['required', 'in:Processing,Shipped,Delivered,Cancelled'],
        ]);

        $order = Order::findOrFail($id);
        
        $order->update([
            'status' => $request->status,
        ]);

        return redirect()->back()->with('success', "Order status successfully updated to '{$request->status}'!");
    }
}
