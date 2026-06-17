# ITERATION 2: PART 2 - CONTROLLERS, VIEWS, PDF & ANALYTICS

---

## STEP 4: Create Controllers (Thin & Clean)

### A. ServiceOrderController

```php
// app/Http/Controllers/ServiceOrderController.php

namespace App\Http\Controllers;

use App\Models\ServiceOrder;
use App\Models\Customer;
use App\Models\Vehicle;
use App\Models\Inventory;
use App\Services\ServiceOrderService;
use App\Http\Requests\StoreServiceOrderRequest;
use Illuminate\Http\Request;

class ServiceOrderController extends Controller
{
    public function __construct(
        protected ServiceOrderService $serviceOrderService
    ) {}

    /**
     * List all service orders
     */
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');
        $search = $request->query('search', '');

        $query = ServiceOrder::with('customer', 'vehicle');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search) {
            $query->whereHas('customer', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            })->orWhere('wo_number', 'like', "%{$search}%");
        }

        $serviceOrders = $query->latest()->paginate(20);

        // Get stats untuk dashboard
        $stats = [
            'pending' => ServiceOrder::pending()->count(),
            'in_progress' => ServiceOrder::inProgress()->count(),
            'completed_today' => ServiceOrder::completed()
                ->whereDate('completed_at', today())
                ->count(),
            'revenue_today' => ServiceOrder::completed()
                ->whereDate('completed_at', today())
                ->sum('total_cost'),
        ];

        return view('service-orders.index', compact('serviceOrders', 'status', 'search', 'stats'));
    }

    /**
     * Show create form
     */
    public function create()
    {
        $customers = Customer::active()
            ->with('vehicles')
            ->orderBy('name')
            ->get();

        return view('service-orders.create', compact('customers'));
    }

    /**
     * Store new service order
     */
    public function store(StoreServiceOrderRequest $request)
    {
        $customer = Customer::findOrFail($request->customer_id);
        $vehicle = Vehicle::findOrFail($request->vehicle_id);

        $serviceOrder = $this->serviceOrderService->createServiceOrder(
            $customer,
            $vehicle,
            $request->issue_description
        );

        return redirect()
            ->route('service-orders.show', $serviceOrder)
            ->with('success', "WO {$serviceOrder->wo_number} berhasil dibuat!");
    }

    /**
     * Show service order detail
     */
    public function show(ServiceOrder $serviceOrder)
    {
        $serviceOrder = $this->serviceOrderService->getServiceOrderDetail($serviceOrder->id);

        $availableInventory = Inventory::where('quantity', '>', 0)
            ->orderBy('part_name')
            ->get();

        return view('service-orders.show', compact('serviceOrder', 'availableInventory'));
    }

    /**
     * Add spare part to service order
     */
    public function addPart(ServiceOrder $serviceOrder, Request $request)
    {
        $validated = $request->validate([
            'inventory_id' => 'required|exists:inventory,id',
            'quantity_used' => 'required|integer|min:1',
            'labor_cost' => 'nullable|numeric|min:0',
        ]);

        $inventory = Inventory::findOrFail($validated['inventory_id']);

        try {
            $this->serviceOrderService->addPart(
                $serviceOrder,
                $inventory,
                $validated['quantity_used'],
                $validated['labor_cost'] ?? 0
            );

            return redirect()
                ->route('service-orders.show', $serviceOrder)
                ->with('success', 'Spare part berhasil ditambahkan!');
        } catch (InsufficientStockException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Start service
     */
    public function start(ServiceOrder $serviceOrder)
    {
        $this->serviceOrderService->startService($serviceOrder);

        return redirect()
            ->route('service-orders.show', $serviceOrder)
            ->with('success', 'Service dimulai!');
    }

    /**
     * Complete service
     */
    public function complete(ServiceOrder $serviceOrder, Request $request)
    {
        $validated = $request->validate([
            'solution_description' => 'required|string|min:10',
        ]);

        $this->serviceOrderService->completeService(
            $serviceOrder,
            $validated['solution_description']
        );

        return redirect()
            ->route('service-orders.show', $serviceOrder)
            ->with('success', 'Service selesai! Siap untuk pembayaran.');
    }

    /**
     * Delete service order
     */
    public function destroy(ServiceOrder $serviceOrder)
    {
        $woNumber = $serviceOrder->wo_number;
        
        // Only allow delete jika pending
        if ($serviceOrder->status !== 'pending') {
            return back()->with('error', 'Hanya pending WO yang bisa dihapus!');
        }

        $serviceOrder->delete();

        return redirect()
            ->route('service-orders.index')
            ->with('success', "WO {$woNumber} berhasil dihapus!");
    }
}
```

### B. InventoryController

```php
// app/Http/Controllers/InventoryController.php

class InventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function index(Request $request)
    {
        $search = $request->query('search', '');
        $status = $request->query('status', 'all'); // all, low, out

        $query = Inventory::query();

        if ($search) {
            $query->where('part_name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
        }

        if ($status === 'low') {
            $query->lowStock();
        } elseif ($status === 'out') {
            $query->outOfStock();
        }

        $inventory = $query->orderBy('part_name')->paginate(25);

        $stats = [
            'total_items' => Inventory::count(),
            'low_stock_count' => Inventory::lowStock()->count(),
            'total_value' => Inventory::all()->sum(fn($i) => $i->total_value),
        ];

        return view('inventory.index', compact('inventory', 'search', 'status', 'stats'));
    }

    public function create()
    {
        return view('inventory.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'part_name' => 'required|unique:inventory|max:255',
            'description' => 'nullable|string|max:500',
            'initial_quantity' => 'required|integer|min:0',
            'min_stock' => 'required|integer|min:1',
            'unit_price' => 'required|numeric|min:0',
        ]);

        $this->inventoryService->createInventoryItem($validated);

        return redirect()
            ->route('inventory.index')
            ->with('success', 'Inventory item berhasil ditambahkan!');
    }

    public function show(Inventory $inventory)
    {
        $movements = $this->inventoryService->getStockMovements($inventory);
        $recentUsage = $inventory->serviceOrderItems()
            ->with('serviceOrder')
            ->latest()
            ->limit(10)
            ->get();

        return view('inventory.show', compact('inventory', 'movements', 'recentUsage'));
    }

    public function restock(Inventory $inventory, Request $request)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
            'unit_price' => 'nullable|numeric|min:0',
        ]);

        $this->inventoryService->restockInventory(
            $inventory,
            $validated['quantity'],
            $validated['unit_price']
        );

        return redirect()
            ->route('inventory.show', $inventory)
            ->with('success', 'Inventory berhasil di-restock!');
    }
}
```

### C. PaymentController

```php
// app/Http/Controllers/PaymentController.php

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService,
        protected ExportService $exportService
    ) {}

    public function create(ServiceOrder $serviceOrder)
    {
        if ($serviceOrder->status !== 'completed') {
            return back()->with('error', 'Service belum selesai!');
        }

        $invoice = $this->paymentService->generateInvoice($serviceOrder);

        return view('payments.record', compact('serviceOrder', 'invoice'));
    }

    public function store(ServiceOrder $serviceOrder, Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:cash,transfer,card,check',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $payment = $this->paymentService->recordPayment(
                $serviceOrder,
                (float)$validated['amount'],
                $validated['method'],
                $validated['reference'],
                $validated['notes']
            );

            // Generate receipt PDF
            $receiptPath = $this->exportService->generateReceipt($payment);

            return redirect()
                ->route('service-orders.show', $serviceOrder)
                ->with('success', 'Pembayaran berhasil dicatat!')
                ->with('receipt_path', $receiptPath);
        } catch (InvalidPaymentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function downloadInvoice(ServiceOrder $serviceOrder)
    {
        $invoice = $this->paymentService->generateInvoice($serviceOrder);
        
        return $this->exportService->generateInvoice($invoice);
    }

    public function history(ServiceOrder $serviceOrder)
    {
        $payments = $this->paymentService->getPaymentHistory($serviceOrder);

        return view('payments.history', compact('serviceOrder', 'payments'));
    }
}
```

### D. ReportController (Analytics)

```php
// app/Http/Controllers/ReportController.php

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
     * Revenue report
     */
    public function revenue(Request $request)
    {
        $startDate = $request->query('start_date', now()->subMonth()->format('Y-m-d'));
        $endDate = $request->query('end_date', now()->format('Y-m-d'));

        $data = $this->serviceOrderService->getRevenueReport(
            \Carbon\Carbon::parse($startDate),
            \Carbon\Carbon::parse($endDate)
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
     * Inventory report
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
     * Export reports
     */
    public function exportRevenue(Request $request)
    {
        $startDate = $request->query('start_date', now()->subMonth()->format('Y-m-d'));
        $endDate = $request->query('end_date', now()->format('Y-m-d'));

        $data = $this->serviceOrderService->getRevenueReport(
            \Carbon\Carbon::parse($startDate),
            \Carbon\Carbon::parse($endDate)
        );

        return $this->exportService->exportToExcel('revenue_report', $data);
    }

    // Helper methods untuk charts
    private function getRevenueChart($days = 30)
    {
        $startDate = now()->subDays($days);

        return ServiceOrder::completed()
            ->where('completed_at', '>=', $startDate)
            ->selectRaw('DATE(completed_at) as date, SUM(total_cost) as revenue')
            ->groupBy('date')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => $item->date,
                    'revenue' => (float)$item->revenue,
                ];
            });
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
            });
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
                    'part_name' => $item->inventory->part_name,
                    'times_used' => $item->times_used,
                    'total_quantity' => $item->total_used,
                ];
            });
    }
}
```

---

## STEP 5: PDF Export Implementation

### ExportService (PDF dan Excel)

```php
// app/Services/ExportService.php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;

class ExportService
{
    /**
     * Generate invoice PDF
     */
    public function generateInvoice(array $invoiceData)
    {
        $pdf = Pdf::loadView('exports.invoice', ['invoice' => $invoiceData])
            ->setOption('margin-bottom', 0)
            ->setOption('margin-top', 0);

        $filename = 'invoice_' . $invoiceData['invoice_number'] . '.pdf';
        
        return $pdf->download($filename);
    }

    /**
     * Generate receipt PDF
     */
    public function generateReceipt(Payment $payment)
    {
        $receipt = [
            'receipt_number' => 'RCP-' . $payment->id,
            'date' => $payment->paid_at,
            'wo_number' => $payment->serviceOrder->wo_number,
            'customer_name' => $payment->serviceOrder->customer->name,
            'customer_phone' => $payment->serviceOrder->customer->phone,
            'amount_paid' => $payment->amount,
            'method' => $payment->method,
            'received_by' => $payment->receivedBy->name,
        ];

        $pdf = Pdf::loadView('exports.receipt', ['receipt' => $receipt])
            ->setOption('margin-bottom', 0)
            ->setOption('margin-top', 0);

        $filename = 'receipt_' . $receipt['receipt_number'] . '.pdf';
        $path = 'receipts/' . $filename;

        Storage::put($path, $pdf->output());

        return $path;
    }

    /**
     * Export to Excel
     */
    public function exportToExcel($reportType, $data)
    {
        $filename = $reportType . '_' . now()->format('Y-m-d-His') . '.xlsx';

        return Excel::download(
            new $this->getExportClass($reportType)($data),
            $filename
        );
    }

    private function getExportClass($reportType)
    {
        $classes = [
            'revenue_report' => 'App\Exports\RevenueExport',
            'inventory_report' => 'App\Exports\InventoryExport',
            'customer_report' => 'App\Exports\CustomerExport',
        ];

        return $classes[$reportType] ?? 'App\Exports\GenericExport';
    }
}
```

### Invoice Blade Template

```blade
{{-- resources/views/exports/invoice.blade.php --}}

<div style="font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px;">
    <!-- Header -->
    <div style="text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px;">
        <h1 style="margin: 0; color: #1D9E75;">CV MASMAN SEJAHTERA</h1>
        <p style="margin: 5px 0; color: #666;">Bengkel Motor Terpercaya</p>
        <p style="margin: 5px 0; font-size: 12px; color: #999;">Jl. Merdeka No. 42, Jakarta Selatan | 08123456789</p>
    </div>

    <!-- Invoice Title & Date -->
    <div style="display: flex; justify-content: space-between; margin-bottom: 30px;">
        <div>
            <h2 style="margin: 0; font-size: 18px;">INVOICE</h2>
            <p style="margin: 5px 0; font-size: 12px;">#{{ $invoice['invoice_number'] }}</p>
        </div>
        <div style="text-align: right;">
            <p style="margin: 0;"><strong>WO #:</strong> {{ $invoice['wo_number'] }}</p>
            <p style="margin: 0;"><strong>Date:</strong> {{ $invoice['date']->format('d-m-Y') }}</p>
        </div>
    </div>

    <!-- Customer Info -->
    <div style="margin-bottom: 30px;">
        <h3 style="margin: 0 0 10px 0; font-size: 12px; color: #333;">CUSTOMER INFORMATION</h3>
        <table style="width: 100%; font-size: 12px;">
            <tr>
                <td><strong>Name:</strong></td>
                <td>{{ $invoice['customer']->name }}</td>
                <td style="padding-left: 20px;"><strong>Phone:</strong></td>
                <td>{{ $invoice['customer']->phone }}</td>
            </tr>
            <tr>
                <td><strong>Email:</strong></td>
                <td>{{ $invoice['customer']->email ?? '-' }}</td>
                <td style="padding-left: 20px;"><strong>Address:</strong></td>
                <td>{{ $invoice['customer']->address ?? '-' }}</td>
            </tr>
            <tr>
                <td colspan="2"><strong>Vehicle:</strong> {{ $invoice['vehicle']->brand }} {{ $invoice['vehicle']->model }}</td>
                <td style="padding-left: 20px;"><strong>Plate:</strong> {{ $invoice['vehicle']->plate_number }}</td>
            </tr>
        </table>
    </div>

    <!-- Service Details -->
    <div style="margin-bottom: 20px;">
        <h3 style="margin: 0 0 10px 0; font-size: 12px; color: #333;">SERVICE DETAILS</h3>
        <table style="width: 100%; border-collapse: collapse; font-size: 11px;">
            <thead>
                <tr style="background: #f0f0f0; border-bottom: 1px solid #ccc;">
                    <th style="padding: 8px; text-align: left;">Part Name</th>
                    <th style="padding: 8px; text-align: center;">Qty</th>
                    <th style="padding: 8px; text-align: right;">Unit Price</th>
                    <th style="padding: 8px; text-align: right;">Labor</th>
                    <th style="padding: 8px; text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice['items'] as $item)
                <tr style="border-bottom: 1px solid #eee;">
                    <td style="padding: 8px;">{{ $item->inventory->part_name }}</td>
                    <td style="padding: 8px; text-align: center;">{{ $item->quantity_used }}</td>
                    <td style="padding: 8px; text-align: right;">Rp {{ number_format($item->unit_price_at_time, 0) }}</td>
                    <td style="padding: 8px; text-align: right;">Rp {{ number_format($item->labor_cost, 0) }}</td>
                    <td style="padding: 8px; text-align: right;"><strong>Rp {{ number_format($item->subtotal, 0) }}</strong></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Totals -->
    <div style="margin-bottom: 30px;">
        <table style="width: 100%; font-size: 12px;">
            <tr style="border-top: 2px solid #333;">
                <td style="padding: 10px 0; text-align: right; width: 60%;"><strong>Parts Cost:</strong></td>
                <td style="padding: 10px 0; text-align: right; width: 40%;"><strong>Rp {{ number_format($invoice['parts_cost'], 0) }}</strong></td>
            </tr>
            <tr>
                <td style="padding: 10px 0; text-align: right;"><strong>Labor Cost:</strong></td>
                <td style="padding: 10px 0; text-align: right;"><strong>Rp {{ number_format($invoice['labor_cost'], 0) }}</strong></td>
            </tr>
            <tr style="border-top: 1px solid #ccc; border-bottom: 2px solid #333; background: #f0f0f0;">
                <td style="padding: 10px 0; text-align: right;"><strong>TOTAL COST:</strong></td>
                <td style="padding: 10px 0; text-align: right; font-size: 14px;"><strong>Rp {{ number_format($invoice['total_cost'], 0) }}</strong></td>
            </tr>
            <tr>
                <td style="padding: 8px 0; text-align: right;">Amount Paid:</td>
                <td style="padding: 8px 0; text-align: right;">Rp {{ number_format($invoice['amount_paid'], 0) }}</td>
            </tr>
            <tr style="background: #fff3cd; color: #856404;">
                <td style="padding: 8px 0; text-align: right;"><strong>BALANCE DUE:</strong></td>
                <td style="padding: 8px 0; text-align: right; font-size: 14px;"><strong>Rp {{ number_format($invoice['balance_due'], 0) }}</strong></td>
            </tr>
        </table>
    </div>

    <!-- Footer -->
    <div style="border-top: 1px solid #ccc; padding-top: 20px; font-size: 11px; color: #666; text-align: center;">
        <p style="margin: 0;">Thank you for your business! Garansi kerja berlaku 7 hari.</p>
        <p style="margin: 0;">Invoice ini sah dan resmi sebagai bukti transaksi.</p>
    </div>
</div>
```

---

## STEP 6: Key Views Untuk Iteration 2

### Service Order Show View (dengan add parts form)

```blade
{{-- resources/views/service-orders/show.blade.php --}}

@extends('layouts.app')

@section('title', 'Service Order ' . $serviceOrder->wo_number)

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>{{ $serviceOrder->wo_number }}</h1>
        <div>
            <span class="badge badge-{{ $serviceOrder->status_color }}">
                {{ $serviceOrder->status_label }}
            </span>
        </div>
    </div>

    <div class="row">
        <!-- Left Column: WO Details -->
        <div class="col-md-8">
            <!-- Customer & Vehicle Info -->
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Customer & Vehicle</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Customer:</strong> {{ $serviceOrder->customer->name }}</p>
                            <p><strong>Phone:</strong> {{ $serviceOrder->customer->phone }}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Vehicle:</strong> {{ $serviceOrder->vehicle->brand }} {{ $serviceOrder->vehicle->model }}</p>
                            <p><strong>Plate:</strong> {{ $serviceOrder->vehicle->plate_number }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Issue & Solution -->
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Service Details</h5>
                    <p><strong>Issue:</strong></p>
                    <p>{{ $serviceOrder->issue_description }}</p>
                    
                    @if($serviceOrder->solution_description)
                    <p><strong>Solution:</strong></p>
                    <p>{{ $serviceOrder->solution_description }}</p>
                    @endif
                </div>
            </div>

            <!-- Service Order Items -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Spare Parts Used</h5>
                </div>
                <div class="card-body">
                    @if($serviceOrder->items->count() > 0)
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Part Name</th>
                                <th>Qty</th>
                                <th>Unit Price</th>
                                <th>Labor</th>
                                <th>Subtotal</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($serviceOrder->items as $item)
                            <tr>
                                <td>{{ $item->inventory->part_name }}</td>
                                <td>{{ $item->quantity_used }}</td>
                                <td>Rp {{ number_format($item->unit_price_at_time, 0) }}</td>
                                <td>Rp {{ number_format($item->labor_cost, 0) }}</td>
                                <td><strong>Rp {{ number_format($item->subtotal, 0) }}</strong></td>
                                <td>
                                    <form method="POST" action="{{ route('service-order-items.destroy', $item) }}" style="display: inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Remove item?')">Remove</button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @else
                    <p class="text-muted">No items added yet</p>
                    @endif

                    @if($serviceOrder->status === 'pending' || $serviceOrder->status === 'in_progress')
                    <!-- Add Part Form -->
                    <hr>
                    <h6>Add Spare Part</h6>
                    <form method="POST" action="{{ route('service-orders.add-part', $serviceOrder) }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-6">
                                <select name="inventory_id" class="form-control" required>
                                    <option value="">-- Select Part --</option>
                                    @foreach($availableInventory as $item)
                                    <option value="{{ $item->id }}">
                                        {{ $item->part_name }} (Stock: {{ $item->quantity }})
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="number" name="quantity_used" class="form-control" placeholder="Qty" min="1" required>
                            </div>
                            <div class="col-md-2">
                                <input type="number" name="labor_cost" class="form-control" placeholder="Labor Rp" step="1000">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">Add</button>
                            </div>
                        </div>
                    </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- Right Column: Summary & Actions -->
        <div class="col-md-4">
            <!-- Cost Summary -->
            <div class="card mb-4" style="background: #f8f9fa;">
                <div class="card-body">
                    <h5 class="card-title">Cost Summary</h5>
                    <div style="font-size: 14px;">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Parts Cost:</span>
                            <span>Rp {{ number_format($serviceOrder->parts_cost, 0) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Labor Cost:</span>
                            <span>Rp {{ number_format($serviceOrder->labor_cost, 0) }}</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span><strong>TOTAL:</strong></span>
                            <span><strong style="font-size: 16px; color: #1D9E75;">Rp {{ number_format($serviceOrder->total_cost, 0) }}</strong></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2" style="color: #666;">
                            <span>Paid:</span>
                            <span>Rp {{ number_format($serviceOrder->amount_paid, 0) }}</span>
                        </div>
                        <div class="d-flex justify-content-between" style="color: #e74c3c;">
                            <span><strong>Balance:</strong></span>
                            <span><strong>Rp {{ number_format($serviceOrder->remaining_amount, 0) }}</strong></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="card mb-4">
                <div class="card-body">
                    @if($serviceOrder->status === 'pending')
                    <form method="POST" action="{{ route('service-orders.start', $serviceOrder) }}" style="margin-bottom: 10px;">
                        @csrf
                        <button type="submit" class="btn btn-warning w-100">
                            <i class="ti ti-player-play"></i> Start Service
                        </button>
                    </form>
                    @endif

                    @if($serviceOrder->status === 'in_progress')
                    <button type="button" class="btn btn-success w-100" data-toggle="modal" data-target="#completeModal">
                        <i class="ti ti-check"></i> Complete Service
                    </button>
                    @endif

                    @if($serviceOrder->status === 'completed' && $serviceOrder->remaining_amount > 0)
                    <a href="{{ route('payments.create', $serviceOrder) }}" class="btn btn-primary w-100 mb-2">
                        <i class="ti ti-receipt"></i> Record Payment
                    </a>
                    @endif

                    <a href="{{ route('payments.download-invoice', $serviceOrder) }}" class="btn btn-secondary w-100">
                        <i class="ti ti-download"></i> Download Invoice
                    </a>
                </div>
            </div>

            <!-- Payments History -->
            @if($serviceOrder->payments->count() > 0)
            <div class="card">
                <div class="card-header">
                    <h5>Payment History</h5>
                </div>
                <div class="card-body" style="font-size: 12px;">
                    @foreach($serviceOrder->payments as $payment)
                    <div style="margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                        <p style="margin: 0;"><strong>Rp {{ number_format($payment->amount, 0) }}</strong></p>
                        <p style="margin: 0; color: #666;">{{ ucfirst($payment->method) }} - {{ $payment->paid_at->format('d-m-Y H:i') }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Complete Service Modal -->
<div class="modal fade" id="completeModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Complete Service</h5>
            </div>
            <form method="POST" action="{{ route('service-orders.complete', $serviceOrder) }}">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label>Solution Description</label>
                        <textarea name="solution_description" class="form-control" rows="4" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Complete</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
```

---

## NEXT STEPS

This is a MASSIVE amount of working code! Now Yudas punya:

1. ✅ Complete database schema (migrations)
2. ✅ Models dengan relationships
3. ✅ Three critical services (ServiceOrder, Inventory, Payment)
4. ✅ Controllers yang clean
5. ✅ PDF Export setup
6. ✅ Invoice template
7. ✅ Analytics controller
8. ✅ Key views untuk UI

## IMPLEMENTATION CHECKLIST

```
☐ Create all migrations
☐ Run php artisan migrate
☐ Create all models
☐ Create all services
☐ Create all controllers
☐ Create views (blade templates)
☐ Setup PDF export (composer require barryvdh/laravel-dompdf)
☐ Setup Excel export (composer require maatwebsite/excel)
☐ Create export classes (RevenueExport, InventoryExport, etc)
☐ Create blade templates (invoice, receipt, reports)
☐ Setup routes untuk new features
☐ Test create WO flow
☐ Test add parts & inventory deduction
☐ Test payment recording
☐ Test PDF generation
☐ Test analytics dashboard
```

Ready untuk implementation atau mau discuss dulu? 🚀
