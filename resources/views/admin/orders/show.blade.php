@extends('admin.master')

@section('title', 'Retail Order Details')

@section('header', 'Retail Order Breakdown')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-chevron-left me-1"></i> Back to Orders Log
        </a>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Order Items Breakdown -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-4 mb-4">
                <h5 class="fw-bold border-bottom pb-3 mb-4 text-dark uppercase tracking-wide">Products Invoice</h5>
                
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-3 py-3">Product</th>
                                <th class="py-3">Specifications</th>
                                <th class="py-3">Quantity</th>
                                <th class="py-3">Unit Price</th>
                                <th class="text-end pe-3 py-3">Row Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <td class="ps-3 py-3">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-light rounded p-1 me-3 d-flex align-items-center justify-content-center border" style="width: 50px; height: 50px; overflow:hidden;">
                                                <img src="{{ $item->image ?: 'https://images.unsplash.com/photo-1551280857-2b9bbe52acf4?w=600&h=400&fit=crop&q=80' }}" alt="{{ $item->product_name }}" class="img-fluid rounded" style="object-fit: cover; width: 100%; height: 100%;">
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark text-truncate" style="max-width: 180px;">{{ $item->product_name }}</div>
                                                <small class="text-muted">Product ID: #{{ $item->product_id ?: 'N/A' }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex flex-wrap gap-1">
                                            @if($item->size)
                                                <span class="badge bg-light text-indigo-700 border border-indigo-100 rounded small fw-bold">Size: {{ $item->size }}</span>
                                            @endif
                                            @if($item->color)
                                                <span class="badge bg-light text-secondary border border-gray-200 rounded small fw-bold">Color: {{ $item->color }}</span>
                                            @endif
                                            @if($item->custom_name)
                                                <span class="badge bg-light text-rose-700 border border-rose-100 rounded small fw-bold">Name: {{ strtoupper($item->custom_name) }}</span>
                                            @endif
                                            @if($item->custom_number)
                                                <span class="badge bg-light text-emerald-700 border border-emerald-100 rounded small fw-bold">No: {{ $item->custom_number }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="fw-semibold text-dark">{{ $item->quantity }} units</td>
                                    <td>${{ number_format($item->price, 2) }}</td>
                                    <td class="text-end pe-3 fw-bold text-dark">${{ number_format($item->price * $item->quantity, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Order Summary & Status Update Panel -->
        <div class="col-lg-4">
            <!-- Status Update -->
            <div class="card border-0 shadow-sm rounded-3 bg-white p-4 mb-4">
                <h5 class="fw-bold border-bottom pb-3 mb-4 text-dark uppercase tracking-wide">Order Status</h5>
                
                <form action="{{ route('admin.orders.updateStatus', $order->id) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label text-xs font-bold text-muted uppercase">Set Current Status</label>
                        <select name="status" class="form-select rounded-xl py-2.5 px-3 border-slate-200 cursor-pointer fw-semibold text-dark">
                            <option value="Processing" {{ $order->status === 'Processing' ? 'selected' : '' }}>Processing</option>
                            <option value="Shipped" {{ $order->status === 'Shipped' ? 'selected' : '' }}>Shipped</option>
                            <option value="Delivered" {{ $order->status === 'Delivered' ? 'selected' : '' }}>Delivered</option>
                            <option value="Cancelled" {{ $order->status === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                        @error('status')
                            <p class="text-xs text-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2.5 fw-bold d-flex align-items-center justify-content-center gap-1 shadow-sm">
                        <i class="bi bi-arrow-repeat fs-5"></i> Update Status
                    </button>
                </form>
            </div>

            <!-- Customer & Payment details -->
            <div class="card border-0 shadow-sm rounded-3 bg-white p-4 mb-4">
                <h5 class="fw-bold border-bottom pb-3 mb-4 text-dark uppercase tracking-wide">Customer Details</h5>
                <div class="space-y-2 small fw-semibold text-slate-500 mb-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Name:</span>
                        <strong class="text-dark">{{ $order->billing_name }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Email:</span>
                        <strong class="text-dark">{{ $order->billing_email }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Phone:</span>
                        <strong class="text-dark">{{ $order->phone }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Payment Method:</span>
                        <strong class="text-dark">{{ $order->payment_method }}</strong>
                    </div>
                </div>
            </div>

            <!-- Financial Summary -->
            <div class="card border-0 shadow-sm rounded-3 bg-white p-4 mb-4">
                <h5 class="fw-bold border-bottom pb-3 mb-4 text-dark uppercase tracking-wide">Order Summary</h5>

                <div class="space-y-3 small fw-semibold text-slate-500">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <strong class="text-dark">${{ number_format($order->subtotal, 2) }}</strong>
                    </div>
                    @if($order->discount_amount > 0)
                        <div class="d-flex justify-content-between mb-2 text-emerald-600">
                            <span>Discount ({{ $order->coupon_code }}):</span>
                            <strong>-${{ number_format($order->discount_amount, 2) }}</strong>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between mb-2">
                        <span>Shipping:</span>
                        <strong class="text-dark">${{ number_format($order->shipping, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Tax:</span>
                        <strong class="text-dark">${{ number_format($order->tax, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-3 border-top border-bottom py-2">
                        <span>Shipping Address:</span>
                        <strong class="text-dark text-end" style="max-width: 180px; word-wrap: break-word;">{{ $order->shipping_address }}</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-2">
                        <span class="text-xs font-extrabold text-slate-800 uppercase tracking-widest">GRAND TOTAL:</span>
                        <h4 class="mb-0 fw-extrabold text-primary">${{ number_format($order->total, 2) }}</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
