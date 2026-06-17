<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\StockMovement;

class InventoryService
{
    public function __construct(
        protected AuditTrailService $auditService
    ) {}

    /**
     * Add new inventory item
     */
    public function createInventoryItem(array $data): Inventory
    {
        $inventory = Inventory::create([
            'part_name' => $data['part_name'],
            'description' => $data['description'] ?? null,
            'quantity' => $data['initial_quantity'] ?? 0,
            'min_stock' => $data['min_stock'] ?? 5,
            'unit_price' => $data['unit_price'],
        ]);

        // Log initial stock movement if quantity > 0
        if ($inventory->quantity > 0) {
            StockMovement::create([
                'inventory_id' => $inventory->id,
                'type' => 'in',
                'quantity' => $inventory->quantity,
                'unit_price' => $inventory->unit_price,
                'user_id' => auth()->id(),
                'notes' => 'Stok awal barang',
            ]);
        }

        $this->auditService->log(
            $inventory,
            'CREATE',
            oldValues: null,
            newValues: $inventory->only(['part_name', 'description', 'quantity', 'min_stock', 'unit_price'])
        );

        return $inventory;
    }

    /**
     * Deduct stock (used in WO)
     */
    public function deductStock(
        Inventory $inventory,
        int $quantity,
        int $serviceOrderId = null,
        string $reason = 'used in work order'
    ) {
        $oldValues = $inventory->only(['quantity']);

        // Decrement stock (will throw InsufficientStockException if not enough)
        $inventory->decrementStock($quantity);

        // Log movement
        StockMovement::create([
            'inventory_id' => $inventory->id,
            'type' => 'out',
            'quantity' => -$quantity, // Negative for deduct
            'unit_price' => $inventory->unit_price,
            'service_order_id' => $serviceOrderId,
            'user_id' => auth()->id(),
            'notes' => $reason,
        ]);

        // Log update in AuditTrail
        $this->auditService->log(
            $inventory,
            'UPDATE',
            oldValues: $oldValues,
            newValues: $inventory->only(['quantity'])
        );
    }

    /**
     * Restock (add inventory)
     */
    public function restockInventory(
        Inventory $inventory,
        int $quantity,
        float $unitPrice = null
    ) {
        $oldValues = $inventory->only(['quantity', 'unit_price']);

        // Increment stock
        $inventory->incrementStock($quantity);

        // Update unit price if provided
        if ($unitPrice !== null) {
            $inventory->unit_price = $unitPrice;
            $inventory->save();
        }

        // Log movement
        StockMovement::create([
            'inventory_id' => $inventory->id,
            'type' => 'in',
            'quantity' => $quantity,
            'unit_price' => $unitPrice ?? $inventory->unit_price,
            'user_id' => auth()->id(),
            'notes' => 'Restock barang',
        ]);

        // Log update in AuditTrail
        $this->auditService->log(
            $inventory,
            'UPDATE',
            oldValues: $oldValues,
            newValues: $inventory->only(['quantity', 'unit_price'])
        );
    }

    /**
     * Delete inventory item
     */
    public function deleteInventoryItem(Inventory $inventory): bool
    {
        $oldValues = $inventory->only(['part_name', 'quantity', 'unit_price']);
        $inventory->delete();

        $this->auditService->log(
            $inventory,
            'DELETE',
            oldValues: $oldValues,
            newValues: null
        );

        return true;
    }

    /**
     * Get low stock items
     */
    public function getLowStockItems()
    {
        return Inventory::lowStock()
            ->with('stockMovements')
            ->get();
    }

    /**
     * Get inventory value report
     */
    public function getInventoryValuation()
    {
        return Inventory::all()
            ->map(function ($item) {
                return [
                    'part_name' => $item->part_name,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'total_value' => $item->total_value,
                    'status' => $item->is_low_stock ? 'Low Stock' : 'OK',
                ];
            });
    }

    /**
     * Stock movements history for a specific part
     */
    public function getStockMovements(Inventory $inventory)
    {
        return $inventory->stockMovements()
            ->with('user')
            ->latest()
            ->paginate(50);
    }
}
