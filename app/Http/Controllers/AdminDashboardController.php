<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RateMaster;
use App\Models\Refund;
use App\Models\ReturnRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    private const PAID_PAYMENT_STATUSES = ['paid', 'refund_requested', 'refund_pending', 'refunded', 'partially_refunded'];
    private const FAILED_PAYMENT_STATUSES = ['failed', 'cancelled', 'expired'];
    private const CANCELLED_ORDER_STATUSES = ['cancelled_by_customer'];

    public function index(Request $request)
    {
        [$start, $end, $filter, $label] = $this->resolvePeriod($request);

        $orderBase = Order::query()->where('is_active', 1);
        $this->applyCreatedDateFilter($orderBase, $start, $end);

        $totalOrders = (clone $orderBase)->count();

        $successfulOrdersQuery = $this->successfulOrdersQuery($start, $end);
        $successfulOrdersCount = (clone $successfulOrdersQuery)->count();
        $totalSalesAmount = (float) ((clone $successfulOrdersQuery)->sum('total_amount'));

        $refundedAmount = (float) Refund::query()
            ->where('status', 'processed')
            ->whereHas('order', function ($q) use ($start, $end) {
                $q->where('is_active', 1);
                $this->applyCreatedDateFilter($q, $start, $end);
            })
            ->sum('amount');

        $totalRevenue = max(0, round($totalSalesAmount - $refundedAmount, 2));
        $avgOrderValue = $successfulOrdersCount > 0 ? round($totalSalesAmount / $successfulOrdersCount, 2) : 0.0;

        $newCustomers = Customer::query();
        if ($start && $end) {
            $newCustomers->whereBetween('created_date', [$start, $end]);
        }
        $newCustomersCount = $newCustomers->count();

        // Payment status counts for orders in period (latest payment per order)
        $latestPaymentIds = DB::table('payments')
            ->select(DB::raw('MAX(id) as id'))
            ->whereIn('order_id', (clone $orderBase)->select('id'))
            ->groupBy('order_id');

        $latestStatuses = DB::table('payments')
            ->whereIn('id', $latestPaymentIds)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $paidCount = 0; $pendingCount = 0; $failedCount = 0;
        foreach ($latestStatuses as $status => $count) {
            $s = strtolower((string) $status);
            if (in_array($s, self::PAID_PAYMENT_STATUSES, true)) $paidCount += (int) $count;
            elseif ($s === 'pending') $pendingCount += (int) $count;
            elseif (in_array($s, self::FAILED_PAYMENT_STATUSES, true)) $failedCount += (int) $count;
        }

        $returnedCount = ReturnRequest::query()
            ->where(function ($q) use ($start, $end) {
                if ($start && $end) {
                    $q->whereBetween('requested_at', [$start, $end]);
                }
            })
            ->count();

        [$chartLabels, $salesSeries, $revenueSeries, $ordersSeries] = $this->buildChartData($start, $end, $filter);
        $statusCounts = $this->orderStatusDistribution($start, $end);

        $recentOrders = Order::query()
            ->where('is_active', 1)
            ->with(['customer:id,name,mobile_number', 'payments' => function ($q) { $q->orderByDesc('id'); }])
            ->when($start && $end, function ($q) use ($start, $end) {
                $q->whereBetween('created_date', [$start, $end]);
            })
            ->orderByDesc('created_date')
            ->orderByDesc('id')
            ->limit(8)
            ->get(['id', 'customer_id', 'total_amount', 'currency', 'created_date']);

        $topProducts = $this->productPerformance($start, $end, 'desc');
        $leastProducts = $this->productPerformance($start, $end, 'asc');

        $lowStock = RateMaster::query()
            ->with(['product:id,product_name,product_image', 'uom:id,primary_uom,secondary_uom'])
            ->where('stock_dependent', 'YES')
            ->where('is_active', 1)
            ->whereHas('product', function ($q) { $q->where('is_active', 1); })
            ->orderByRaw('CAST(available_stock AS SIGNED) ASC')
            ->orderBy('id')
            ->limit(10)
            ->get(['id', 'product_id', 'uom_id', 'available_stock', 'soldout_status', 'stock_dependent']);

        return view('admin.dashboard.index', [
            'filter' => $filter,
            'label' => $label,
            'start' => $start,
            'end' => $end,
            'date' => $request->input('date', now()->toDateString()),
            'month' => $request->input('month', now()->format('Y-m')),
            'from' => $request->input('from', now()->startOfMonth()->toDateString()),
            'to' => $request->input('to', now()->toDateString()),
            'totalOrders' => $totalOrders,
            'successfulOrdersCount' => $successfulOrdersCount,
            'totalSalesAmount' => round($totalSalesAmount, 2),
            'totalRevenue' => $totalRevenue,
            'avgOrderValue' => $avgOrderValue,
            'newCustomersCount' => $newCustomersCount,
            'paidCount' => $paidCount,
            'pendingCount' => $pendingCount,
            'failedCount' => $failedCount,
            'returnedCount' => $returnedCount,
            'chartLabels' => $chartLabels,
            'salesSeries' => $salesSeries,
            'revenueSeries' => $revenueSeries,
            'ordersSeries' => $ordersSeries,
            'statusCounts' => $statusCounts,
            'recentOrders' => $recentOrders,
            'topProducts' => $topProducts,
            'leastProducts' => $leastProducts,
            'lowStock' => $lowStock,
        ]);
    }

    private function successfulOrdersQuery($start, $end)
    {
        $q = Order::query()->where('is_active', 1);
        $this->applyCreatedDateFilter($q, $start, $end);
        $q->whereHas('payments', function ($p) {
            $p->whereIn('status', self::PAID_PAYMENT_STATUSES);
        })->whereDoesntHave('statuses', function ($s) {
            $s->whereIn('order_status', self::CANCELLED_ORDER_STATUSES);
        });
        return $q;
    }

    private function resolvePeriod(Request $request): array
    {
        $filter = $request->input('filter', 'overall');
        $now = Carbon::now();
        $start = null; $end = null; $label = 'Overall (All Time)';

        switch ($filter) {
            case 'today':
                $start = $now->copy()->startOfDay();
                $end = $now->copy()->endOfDay();
                $label = 'Today (' . $start->format('d M Y') . ')';
                break;
            case 'yesterday':
                $start = $now->copy()->subDay()->startOfDay();
                $end = $now->copy()->subDay()->endOfDay();
                $label = 'Yesterday (' . $start->format('d M Y') . ')';
                break;
            case 'daily':
                $date = $request->input('date', $now->toDateString());
                try { $d = Carbon::parse($date); } catch (\Exception $e) { $d = $now->copy(); }
                $start = $d->copy()->startOfDay();
                $end = $d->copy()->endOfDay();
                $label = 'Date: ' . $start->format('d M Y');
                break;
            case 'monthly':
                $month = $request->input('month', $now->format('Y-m'));
                try { $m = Carbon::createFromFormat('Y-m', $month)->startOfMonth(); } catch (\Exception $e) { $m = $now->copy()->startOfMonth(); }
                $start = $m->copy()->startOfMonth();
                $end = $m->copy()->endOfMonth();
                $label = 'Month: ' . $start->format('M Y');
                break;
            case 'custom':
                try { $from = Carbon::parse($request->input('from', $now->copy()->startOfMonth()->toDateString()))->startOfDay(); } catch (\Exception $e) { $from = $now->copy()->startOfMonth(); }
                try { $to = Carbon::parse($request->input('to', $now->toDateString()))->endOfDay(); } catch (\Exception $e) { $to = $now->copy()->endOfDay(); }
                if ($from->gt($to)) { [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()]; }
                $start = $from; $end = $to;
                $label = 'Custom: ' . $start->format('d M Y') . ' - ' . $end->format('d M Y');
                break;
            case 'overall':
            default:
                $filter = 'overall';
                $start = null; $end = null;
                $label = 'Overall (All Time)';
                break;
        }

        return [$start, $end, $filter, $label];
    }

    private function applyCreatedDateFilter($query, $start, $end, $column = 'created_date'): void
    {
        if ($start && $end) {
            $query->whereBetween($column, [$start, $end]);
        }
    }

    private function buildChartData($start, $end, $filter): array
    {
        $labels = []; $sales = []; $revenue = []; $orders = [];

        $rangeStart = $start ? $start->copy() : null;
        $rangeEnd = $end ? $end->copy() : Carbon::now();
        if (!$start && !$end) {
            $minDate = Order::query()->where('is_active', 1)->min('created_date');
            $rangeStart = $minDate ? Carbon::parse($minDate)->startOfMonth() : Carbon::now()->subMonths(11)->startOfMonth();
            $rangeEnd = Carbon::now()->endOfMonth();
        }

        $useMonthly = ($filter === 'monthly' || $filter === 'overall' || ($rangeStart && $rangeEnd && $rangeStart->diffInDays($rangeEnd) > 31));

        if ($useMonthly) {
            $cursor = $rangeStart->copy()->startOfMonth();
            $limit = $rangeEnd->copy()->startOfMonth();
            while ($cursor <= $limit) {
                $mStart = $cursor->copy()->startOfMonth();
                $mEnd = $cursor->copy()->endOfMonth();
                $labels[] = $cursor->format('M Y');
                $orders[] = Order::query()->where('is_active', 1)->whereBetween('created_date', [$mStart, $mEnd])->count();
                $salesVal = (float) $this->successfulOrdersQuery($mStart, $mEnd)->sum('total_amount');
                $refundVal = (float) Refund::query()->where('status', 'processed')
                    ->whereHas('order', function ($q) use ($mStart, $mEnd) {
                        $q->where('is_active', 1)->whereBetween('created_date', [$mStart, $mEnd]);
                    })->sum('amount');
                $sales[] = round($salesVal, 2);
                $revenue[] = round(max(0, $salesVal - $refundVal), 2);
                $cursor->addMonth();
                if (count($labels) > 24) break;
            }
        } else {
            $cursor = $rangeStart->copy()->startOfDay();
            $limit = $rangeEnd->copy()->startOfDay();
            while ($cursor <= $limit) {
                $dStart = $cursor->copy()->startOfDay();
                $dEnd = $cursor->copy()->endOfDay();
                $labels[] = $cursor->format('d M');
                $orders[] = Order::query()->where('is_active', 1)->whereBetween('created_date', [$dStart, $dEnd])->count();
                $salesVal = (float) $this->successfulOrdersQuery($dStart, $dEnd)->sum('total_amount');
                $refundVal = (float) Refund::query()->where('status', 'processed')
                    ->whereHas('order', function ($q) use ($dStart, $dEnd) {
                        $q->where('is_active', 1)->whereBetween('created_date', [$dStart, $dEnd]);
                    })->sum('amount');
                $sales[] = round($salesVal, 2);
                $revenue[] = round(max(0, $salesVal - $refundVal), 2);
                $cursor->addDay();
                if (count($labels) > 62) break;
            }
        }

        return [$labels, $sales, $revenue, $orders];
    }

    private function orderStatusDistribution($start, $end): array
    {
        $base = Order::query()->where('is_active', 1);
        $this->applyCreatedDateFilter($base, $start, $end);

        $latestStatusIds = DB::table('order_status')
            ->select(DB::raw('MAX(id) as id'))
            ->whereIn('order_id', (clone $base)->select('id'))
            ->groupBy('order_id');

        $counts = DB::table('order_status')
            ->whereIn('id', $latestStatusIds)
            ->select('order_status', DB::raw('COUNT(*) as total'))
            ->groupBy('order_status')
            ->orderByDesc('total')
            ->pluck('total', 'order_status')
            ->toArray();

        $totalWithStatus = array_sum($counts);
        $totalOrders = (clone $base)->count();
        $notStarted = $totalOrders - $totalWithStatus;
        if ($notStarted > 0) {
            $counts['not_started'] = $notStarted;
            arsort($counts);
        }

        return $counts;
    }

    private function productPerformance($start, $end, string $direction)
    {
        return OrderItem::query()
            ->select('order_items.product_id', DB::raw('SUM(order_items.quantity) as units_sold'), DB::raw('SUM(order_items.line_total) as revenue'))
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.is_active', 1)
            ->where('order_items.is_active', 1)
            ->when($start && $end, function ($q) use ($start, $end) {
                $q->whereBetween('orders.created_date', [$start, $end]);
            })
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('payments')
                    ->whereColumn('payments.order_id', 'orders.id')
                    ->whereIn('payments.status', self::PAID_PAYMENT_STATUSES);
            })
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('order_status')
                    ->whereColumn('order_status.order_id', 'orders.id')
                    ->whereIn('order_status.order_status', self::CANCELLED_ORDER_STATUSES);
            })
            ->groupBy('order_items.product_id')
            ->orderBy('units_sold', $direction)
            ->orderBy('revenue', $direction)
            ->limit(10)
            ->with(['product:id,product_name,product_image'])
            ->get();
    }
}
