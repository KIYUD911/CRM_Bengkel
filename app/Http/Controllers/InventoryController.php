<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * List all inventory items
     */
    public function index(Request $request)
    {
        $search = $request->query('search', '');
        $status = $request->query('status', 'all'); // all, low, out

        $query = Inventory::query();

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('part_name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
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

    /**
     * Show create view
     */
    public function create()
    {
        return view('inventory.create');
    }

    /**
     * Store new inventory item
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'part_name' => 'required|unique:inventories,part_name|max:255', // Corrected to inventories
            'description' => 'nullable|string|max:500',
            'initial_quantity' => 'required|integer|min:0',
            'min_stock' => 'required|integer|min:1',
            'unit_price' => 'required|numeric|min:0',
        ]);

        $this->inventoryService->createInventoryItem($validated);

        return redirect()
            ->route('inventory.index')
            ->with('success', 'Spare part baru berhasil ditambahkan!');
    }

    /**
     * Show inventory item detail with movements log
     */
    public function show(Inventory $inventory)
    {
        $movements = $this->inventoryService->getStockMovements($inventory);
        
        $recentUsage = $inventory->serviceOrderItems()
            ->with('serviceOrder.customer', 'serviceOrder.vehicle')
            ->latest()
            ->limit(10)
            ->get();

        return view('inventory.show', compact('inventory', 'movements', 'recentUsage'));
    }

    /**
     * Restock inventory item
     */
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
            ->with('success', 'Persediaan barang berhasil di-restock!');
    }
}
