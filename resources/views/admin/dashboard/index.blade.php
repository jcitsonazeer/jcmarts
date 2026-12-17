@extends('admin.dashboard.headerfooter')

@section('content')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="container-fluid">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <div>
                    <h4 class="mb-1" style="font-weight:700;color:#2c2f4a;">Admin Dashboard</h4>
                    <div class="text-muted" style="font-size:13px;">Sales, orders, customers and product performance overview</div>
                </div>
                <div class="mt-2 mt-md-0">
                    <span class="badge badge-light" style="font-size:12px;padding:10px 14px;border:1px solid #e6e8ef;background:#fff;color:#555;">
                        <i class="fa fa-calendar mr-1"></i> {{ $label }}
                    </span>
                </div>
            </div>

            <div class="card card-body mb-4" style="border:1px solid #edf0f5;border-radius:12px;box-shadow:0 4px 14px rgba(31,45,61,.04);">
                <form method="GET" action="{{ route('admin.dashboard') }}" id="dashboardFilterForm">
                    <div class="form-row align-items-end">
                        <div class="col-md-3 mb-2">
                            <label class="mb-1" style="font-weight:600;font-size:13px;">Date Filter</label>
                            <select name="filter" id="filterType" class="form-control">
                                <option value="today" {{ $filter === 'today' ? 'selected' : '' }}>Today</option>
                                <option value="yesterday" {{ $filter === 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                                <option value="daily" {{ $filter === 'daily' ? 'selected' : '' }}>Daily / Date-wise</option>
                                <option value="monthly" {{ $filter === 'monthly' ? 'selected' : '' }}>Monthly</option>
                                <option value="custom" {{ $filter === 'custom' ? 'selected' : '' }}>Custom Date Range</option>
                                <option value="overall" {{ $filter === 'overall' ? 'selected' : '' }}>Overall / All Time</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2 filter-field filter-daily">
                            <label class="mb-1" style="font-weight:600;font-size:13px;">Date</label>
                            <input type="date" name="date" class="form-control" value="{{ $date }}">
                        </div>
                        <div class="col-md-2 mb-2 filter-field filter-monthly">
                            <label class="mb-1" style="font-weight:600;font-size:13px;">Month</label>
                            <input type="month" name="month" class="form-control" value="{{ $month }}">
                        </div>
                        <div class="col-md-2 mb-2 filter-field filter-custom">
                            <label class="mb-1" style="font-weight:600;font-size:13px;">From</label>
                            <input type="date" name="from" class="form-control" value="{{ $from }}">
                        </div>
                        <div class="col-md-2 mb-2 filter-field filter-custom">
                            <label class="mb-1" style="font-weight:600;font-size:13px;">To</label>
                            <input type="date" name="to" class="form-control" value="{{ $to }}">
                        </div>
                        <div class="col-md-3 mb-2">
                            <button type="submit" class="btn btn-primary mr-2"><i class="fa fa-filter mr-1"></i> Apply</button>
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </div>
                </form>
            </div>

            @php
                $cards = [
                    ['title' => 'Total Sales', 'value' => 'Rs. ' . number_format($totalSalesAmount, 2), 'sub' => 'Paid, non-cancelled orders', 'icon' => 'fa-line-chart', 'color' => '#4e73df', 'bg' => '#eef2ff'],
                    ['title' => 'Total Revenue', 'value' => 'Rs. ' . number_format($totalRevenue, 2), 'sub' => 'Sales minus processed refunds', 'icon' => 'fa-money', 'color' => '#1cc88a', 'bg' => '#eafaf3'],
                    ['title' => 'Total Orders', 'value' => number_format($totalOrders), 'sub' => 'All orders in selected period', 'icon' => 'fa-shopping-cart', 'color' => '#36b9cc', 'bg' => '#eaf8fb'],
                    ['title' => 'Avg. Order Value', 'value' => 'Rs. ' . number_format($avgOrderValue, 2), 'sub' => 'Based on successful orders', 'icon' => 'fa-calculator', 'color' => '#f6c23e', 'bg' => '#fff8e6'],
                    ['title' => 'New Customers', 'value' => number_format($newCustomersCount), 'sub' => 'Registered in selected period', 'icon' => 'fa-user-plus', 'color' => '#e74a3b', 'bg' => '#fdecea'],
                ];
            @endphp

            <div class="row">
                @foreach($cards as $card)
                    <div class="col-xl col-lg-4 col-md-6 mb-4">
                        <div class="card h-100" style="border:1px solid #edf0f5;border-radius:14px;box-shadow:0 4px 14px rgba(31,45,61,.04);">
                            <div class="card-body d-flex justify-content-between align-items-start">
                                <div>
                                    <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#7b8191;">{{ $card['title'] }}</div>
                                    <div style="font-size:24px;font-weight:800;color:#2f3552;margin-top:8px;line-height:1.2;">{{ $card['value'] }}</div>
                                    <div style="font-size:12px;color:#8a90a2;margin-top:8px;">{{ $card['sub'] }}</div>
                                </div>
                                <div style="width:46px;height:46px;border-radius:12px;background:{{ $card['bg'] }};color:{{ $card['color'] }};display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;">
                                    <i class="fa {{ $card['icon'] }}"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="row">
                <div class="col-xl-8 mb-4">
                    <div class="card h-100" style="border:1px solid #edf0f5;border-radius:14px;box-shadow:0 4px 14px rgba(31,45,61,.04);">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h5 class="mb-0" style="font-weight:700;color:#2f3552;">Sales & Revenue Analytics</h5>
                                    <small class="text-muted">Successful sales and net revenue for the selected period</small>
                                </div>
                            </div>
                            <div style="height:320px;">
                                <canvas id="salesRevenueChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4 mb-4">
                    <div class="card h-100" style="border:1px solid #edf0f5;border-radius:14px;box-shadow:0 4px 14px rgba(31,45,61,.04);">
                        <div class="card-body">
                            <h5 class="mb-0" style="font-weight:700;color:#2f3552;">Order Statistics</h5>
                            <small class="text-muted">Payment / return counts in selected period</small>
                            <div style="height:240px;" class="mt-3">
                                <canvas id="orderStatsChart"></canvas>
                            </div>
                            <div class="mt-3">
                                <div class="d-flex justify-content-between small py-1 border-bottom"><span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#1cc88a;margin-right:8px;"></span>Paid</span><strong>{{ $paidCount }}</strong></div>
                                <div class="d-flex justify-content-between small py-1 border-bottom"><span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#f6c23e;margin-right:8px;"></span>Pending</span><strong>{{ $pendingCount }}</strong></div>
                                <div class="d-flex justify-content-between small py-1 border-bottom"><span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#e74a3b;margin-right:8px;"></span>Failed</span><strong>{{ $failedCount }}</strong></div>
                                <div class="d-flex justify-content-between small py-1"><span><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#6f42c1;margin-right:8px;"></span>Returned</span><strong>{{ $returnedCount }}</strong></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-xl-6 mb-4">
                    <div class="card h-100" style="border:1px solid #edf0f5;border-radius:14px;box-shadow:0 4px 14px rgba(31,45,61,.04);">
                        <div class="card-body">
                            <h5 class="mb-0" style="font-weight:700;color:#2f3552;">Order Volume</h5>
                            <small class="text-muted">Number of orders created in selected period</small>
                            <div style="height:260px;" class="mt-3"><canvas id="ordersChart"></canvas></div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-6 mb-4">
                    <div class="card h-100" style="border:1px solid #edf0f5;border-radius:14px;box-shadow:0 4px 14px rgba(31,45,61,.04);">
                        <div class="card-body">
                            <h5 class="mb-0" style="font-weight:700;color:#2f3552;">Order Status Breakdown</h5>
                            <small class="text-muted">Latest order status for orders in selected period</small>
                            <div class="table-responsive mt-3" style="max-height:280px;overflow:auto;">
                                <table class="table table-sm mb-0">
                                    <thead><tr><th>Status</th><th class="text-right">Count</th></tr></thead>
                                    <tbody>
                                        @forelse($statusCounts as $status => $count)
                                            <tr>
                                                <td>{{ ucwords(str_replace('_', ' ', (string) $status)) }}</td>
                                                <td class="text-right"><span class="badge badge-primary" style="background:#4e73df;">{{ $count }}</span></td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="2" class="text-muted text-center">No orders found for this period.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xl-6 mb-4">
                    <div class="card h-100" style="border:1px solid #edf0f5;border-radius:14px;box-shadow:0 4px 14px rgba(31,45,61,.04);">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <h5 class="mb-0" style="font-weight:700;color:#2f3552;">Top 10 Best-Selling Products</h5>
                                    <small class="text-muted">By units sold (paid, non-cancelled orders)</small>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead><tr><th>#</th><th>Product</th><th class="text-right">Units</th><th class="text-right">Revenue</th></tr></thead>
                                    <tbody>
                                        @forelse($topProducts as $i => $row)
                                            @php
                                                $p = $row->product;
                                                $img = $p && $p->product_image ? asset('storage/product/' . $p->product_image) : asset('assets/admin/images/no_image.png');
                                            @endphp
                                            <tr>
                                                <td>{{ $i + 1 }}</td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="{{ $img }}" alt="" style="width:34px;height:34px;object-fit:cover;border-radius:8px;border:1px solid #eee;margin-right:10px;" onerror="this.onerror=null;this.src='{{ asset('assets/admin/images/no_image.png') }}';">
                                                        <span style="font-size:13px;">{{ $p?->product_name ?? 'Product #'.$row->product_id }}</span>
                                                    </div>
                                                </td>
                                                <td class="text-right font-weight-bold">{{ (int) $row->units_sold }}</td>
                                                <td class="text-right">Rs. {{ number_format((float) $row->revenue, 2) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="text-muted text-center">No product sales found for this period.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-6 mb-4">
                    <div class="card h-100" style="border:1px solid #edf0f5;border-radius:14px;box-shadow:0 4px 14px rgba(31,45,61,.04);">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <h5 class="mb-0" style="font-weight:700;color:#2f3552;">10 Least-Selling Products</h5>
                                    <small class="text-muted">Lowest units sold (paid, non-cancelled orders)</small>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead><tr><th>#</th><th>Product</th><th class="text-right">Units</th><th class="text-right">Revenue</th></tr></thead>
                                    <tbody>
                                        @forelse($leastProducts as $i => $row)
                                            @php
                                                $p = $row->product;
                                                $img = $p && $p->product_image ? asset('storage/product/' . $p->product_image) : asset('assets/admin/images/no_image.png');
                                            @endphp
                                            <tr>
                                                <td>{{ $i + 1 }}</td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="{{ $img }}" alt="" style="width:34px;height:34px;object-fit:cover;border-radius:8px;border:1px solid #eee;margin-right:10px;" onerror="this.onerror=null;this.src='{{ asset('assets/admin/images/no_image.png') }}';">
                                                        <span style="font-size:13px;">{{ $p?->product_name ?? 'Product #'.$row->product_id }}</span>
                                                    </div>
                                                </td>
                                                <td class="text-right font-weight-bold">{{ (int) $row->units_sold }}</td>
                                                <td class="text-right">Rs. {{ number_format((float) $row->revenue, 2) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="text-muted text-center">No product sales found for this period.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xl-8 mb-4">
                    <div class="card h-100" style="border:1px solid #edf0f5;border-radius:14px;box-shadow:0 4px 14px rgba(31,45,61,.04);">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <h5 class="mb-0" style="font-weight:700;color:#2f3552;">Recent Orders</h5>
                                    <small class="text-muted">Latest orders in selected period</small>
                                </div>
                                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Payment</th><th class="text-right">Amount</th></tr></thead>
                                    <tbody>
                                        @forelse($recentOrders as $order)
                                            @php $pay = $order->payments->first(); @endphp
                                            <tr>
                                                <td><a href="{{ route('admin.orders.show', $order->id) }}">#{{ $order->id }}</a></td>
                                                <td>{{ $order->customer?->name ?? '-' }}</td>
                                                <td>{{ $order->created_date ? \Carbon\Carbon::parse($order->created_date)->format('d M Y, h:i A') : '-' }}</td>
                                                <td>
                                                    @php $ps = strtolower((string)($pay->status ?? '')); @endphp
                                                    <span class="badge {{ in_array($ps,['paid','refund_requested','refund_pending','refunded','partially_refunded']) ? 'badge-success' : ($ps==='pending' ? 'badge-warning' : 'badge-secondary') }}">
                                                        {{ $pay->status ?? 'No Payment' }}
                                                    </span>
                                                </td>
                                                <td class="text-right">Rs. {{ number_format((float) $order->total_amount, 2) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="text-muted text-center">No recent orders found.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4 mb-4">
                    <div class="card h-100" style="border:1px solid #edf0f5;border-radius:14px;box-shadow:0 4px 14px rgba(31,45,61,.04);">
                        <div class="card-body">
                            <h5 class="mb-0" style="font-weight:700;color:#2f3552;">Low Stock Alerts</h5>
                            <small class="text-muted">Stock-dependent active rates (lowest first)</small>
                            <div class="table-responsive mt-3" style="max-height:320px;overflow:auto;">
                                <table class="table table-sm mb-0">
                                    <thead><tr><th>Product</th><th class="text-right">Stock</th></tr></thead>
                                    <tbody>
                                        @forelse($lowStock as $row)
                                            <tr>
                                                <td style="font-size:12px;">
                                                    {{ $row->product?->product_name ?? 'Product #'.$row->product_id }}
                                                    <div class="text-muted">{{ $row->uom ? (($row->uom->primary_uom ?? '').' '.($row->uom->secondary_uom ?? '')) : '' }}</div>
                                                </td>
                                                <td class="text-right">
                                                    @php $av = (int) ($row->available_stock ?? 0); @endphp
                                                    <span class="badge {{ $av <= 0 ? 'badge-danger' : ($av <= 5 ? 'badge-warning' : 'badge-success') }}">{{ $av }}</span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="2" class="text-muted text-center">No low-stock items found.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var filter = document.getElementById('filterType');
    function toggleFields() {
        var val = filter ? filter.value : 'overall';
        document.querySelectorAll('.filter-field').forEach(function (el) { el.style.display = 'none'; });
        if (val === 'daily') document.querySelectorAll('.filter-daily').forEach(function (el) { el.style.display = ''; });
        if (val === 'monthly') document.querySelectorAll('.filter-monthly').forEach(function (el) { el.style.display = ''; });
        if (val === 'custom') document.querySelectorAll('.filter-custom').forEach(function (el) { el.style.display = ''; });
    }
    if (filter) { filter.addEventListener('change', toggleFields); toggleFields(); }

    var labels = @json($chartLabels);
    var sales = @json($salesSeries);
    var revenue = @json($revenueSeries);
    var orders = @json($ordersSeries);

    var sr = document.getElementById('salesRevenueChart');
    if (sr && window.Chart) {
        new Chart(sr, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    { label: 'Sales (Rs.)', data: sales, borderColor: '#4e73df', backgroundColor: 'rgba(78,115,223,0.08)', tension: 0.35, fill: true, borderWidth: 2 },
                    { label: 'Revenue (Rs.)', data: revenue, borderColor: '#1cc88a', backgroundColor: 'rgba(28,200,138,0.06)', tension: 0.35, fill: true, borderWidth: 2 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
        });
    }

    var os = document.getElementById('orderStatsChart');
    if (os && window.Chart) {
        new Chart(os, {
            type: 'doughnut',
            data: {
                labels: ['Paid', 'Pending', 'Failed', 'Returned'],
                datasets: [{ data: [{{ (int)$paidCount }}, {{ (int)$pendingCount }}, {{ (int)$failedCount }}, {{ (int)$returnedCount }}], backgroundColor: ['#1cc88a', '#f6c23e', '#e74a3b', '#6f42c1'], borderWidth: 0 }]
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '68%', plugins: { legend: { display: false } } }
        });
    }

    var oc = document.getElementById('ordersChart');
    if (oc && window.Chart) {
        new Chart(oc, {
            type: 'bar',
            data: { labels: labels, datasets: [{ label: 'Orders', data: orders, backgroundColor: 'rgba(54,185,204,0.55)', borderColor: '#36b9cc', borderWidth: 1, borderRadius: 6 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }
})();
</script>
@endpush
