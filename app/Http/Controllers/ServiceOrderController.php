<?php

namespace App\Http\Controllers;

use App\Models\ServiceOrder;
use App\Models\Customer;
use App\Models\Vehicle;
use App\Models\Inventory;
use App\Services\ServiceOrderService;
use App\Http\Requests\StoreServiceOrderRequest;
use App\Exceptions\InsufficientStockException;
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
            $query->where(function ($q) use ($search) {
                $q->whereHas('customer', function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                })
                ->orWhere('wo_number', 'like', "%{$search}%");
            });
        }

        $serviceOrders = $query->latest()->paginate(20);

        // Stats for header dashboard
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
            'inventory_id' => 'required|exists:inventories,id', // Corrected to inventories plural
            'quantity_used' => 'required|integer|min:1',
            'labor_cost' => 'nullable|numeric|min:0',
            'warranty_period_days' => 'nullable|integer|min:0',
        ]);

        $inventory = Inventory::findOrFail($validated['inventory_id']);

        try {
            $this->serviceOrderService->addPart(
                $serviceOrder,
                $inventory,
                $validated['quantity_used'],
                $validated['labor_cost'] ?? 0,
                (int)($validated['warranty_period_days'] ?? 0)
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
            ->with('success', 'Pekerjaan service dimulai!');
    }

    /**
     * Complete service
     */
    public function complete(ServiceOrder $serviceOrder, Request $request)
    {
        $validated = $request->validate([
            'solution_description' => 'required|string|min:5',
        ]);

        $this->serviceOrderService->completeService(
            $serviceOrder,
            $validated['solution_description']
        );

        return redirect()
            ->route('service-orders.show', $serviceOrder)
            ->with('success', 'Pekerjaan service selesai! Silakan lakukan pencatatan pembayaran.');
    }

    /**
     * Delete service order
     */
    public function destroy(ServiceOrder $serviceOrder)
    {
        $woNumber = $serviceOrder->wo_number;
        
        // Only allow delete if pending
        if ($serviceOrder->status !== 'pending') {
            return back()->with('error', 'Hanya WO dengan status pending yang dapat dihapus!');
        }

        $serviceOrder->delete();

        return redirect()
            ->route('service-orders.index')
            ->with('success', "WO {$woNumber} berhasil dihapus!");
    }

    /**
     * Submit customer rating & feedback
     */
    public function submitFeedback(ServiceOrder $serviceOrder, Request $request)
    {
        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'customer_feedback' => 'nullable|string|max:1000',
        ]);

        try {
            $serviceOrder->submitFeedback(
                (int)$validated['rating'],
                $validated['customer_feedback'] ?? null
            );

            return redirect()
                ->route('service-orders.show', $serviceOrder)
                ->with('success', 'Umpan balik pelanggan berhasil disimpan!');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
