<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Vehicle;
use App\Models\ServiceOrder;
use App\Models\Inventory;
use App\Models\ServiceOrderItem;
use App\Exceptions\InsufficientStockException;
use Illuminate\Support\Facades\DB;

class ServiceOrderService
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected AuditTrailService $auditService
    ) {}

    /**
     * Create new service order (Work Order)
     */
    public function createServiceOrder(
        Customer $customer,
        Vehicle $vehicle,
        string $issueDescription
    ): ServiceOrder {
        return DB::transaction(function () use ($customer, $vehicle, $issueDescription) {
            $woNumber = $this->generateWONumber();

            $serviceOrder = ServiceOrder::create([
                'wo_number' => $woNumber,
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'created_by' => auth()->id() ?? 1, // Fallback to 1 for testing
                'issue_description' => $issueDescription,
                'status' => 'pending',
                'labor_cost' => 0,
                'parts_cost' => 0,
                'total_cost' => 0,
                'amount_paid' => 0,
            ]);

            $this->auditService->log($serviceOrder, 'CREATE', null, [
                'wo_number' => $woNumber,
                'customer' => $customer->name,
                'vehicle' => $vehicle->brand . ' ' . $vehicle->model,
            ]);

            return $serviceOrder;
        });
    }

    /**
     * Add spare part to work order
     */
     public function addPart(
         ServiceOrder $serviceOrder,
         Inventory $inventory,
         int $quantity,
         float $laborCost = 0,
         int $warrantyPeriodDays = 0
     ): ServiceOrderItem {
         return DB::transaction(function () use ($serviceOrder, $inventory, $quantity, $laborCost, $warrantyPeriodDays) {
             // Check stock availability
             if ($inventory->quantity < $quantity) {
                 throw new InsufficientStockException(
                     "{$inventory->part_name} stock tidak cukup. Tersedia: {$inventory->quantity}, Dibutuhkan: {$quantity}"
                 );
             }
 
             // Capture old WO cost states
             $oldValues = $serviceOrder->only(['parts_cost', 'labor_cost', 'total_cost']);
 
             // Calculate expiry date if period days > 0
             $expiryDate = $warrantyPeriodDays > 0 ? now()->addDays($warrantyPeriodDays)->toDateString() : null;
 
             // Create service order item
             $item = $serviceOrder->items()->create([
                 'inventory_id' => $inventory->id,
                 'quantity_used' => $quantity,
                 'unit_price_at_time' => $inventory->unit_price,
                 'labor_cost' => $laborCost,
                 'subtotal' => ($inventory->unit_price * $quantity) + $laborCost,
                 'warranty_period_days' => $warrantyPeriodDays,
                 'warranty_expiry_date' => $expiryDate,
             ]);

            // Deduct from inventory & log movement
            $this->inventoryService->deductStock($inventory, $quantity, $serviceOrder->id, 'Digunakan dalam WO: ' . $serviceOrder->wo_number);

            // Update WO costs
            $serviceOrder->parts_cost += ($inventory->unit_price * $quantity);
            $serviceOrder->labor_cost += $laborCost;
            $serviceOrder->total_cost = $serviceOrder->parts_cost + $serviceOrder->labor_cost;
            $serviceOrder->save();

            // Log update in AuditTrail
            $this->auditService->log($serviceOrder, 'UPDATE', $oldValues, $serviceOrder->only(['parts_cost', 'labor_cost', 'total_cost']));

            return $item;
        });
    }

    /**
     * Remove spare part from work order and return stock
     */
    public function removePart(
        ServiceOrder $serviceOrder,
        ServiceOrderItem $item
    ): bool {
        return DB::transaction(function () use ($serviceOrder, $item) {
            $inventory = $item->inventory;
            
            // Capture old WO cost states
            $oldValues = $serviceOrder->only(['parts_cost', 'labor_cost', 'total_cost']);

            // Increment back stock in inventory
            $inventory->incrementStock($item->quantity_used);

            // Log stock movement for reversion
            \App\Models\StockMovement::create([
                'inventory_id' => $inventory->id,
                'type' => 'in', // Returned to inventory
                'quantity' => $item->quantity_used,
                'unit_price' => $item->unit_price_at_time,
                'service_order_id' => $serviceOrder->id,
                'user_id' => auth()->id(),
                'notes' => 'Dikembalikan dari pembatalan di WO: ' . $serviceOrder->wo_number,
            ]);

            // Update WO costs
            $partCostTotal = $item->unit_price_at_time * $item->quantity_used;
            $serviceOrder->parts_cost -= $partCostTotal;
            $serviceOrder->labor_cost -= $item->labor_cost;
            $serviceOrder->total_cost = $serviceOrder->parts_cost + $serviceOrder->labor_cost;
            $serviceOrder->save();

            // Delete the item
            $item->delete();

            // Log update in AuditTrail
            $this->auditService->log(
                $serviceOrder,
                'UPDATE',
                $oldValues,
                $serviceOrder->only(['parts_cost', 'labor_cost', 'total_cost'])
            );

            return true;
        });
    }

    /**
     * Start work on service order
     */
    public function startService(ServiceOrder $serviceOrder)
    {
        $oldValues = $serviceOrder->only(['status', 'started_at']);

        $serviceOrder->update([
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        $this->auditService->log(
            $serviceOrder,
            'UPDATE',
            $oldValues,
            $serviceOrder->only(['status', 'started_at'])
        );
    }

    /**
     * Complete service order
     */
    public function completeService(
        ServiceOrder $serviceOrder,
        string $solutionDescription
    ) {
        DB::transaction(function () use ($serviceOrder, $solutionDescription) {
            $oldValues = $serviceOrder->only(['status', 'completed_at', 'solution_description']);

            $serviceOrder->update([
                'status' => 'completed',
                'completed_at' => now(),
                'solution_description' => $solutionDescription,
            ]);

            // Update customer visits stats
            $serviceOrder->customer->recordVisit();

            $this->auditService->log(
                $serviceOrder,
                'UPDATE',
                $oldValues,
                $serviceOrder->only(['status', 'completed_at', 'solution_description'])
            );
        });
    }

    /**
     * Generate next WO number
     */
    private function generateWONumber(): string
    {
        $lastWO = ServiceOrder::orderBy('id', 'desc')->first();
        $nextNumber = $lastWO ? ((int)substr($lastWO->wo_number, 3)) + 1 : 1;
        return 'WO-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT); // WO-0001, WO-0002, etc
    }

    /**
     * Get WO with all relationships
     */
    public function getServiceOrderDetail(int $woId)
    {
        return ServiceOrder::with([
            'customer',
            'vehicle',
            'items.inventory',
            'payments.receivedBy',
            'createdBy'
        ])->findOrFail($woId);
    }

    /**
     * Get pending work orders
     */
    public function getPendingOrders()
    {
        return ServiceOrder::pending()
            ->with('customer', 'vehicle')
            ->orderBy('created_at')
            ->paginate(20);
    }

    /**
     * Get revenue report for date range
     */
    public function getRevenueReport($startDate, $endDate)
    {
        return ServiceOrder::completed()
            ->whereBetween('completed_at', [$startDate, $endDate])
            ->with('customer', 'payments')
            ->get()
            ->map(function ($wo) {
                return [
                    'wo_number' => $wo->wo_number,
                    'customer' => $wo->customer->name,
                    'total_cost' => $wo->total_cost,
                    'amount_paid' => $wo->amount_paid,
                    'balance' => $wo->remaining_amount,
                    'completed_at' => $wo->completed_at->format('Y-m-d'),
                ];
            });
    }
}
