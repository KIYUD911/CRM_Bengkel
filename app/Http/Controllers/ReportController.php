<?php

namespace App\Http\Controllers;

use App\Models\ServiceOrder;
use App\Models\Inventory;
use App\Models\Customer;
use App\Models\ServiceOrderItem;
use App\Services\ServiceOrderService;
use App\Services\InventoryService;
use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __construct(
        protected ServiceOrderService $serviceOrderService,
        protected InventoryService $inventoryService,
        protected ExportService $exportService
    ) {}

    /**
     * Dashboard analytics
     */
    public function dashboard()
    {
        $now = now();
        $startOfMonth = $now->copy()->startOfMonth();
        $startOfYear = $now->copy()->startOfYear();

        $stats = [
            // Orders
            'total_orders_month' => ServiceOrder::completed()
                ->whereBetween('completed_at', [$startOfMonth, $now])
                ->count(),
            'orders_completed_today' => ServiceOrder::completed()
                ->whereDate('completed_at', today())
                ->count(),

            // Revenue
            'revenue_month' => ServiceOrder::completed()
                ->whereBetween('completed_at', [$startOfMonth, $now])
                ->sum('total_cost'),
            'revenue_today' => ServiceOrder::completed()
                ->whereDate('completed_at', today())
                ->sum('total_cost'),
            'revenue_year' => ServiceOrder::completed()
                ->whereBetween('completed_at', [$startOfYear, $now])
                ->sum('total_cost'),

            // Collections
            'collected_month' => ServiceOrder::completed()
                ->whereBetween('completed_at', [$startOfMonth, $now])
                ->sum('amount_paid'),
            'outstanding' => ServiceOrder::where('amount_paid', '<', DB::raw('total_cost'))
                ->sum(DB::raw('total_cost - amount_paid')),

            // Inventory
            'total_inventory_value' => Inventory::all()->sum(fn($i) => $i->total_value),
            'low_stock_items' => Inventory::lowStock()->count(),

            // Customers
            'total_customers' => Customer::count(),
            'vip_customers' => Customer::vip()->count(),
        ];

        // Charts data
        $revenueChart = $this->getRevenueChart(30); // Last 30 days
        $topCustomers = $this->getTopCustomers(10);
        $topParts = $this->getTopParts(10);

        return view('reports.dashboard', compact('stats', 'revenueChart', 'topCustomers', 'topParts'));
    }

    /**
     * Revenue report list
     */
    public function revenue(Request $request)
    {
        $startDate = $request->query('start_date', now()->subMonth()->format('Y-m-d'));
        $endDate = $request->query('end_date', now()->format('Y-m-d'));

        $data = $this->serviceOrderService->getRevenueReport(
            \Carbon\Carbon::parse($startDate)->startOfDay(),
            \Carbon\Carbon::parse($endDate)->endOfDay()
        );

        $summary = [
            'total_orders' => count($data),
            'total_revenue' => collect($data)->sum('total_cost'),
            'total_collected' => collect($data)->sum('amount_paid'),
            'total_outstanding' => collect($data)->sum('balance'),
        ];

        return view('reports.revenue', compact('data', 'summary', 'startDate', 'endDate'));
    }

    /**
     * Inventory valuation report
     */
    public function inventory()
    {
        $inventory = $this->inventoryService->getInventoryValuation();

        $summary = [
            'total_items' => count($inventory),
            'total_value' => collect($inventory)->sum('total_value'),
            'low_stock_count' => collect($inventory)->where('status', 'Low Stock')->count(),
        ];

        return view('reports.inventory', compact('inventory', 'summary'));
    }

    /**
     * Export revenue report to native CSV format
     */
    public function exportRevenue(Request $request)
    {
        $startDate = $request->query('start_date', now()->subMonth()->format('Y-m-d'));
        $endDate = $request->query('end_date', now()->format('Y-m-d'));

        $data = $this->serviceOrderService->getRevenueReport(
            \Carbon\Carbon::parse($startDate)->startOfDay(),
            \Carbon\Carbon::parse($endDate)->endOfDay()
        );

        // Convert collection data to simple array for CSV
        $exportData = collect($data)->map(function ($item) {
            return [
                'No. WO' => $item['wo_number'],
                'Customer' => $item['customer'],
                'Total Biaya' => $item['total_cost'],
                'Jumlah Bayar' => $item['amount_paid'],
                'Sisa Tagihan' => $item['balance'],
                'Tanggal Selesai' => $item['completed_at'],
            ];
        })->toArray();

        return $this->exportService->exportToExcel('revenue_report', $exportData);
    }

    // Helper methods for analytics charts
    private function getRevenueChart($days = 30)
    {
        $startDate = now()->subDays($days)->startOfDay();

        return ServiceOrder::completed()
            ->where('completed_at', '>=', $startDate)
            ->selectRaw('DATE(completed_at) as date, SUM(total_cost) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => $item->date,
                    'revenue' => (float)$item->revenue,
                ];
            })
            ->toArray();
    }

    private function getTopCustomers($limit = 10)
    {
        return Customer::with('serviceOrders')
            ->orderBy('total_spent', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($customer) {
                return [
                    'name' => $customer->name,
                    'total_spent' => (float)$customer->total_spent,
                    'order_count' => $customer->total_orders,
                ];
            })
            ->toArray();
    }

    private function getTopParts($limit = 10)
    {
        return ServiceOrderItem::selectRaw('inventory_id, SUM(quantity_used) as total_used, COUNT(*) as times_used')
            ->with('inventory')
            ->groupBy('inventory_id')
            ->orderByRaw('SUM(quantity_used) DESC')
            ->limit($limit)
            ->get()
            ->map(function ($item) {
                return [
                    'part_name' => $item->inventory?->part_name ?? 'Item Dihapus',
                    'times_used' => $item->times_used,
                    'total_quantity' => (int)$item->total_used,
                ];
            })
            ->toArray();
    }
}
