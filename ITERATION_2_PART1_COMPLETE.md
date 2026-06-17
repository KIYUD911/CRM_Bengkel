# ITERATION 2: SERVICE ORDERS + INVENTORY + PAYMENTS
## CV Masman Sejahtera - Advanced Features Implementation

---

## 📋 ITERATION 2 DELIVERABLES

### What will be delivered:
```
✅ Work Order (Service Order) Module - CRUD with status tracking
✅ Inventory Management - Stock tracking, low stock alerts
✅ Service Order Items - Link inventory items to work orders
✅ Payment Tracking - Record payments, calculate balances
✅ PDF Export - Generate struk/invoice dan laporan
✅ Dashboard Analytics - Revenue, orders, inventory metrics
✅ Advanced Reporting - Excel export, custom date ranges
```

### Timeline: 3-4 weeks intensive development

---

## 🏗️ ITERATION 2 ARCHITECTURE

```
Iteration 1 (Customer Management) ─────────┐
                                           │
                                           ├──► Iteration 2
                                           │
                                    (WO, Inventory, Payments)
                                           │
                          ┌─────────────────┼─────────────────┐
                          │                 │                 │
                    Service Orders    Inventory         Payments
                          │                 │                 │
                    • Create WO        • Stock Mgmt      • Record Payment
                    • Track Status     • Low Stock       • Balance Calc
                    • Assign Parts     • Alerts         • Invoice Gen
                          │                 │                 │
                          └─────────────────┼─────────────────┘
                                           │
                        PDF Export ────► Analytics
```

---

## 🗂️ FOLDER STRUCTURE FOR ITERATION 2

```
New files to create:

app/Models/
  ├── Inventory.php (NEW)
  ├── ServiceOrderItem.php (NEW)
  ├── Payment.php (NEW)
  └── Invoice.php (NEW - optional untuk invoice tracking)

app/Services/
  ├── ServiceOrderService.php (NEW - WO logic)
  ├── InventoryService.php (NEW - stock management)
  ├── PaymentService.php (NEW - payment handling)
  └── ExportService.php (NEW - PDF/Excel export)

app/Http/Controllers/
  ├── ServiceOrderController.php (NEW)
  ├── InventoryController.php (NEW)
  ├── PaymentController.php (NEW)
  └── ReportController.php (NEW - analytics)

resources/views/
  ├── service-orders/
  │   ├── index.blade.php (WO list)
  │   ├── create.blade.php (create WO form)
  │   ├── show.blade.php (WO detail + items + payments)
  │   └── edit.blade.php (update WO)
  ├── inventory/
  │   ├── index.blade.php (stock list dengan alerts)
  │   ├── create.blade.php (add new part)
  │   └── movements.blade.php (stock history)
  ├── payments/
  │   ├── record.blade.php (payment form)
  │   └── history.blade.php (payment history)
  ├── reports/
  │   ├── dashboard.blade.php (analytics)
  │   ├── revenue.blade.php (revenue trends)
  │   └── inventory-status.blade.php (stock status)
  └── exports/
      ├── invoice.blade.php (PDF template)
      ├── struk.blade.php (receipt template)
      └── report.blade.php (report template)

database/migrations/
  ├── create_inventory_table.php (NEW)
  ├── create_service_order_items_table.php (NEW)
  ├── create_payments_table.php (NEW)
  └── (update service_orders table if needed)
```

---

## KEY CONCEPTS FOR ITERATION 2

### 1. Service Order (Work Order) Flow

```
Customer datang
    ↓
Create WO
    ├── Customer selection
    ├── Vehicle selection
    ├── Issue description
    └── Status: Pending
    ↓
Add Spare Parts (from Inventory)
    ├── Select inventory item
    ├── Quantity to use
    ├── Labor cost (if any)
    └── Deduct from stock
    ↓
Update Status: In Progress
    ├── Start timestamp
    ├── Staff assigned
    └── Solution description
    ↓
Complete WO
    ├── Calculate total cost (parts + labor)
    ├── Final status: Completed
    └── Record in audit trail
    ↓
Record Payment
    ├── Payment amount
    ├── Payment method
    ├── Generate invoice/receipt
    └── Update customer stats
```

### 2. Inventory Management Flow

```
Inventory Master
    ├── Part name
    ├── Unit price
    ├── Current quantity
    ├── Min stock level
    └── Auto-alert if below min

Stock Movements
    ├── Add stock (manual restock)
    ├── Deduct stock (used in WO)
    ├── Waste/loss tracking
    └── Stock audit trail

Low Stock Alert
    ├── Alert when qty < min_stock
    ├── Dashboard notification
    ├── Email notification (optional)
    └── Reorder suggestion
```

### 3. Payment & Invoice

```
Payment Record
    ├── Link to Service Order
    ├── Amount paid
    ├── Payment method (cash, transfer, card)
    ├── Payment date
    └── Reference/notes

Invoice Generation
    ├── Auto-increment invoice number
    ├── Customer details
    ├── Service order items
    ├── Itemized costs (parts + labor)
    ├── Total amount
    ├── Amount paid
    ├── Balance due
    └── PDF export

Receipt
    ├── Simpler version of invoice
    ├── For customer handout
    ├── QR code (optional)
    └── Service warranty info
```

---

## VIBE CODING PRINCIPLES FOR ITERATION 2

### The Philosophy:

```
1. RELATIONSHIPS ARE THE HEART
   - Service Order relates to Customer, Vehicle, Inventory, Payments
   - Each relationship tells a story
   - Queries should be natural & intuitive

2. TRANSACTIONS & DATA INTEGRITY
   - When recording WO completion, ensure:
     * Parts are deducted from inventory (atomic)
     * Payment is recorded
     * Audit log captures everything
     * Customer stats updated
   - Use DB transactions to prevent partial updates

3. SERVICE LAYER ORCHESTRATION
   - ServiceOrderService orchestrates the workflow
   - InventoryService handles stock
   - PaymentService handles payment logic
   - Each has ONE responsibility

4. GRACEFUL ERROR HANDLING
   - What if no inventory item available?
   - What if payment amount is wrong?
   - What if customer is blocked?
   - Handle all edge cases gracefully

5. PERFORMANCE OPTIMIZATION
   - Eager load relationships (with('items', 'payments'))
   - Cache inventory stats
   - Index frequently-searched columns
   - Pagination untuk large datasets
```

---

## STEP-BY-STEP IMPLEMENTATION

### STEP 1: Create Migrations (Database Foundation)

#### A. Inventory Table
```php
// database/migrations/XXXX_XX_XX_XXXXXX_create_inventory_table.php
Schema::create('inventory', function (Blueprint $table) {
    $table->id();
    
    // Part info
    $table->string('part_name')->unique();
    $table->text('description')->nullable();
    
    // Stock tracking
    $table->integer('quantity')->default(0);
    $table->integer('min_stock')->default(5);
    
    // Financial
    $table->decimal('unit_price', 12, 2);
    $table->decimal('total_value', 12, 2)->default(0); // quantity * unit_price
    
    // Timestamps
    $table->timestamps();
    $table->softDeletes();
    
    // Indexes
    $table->index('part_name');
    $table->index('quantity'); // untuk low stock queries
});
```

#### B. Service Order Items (Join Table)
```php
Schema::create('service_order_items', function (Blueprint $table) {
    $table->id();
    
    // Foreign keys
    $table->foreignId('service_order_id')->constrained()->onDelete('cascade');
    $table->foreignId('inventory_id')->constrained()->onDelete('restrict');
    
    // Quantity & Cost
    $table->integer('quantity_used');
    $table->decimal('unit_price_at_time', 12, 2); // Historical price
    $table->decimal('labor_cost', 12, 2)->default(0);
    $table->decimal('subtotal', 12, 2); // (quantity * price) + labor
    
    $table->timestamps();
    
    // Indexes
    $table->index('service_order_id');
    $table->index('inventory_id');
});
```

#### C. Payments Table
```php
Schema::create('payments', function (Blueprint $table) {
    $table->id();
    
    // Foreign key
    $table->foreignId('service_order_id')->constrained()->onDelete('cascade');
    $table->foreignId('received_by')->nullable()->constrained('users')->onDelete('set null');
    
    // Payment details
    $table->decimal('amount', 12, 2);
    $table->enum('method', ['cash', 'transfer', 'card', 'check'])->default('cash');
    $table->string('reference')->nullable(); // Invoice number, transfer ref, etc
    
    // Status
    $table->enum('status', ['pending', 'completed', 'cancelled'])->default('completed');
    
    // Timestamps
    $table->timestamp('paid_at');
    $table->timestamps();
    
    // Notes
    $table->text('notes')->nullable();
    
    // Indexes
    $table->index('service_order_id');
    $table->index('paid_at');
});
```

#### D. Stock Movements (Audit Trail untuk Inventory)
```php
Schema::create('stock_movements', function (Blueprint $table) {
    $table->id();
    
    // Reference
    $table->foreignId('inventory_id')->constrained()->onDelete('cascade');
    $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
    
    // Movement
    $table->enum('type', ['in', 'out', 'adjust', 'waste']); // in=restock, out=used, adjust=correction
    $table->integer('quantity');
    $table->decimal('unit_price', 12, 2)->nullable();
    
    // Reference to WO if applicable
    $table->foreignId('service_order_id')->nullable()->constrained()->onDelete('set null');
    
    // Notes
    $table->text('notes')->nullable();
    
    $table->timestamps();
    
    // Indexes
    $table->index('inventory_id');
    $table->index('created_at');
});
```

---

### STEP 2: Create Models dengan Relationships

#### A. Inventory Model
```php
// app/Models/Inventory.php
class Inventory extends Model {
    use SoftDeletes;
    
    protected $table = 'inventory';
    protected $fillable = ['part_name', 'description', 'quantity', 'min_stock', 'unit_price'];
    protected $casts = [
        'unit_price' => 'decimal:2',
        'total_value' => 'decimal:2',
    ];
    
    // Relationships
    public function serviceOrderItems() {
        return $this->hasMany(ServiceOrderItem::class);
    }
    
    public function stockMovements() {
        return $this->hasMany(StockMovement::class);
    }
    
    // Scopes
    public function scopeLowStock($query) {
        return $query->whereColumn('quantity', '<', 'min_stock');
    }
    
    public function scopeOutOfStock($query) {
        return $query->where('quantity', '<=', 0);
    }
    
    // Accessors
    public function getIsLowStockAttribute() {
        return $this->quantity < $this->min_stock;
    }
    
    public function getTotalValueAttribute() {
        return $this->quantity * $this->unit_price;
    }
    
    // Helper methods
    public function decrementStock($quantity) {
        if ($this->quantity < $quantity) {
            throw new InsufficientStockException("Stock tidak cukup untuk {$this->part_name}");
        }
        
        $this->quantity -= $quantity;
        $this->save();
    }
    
    public function incrementStock($quantity, $reason = null) {
        $this->quantity += $quantity;
        $this->save();
    }
}
```

#### B. ServiceOrderItem Model (Pivot dengan extra data)
```php
// app/Models/ServiceOrderItem.php
class ServiceOrderItem extends Model {
    protected $fillable = [
        'service_order_id',
        'inventory_id',
        'quantity_used',
        'unit_price_at_time',
        'labor_cost',
        'subtotal',
    ];
    
    protected $casts = [
        'unit_price_at_time' => 'decimal:2',
        'labor_cost' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];
    
    // Relationships
    public function serviceOrder() {
        return $this->belongsTo(ServiceOrder::class);
    }
    
    public function inventory() {
        return $this->belongsTo(Inventory::class);
    }
}
```

#### C. Payment Model
```php
// app/Models/Payment.php
class Payment extends Model {
    protected $fillable = [
        'service_order_id',
        'received_by',
        'amount',
        'method',
        'reference',
        'status',
        'paid_at',
        'notes',
    ];
    
    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];
    
    // Relationships
    public function serviceOrder() {
        return $this->belongsTo(ServiceOrder::class);
    }
    
    public function receivedBy() {
        return $this->belongsTo(User::class, 'received_by');
    }
    
    // Scopes
    public function scopeCompleted($query) {
        return $query->where('status', 'completed');
    }
    
    public function scopeRecent($query) {
        return $query->orderBy('paid_at', 'desc');
    }
}
```

---

### STEP 3: Create Services

#### A. ServiceOrderService (Core Workflow)

```php
// app/Services/ServiceOrderService.php

class ServiceOrderService {
    public function __construct(
        protected InventoryService $inventoryService,
        protected AuditTrailService $auditService
    ) {}
    
    /**
     * Create new service order
     */
    public function createServiceOrder(
        Customer $customer,
        Vehicle $vehicle,
        string $issueDescription
    ): ServiceOrder {
        $woNumber = $this->generateWONumber();
        
        $serviceOrder = ServiceOrder::create([
            'wo_number' => $woNumber,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'created_by' => auth()->id(),
            'issue_description' => $issueDescription,
            'status' => 'pending',
        ]);
        
        $this->auditService->log($serviceOrder, 'CREATE', null, [
            'wo_number' => $woNumber,
            'customer' => $customer->name,
            'vehicle' => $vehicle->brand . ' ' . $vehicle->model,
        ]);
        
        return $serviceOrder;
    }
    
    /**
     * Add spare part ke work order
     */
    public function addPart(
        ServiceOrder $serviceOrder,
        Inventory $inventory,
        int $quantity,
        float $laborCost = 0
    ): ServiceOrderItem {
        // Check stock availability
        if ($inventory->quantity < $quantity) {
            throw new InsufficientStockException(
                "{$inventory->part_name} stock tidak cukup. Available: {$inventory->quantity}, Needed: {$quantity}"
            );
        }
        
        // Create item
        $item = $serviceOrder->items()->create([
            'inventory_id' => $inventory->id,
            'quantity_used' => $quantity,
            'unit_price_at_time' => $inventory->unit_price,
            'labor_cost' => $laborCost,
            'subtotal' => ($inventory->unit_price * $quantity) + $laborCost,
        ]);
        
        // Deduct from inventory
        $this->inventoryService->deductStock($inventory, $quantity, $serviceOrder->id, 'used in WO');
        
        // Update WO costs
        $serviceOrder->parts_cost += ($inventory->unit_price * $quantity);
        $serviceOrder->labor_cost += $laborCost;
        $serviceOrder->total_cost = $serviceOrder->parts_cost + $serviceOrder->labor_cost;
        $serviceOrder->save();
        
        return $item;
    }
    
    /**
     * Start work on service order
     */
    public function startService(ServiceOrder $serviceOrder) {
        $serviceOrder->update([
            'status' => 'in_progress',
            'started_at' => now(),
        ]);
        
        $this->auditService->log($serviceOrder, 'UPDATE', 
            ['status' => 'pending'],
            ['status' => 'in_progress']
        );
    }
    
    /**
     * Complete service order
     */
    public function completeService(
        ServiceOrder $serviceOrder,
        string $solutionDescription
    ) {
        $serviceOrder->update([
            'status' => 'completed',
            'completed_at' => now(),
            'solution_description' => $solutionDescription,
        ]);
        
        // Update customer stats
        $serviceOrder->customer->recordVisit();
        
        $this->auditService->log($serviceOrder, 'UPDATE',
            ['status' => 'in_progress'],
            ['status' => 'completed', 'solution' => $solutionDescription]
        );
    }
    
    /**
     * Generate next WO number
     */
    private function generateWONumber(): string {
        $lastWO = ServiceOrder::latest()->first();
        $nextNumber = $lastWO ? ((int)substr($lastWO->wo_number, 4)) + 1 : 1;
        return 'WO-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT); // WO-0001, WO-0002, etc
    }
    
    /**
     * Get WO dengan all relationships
     */
    public function getServiceOrderDetail(int $woId) {
        return ServiceOrder::with([
            'customer',
            'vehicle',
            'items.inventory',
            'payments',
            'createdBy'
        ])->findOrFail($woId);
    }
    
    /**
     * Get pending work orders
     */
    public function getPendingOrders() {
        return ServiceOrder::pending()
            ->with('customer', 'vehicle')
            ->orderBy('created_at')
            ->paginate(20);
    }
    
    /**
     * Get revenue report untuk date range
     */
    public function getRevenueReport($startDate, $endDate) {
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
```

#### B. InventoryService (Stock Management)

```php
// app/Services/InventoryService.php

class InventoryService {
    public function __construct(
        protected AuditTrailService $auditService
    ) {}
    
    /**
     * Add new inventory item
     */
    public function createInventoryItem(array $data): Inventory {
        $inventory = Inventory::create([
            'part_name' => $data['part_name'],
            'description' => $data['description'] ?? null,
            'quantity' => $data['initial_quantity'] ?? 0,
            'min_stock' => $data['min_stock'] ?? 5,
            'unit_price' => $data['unit_price'],
        ]);
        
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
        $inventory->decrementStock($quantity);
        
        // Log movement
        StockMovement::create([
            'inventory_id' => $inventory->id,
            'type' => 'out',
            'quantity' => -$quantity, // Negative untuk deduct
            'unit_price' => $inventory->unit_price,
            'service_order_id' => $serviceOrderId,
            'user_id' => auth()->id(),
            'notes' => $reason,
        ]);
    }
    
    /**
     * Restock (add inventory)
     */
    public function restockInventory(
        Inventory $inventory,
        int $quantity,
        float $unitPrice = null
    ) {
        $oldQuantity = $inventory->quantity;
        
        $inventory->incrementStock($quantity);
        
        if ($unitPrice) {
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
            'notes' => 'Restock',
        ]);
    }
    
    /**
     * Get low stock items
     */
    public function getLowStockItems() {
        return Inventory::lowStock()
            ->with('stockMovements')
            ->get();
    }
    
    /**
     * Get inventory value report
     */
    public function getInventoryValuation() {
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
     * Stock movements history untuk part
     */
    public function getStockMovements(Inventory $inventory) {
        return $inventory->stockMovements()
            ->with('user')
            ->latest()
            ->paginate(50);
    }
}
```

#### C. PaymentService (Payment Processing)

```php
// app/Services/PaymentService.php

class PaymentService {
    public function __construct(
        protected AuditTrailService $auditService
    ) {}
    
    /**
     * Record payment untuk service order
     */
    public function recordPayment(
        ServiceOrder $serviceOrder,
        float $amount,
        string $method = 'cash',
        string $reference = null,
        string $notes = null
    ): Payment {
        // Validate amount
        if ($amount <= 0) {
            throw new InvalidPaymentException("Payment amount harus lebih besar dari 0");
        }
        
        if ($amount > $serviceOrder->remaining_amount && $serviceOrder->remaining_amount > 0) {
            throw new InvalidPaymentException(
                "Payment amount ({$amount}) melebihi sisa tagihan ({$serviceOrder->remaining_amount})"
            );
        }
        
        // Create payment
        $payment = Payment::create([
            'service_order_id' => $serviceOrder->id,
            'received_by' => auth()->id(),
            'amount' => $amount,
            'method' => $method,
            'reference' => $reference,
            'status' => 'completed',
            'paid_at' => now(),
            'notes' => $notes,
        ]);
        
        // Update WO
        $serviceOrder->amount_paid += $amount;
        $serviceOrder->save();
        
        // Update customer stats
        $serviceOrder->customer->addSpent($amount);
        
        $this->auditService->log($payment, 'CREATE', null, [
            'wo_number' => $serviceOrder->wo_number,
            'amount' => $amount,
            'method' => $method,
        ]);
        
        return $payment;
    }
    
    /**
     * Generate invoice
     */
    public function generateInvoice(ServiceOrder $serviceOrder) {
        return [
            'invoice_number' => $this->generateInvoiceNumber(),
            'wo_number' => $serviceOrder->wo_number,
            'customer' => $serviceOrder->customer,
            'vehicle' => $serviceOrder->vehicle,
            'items' => $serviceOrder->items()->with('inventory')->get(),
            'parts_cost' => $serviceOrder->parts_cost,
            'labor_cost' => $serviceOrder->labor_cost,
            'total_cost' => $serviceOrder->total_cost,
            'amount_paid' => $serviceOrder->amount_paid,
            'balance_due' => $serviceOrder->remaining_amount,
            'date' => now(),
        ];
    }
    
    /**
     * Generate receipt (simplified invoice)
     */
    public function generateReceipt(Payment $payment) {
        $serviceOrder = $payment->serviceOrder;
        
        return [
            'receipt_number' => $this->generateReceiptNumber(),
            'receipt_date' => $payment->paid_at,
            'wo_number' => $serviceOrder->wo_number,
            'customer_name' => $serviceOrder->customer->name,
            'customer_phone' => $serviceOrder->customer->phone,
            'amount_paid' => $payment->amount,
            'method' => $payment->method,
            'received_by' => $payment->receivedBy->name,
        ];
    }
    
    /**
     * Get payment history
     */
    public function getPaymentHistory(ServiceOrder $serviceOrder) {
        return $serviceOrder->payments()
            ->with('receivedBy')
            ->latest()
            ->get();
    }
    
    private function generateInvoiceNumber(): string {
        $date = now()->format('Ymd');
        $lastInvoice = Payment::latest()->first();
        $nextNumber = $lastInvoice ? ((int)substr($lastInvoice->reference, -4)) + 1 : 1;
        return 'INV-' . $date . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }
    
    private function generateReceiptNumber(): string {
        $date = now()->format('Ymd');
        $lastReceipt = Payment::whereDate('created_at', today())
            ->latest()
            ->first();
        $nextNumber = $lastReceipt ? ((int)substr($lastReceipt->reference, -4)) + 1 : 1;
        return 'RCP-' . $date . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
```

---

## CONTINUATION...

Ini sudah quite comprehensive! Mari saya continue dengan:
- Controllers untuk Service Orders, Inventory, Payments
- Views untuk create/edit/show
- PDF Export implementation
- Analytics & Reporting
- Advanced features

Mau lanjut dengan part ini sekarang atau mau review dulu?
