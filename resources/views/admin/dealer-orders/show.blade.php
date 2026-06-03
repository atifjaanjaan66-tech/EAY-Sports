@extends('admin.master')

@section('title', 'Order Details')

@section('header', 'Wholesale Order Breakdown')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.dealer-orders.index') }}" class="btn btn-sm btn-outline-secondary">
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
                <h5 class="fw-bold border-bottom pb-3 mb-4 text-dark uppercase tracking-wide">Customized Products Invoice</h5>
                
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-3 py-3">Product</th>
                                <th class="py-3">Custom Specifications</th>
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
                                                <small class="text-muted">Product ID: #{{ $item->product_id }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex flex-wrap gap-1">
                                            <span class="badge bg-light text-indigo-700 border border-indigo-100 rounded small fw-bold">Size: {{ $item->size }}</span>
                                            @if($item->custom_name)
                                                <span class="badge bg-light text-rose-700 border border-rose-100 rounded small fw-bold">Name: {{ strtoupper($item->custom_name) }}</span>
                                            @endif
                                            @if($item->custom_number)
                                                <span class="badge bg-light text-emerald-700 border border-emerald-100 rounded small fw-bold">No: {{ $item->custom_number }}</span>
                                            @endif
                                            @if($item->savedDesign)
                                                <span class="badge bg-light text-primary border border-primary-subtle rounded small fw-bold">3D Design: {{ $item->savedDesign->name }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="fw-semibold text-dark">{{ $item->qty }} units</td>
                                    <td>${{ number_format($item->unit_price, 2) }}</td>
                                    <td class="text-end pe-3 fw-bold text-dark">${{ number_format($item->unit_price * $item->qty, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Notes / Wholesale Requests -->
                @if($order->notes)
                    <div class="border-top pt-4 mt-4">
                        <small class="text-muted d-block text-uppercase fw-semibold mb-1.5" style="font-size: 11px; letter-spacing: 0.5px;">B2B Special Custom Requests</small>
                        <p class="text-secondary fw-semibold mb-0 bg-light p-3 rounded border italic" style="line-height: 1.6; font-size: 13px;">
                            "{{ $order->notes }}"
                        </p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Order Summary & Status Update Panel -->
        <div class="col-lg-4">
            <!-- Status Update -->
            <div class="card border-0 shadow-sm rounded-3 bg-white p-4 mb-4">
                <h5 class="fw-bold border-bottom pb-3 mb-4 text-dark uppercase tracking-wide">Production Status</h5>
                
                <form action="{{ route('admin.dealer-orders.updateStatus', $order->id) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label text-xs font-bold text-muted uppercase">Set Delivery Stage</label>
                        <select name="status" class="form-select rounded-xl py-2.5 px-3 border-slate-200 cursor-pointer fw-semibold text-dark">
                            <option value="pending" {{ $order->status === 'pending' ? 'selected' : '' }}>Pending Approval</option>
                            <option value="confirmed" {{ $order->status === 'confirmed' ? 'selected' : '' }}>Confirmed (Ready)</option>
                            <option value="processing" {{ $order->status === 'processing' ? 'selected' : '' }}>Processing (Tailoring)</option>
                            <option value="shipped" {{ $order->status === 'shipped' ? 'selected' : '' }}>Shipped (In Transit)</option>
                            <option value="delivered" {{ $order->status === 'delivered' ? 'selected' : '' }}>Delivered</option>
                            <option value="cancelled" {{ $order->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                        @error('status')
                            <p class="text-xs text-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2.5 fw-bold d-flex align-items-center justify-content-center gap-1 shadow-sm">
                        <i class="bi bi-arrow-repeat fs-5"></i> Update Production Stage
                    </button>
                </form>
            </div>

            <!-- Financial Summary -->
            <div class="card border-0 shadow-sm rounded-3 bg-white p-4 mb-4">
                <h5 class="fw-bold border-bottom pb-3 mb-4 text-dark uppercase tracking-wide">Order Summary</h5>

                <div class="space-y-3 small fw-semibold text-slate-500">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Wholesale Partner:</span>
                        <strong class="text-dark">{{ $order->dealer ? $order->dealer->name : 'Unknown' }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Total Units:</span>
                        <strong class="text-dark">{{ $order->items->sum('qty') }} jerseys/shorts</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                        <span>Shipping Address:</span>
                        <div class="text-end">
                            <strong class="text-dark d-block">{{ $order->shipping_address }}</strong>
                            <small class="text-muted">{{ $order->city }}, {{ $order->country }}</small>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-2">
                        <span class="text-xs font-extrabold text-slate-800 uppercase tracking-widest">GRAND TOTAL:</span>
                        <h4 class="mb-0 fw-extrabold text-primary">${{ number_format($order->total_price, 2) }}</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
