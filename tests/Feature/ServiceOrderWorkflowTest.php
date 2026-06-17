<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Customer;
use App\Models\Vehicle;
use App\Models\Inventory;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderItem;
use App\Models\Payment;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceOrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Customer $customer;
    protected Vehicle $vehicle;
    protected Inventory $inventoryItem;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Create a user
        $this->user = User::create([
            'name' => 'Mechanic John',
            'email' => 'john@masman.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        // 2. Create customer and vehicle
        $this->customer = Customer::create([
            'name' => 'Budi Santoso',
            'phone' => '081234567899',
            'address' => 'Jl. Kebon Jeruk No. 5',
        ]);

        $this->vehicle = Vehicle::create([
            'customer_id' => $this->customer->id,
            'type' => 'motorcycle',
            'plate_number' => 'B 1234 ABC',
            'brand' => 'Honda',
            'model' => 'Vario 150',
            'year' => 2020,
        ]);

        // 3. Create inventory spare part
        $this->inventoryItem = Inventory::create([
            'part_name' => 'Oli Mesin SPX2 800ml',
            'description' => 'Oli mesin resmi AHM untuk matic',
            'quantity' => 10,
            'min_stock' => 3,
            'unit_price' => 65000.00,
        ]);
    }

    /**
     * Test full service order lifecycle including stock decrement,
     * status transitions, payment tracking, and stock reconciliation.
     */
    public function test_complete_service_order_lifecycle(): void
    {
        $this->actingAs($this->user);

        // --- STEP 1: Create a Service Order ---
        $response = $this->post(route('service-orders.store'), [
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'issue_description' => 'Mesin bunyi kasar dan ganti oli',
        ]);

        $order = ServiceOrder::first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('service-orders.show', $order));

        $this->assertDatabaseHas('service_orders', [
            'id' => $order->id,
            'wo_number' => 'WO-0001',
            'status' => 'pending',
            'total_cost' => 0.00,
        ]);

        // --- STEP 2: Start Service ---
        $response = $this->post(route('service-orders.start', $order));
        $response->assertRedirect(route('service-orders.show', $order));

        $order->refresh();
        $this->assertEquals('in_progress', $order->status);
        $this->assertNotNull($order->started_at);

        // --- STEP 3: Add Spare Part ---
        $response = $this->post(route('service-orders.add-part', $order), [
            'inventory_id' => $this->inventoryItem->id,
            'quantity_used' => 2,
            'labor_cost' => 15000.00,
        ]);

        $response->assertRedirect(route('service-orders.show', $order));

        // Verify stock decremented
        $this->inventoryItem->refresh();
        $this->assertEquals(8, $this->inventoryItem->quantity); // 10 - 2 = 8

        // Verify stock movement logged
        $this->assertDatabaseHas('stock_movements', [
            'inventory_id' => $this->inventoryItem->id,
            'type' => 'out',
            'quantity' => -2,
            'service_order_id' => $order->id,
        ]);

        // Verify order cost updated
        $order->refresh();
        $this->assertEquals(130000.00, $order->parts_cost); // 65000 * 2
        $this->assertEquals(15000.00, $order->labor_cost);
        $this->assertEquals(145000.00, $order->total_cost);

        // --- STEP 4: Test Stock Return (Reconciliation) on deletion ---
        $item = ServiceOrderItem::first();
        $this->assertNotNull($item);

        // Let's remove the part to test reconciliation
        $response = $this->delete(route('service-order-items.destroy', $item));
        $response->assertRedirect(route('service-orders.show', $order));

        // Stock must be restored to 10
        $this->inventoryItem->refresh();
        $this->assertEquals(10, $this->inventoryItem->quantity);

        // Order costs must be reset to 0
        $order->refresh();
        $this->assertEquals(0.00, $order->parts_cost);
        $this->assertEquals(0.00, $order->labor_cost);
        $this->assertEquals(0.00, $order->total_cost);

        // Verify stock movement logged the return
        $this->assertDatabaseHas('stock_movements', [
            'inventory_id' => $this->inventoryItem->id,
            'type' => 'in',
            'quantity' => 2,
            'notes' => 'Dikembalikan dari pembatalan di WO: ' . $order->wo_number,
        ]);

        // Add the part again with 30 days warranty to proceed with checkout
        $this->post(route('service-orders.add-part', $order), [
            'inventory_id' => $this->inventoryItem->id,
            'quantity_used' => 1,
            'labor_cost' => 20000.00,
            'warranty_period_days' => 30,
        ]);

        $this->inventoryItem->refresh();
        $this->assertEquals(9, $this->inventoryItem->quantity); // 10 - 1 = 9

        $order->refresh();
        $this->assertEquals(65000.00, $order->parts_cost);
        $this->assertEquals(20000.00, $order->labor_cost);
        $this->assertEquals(85000.00, $order->total_cost);

        $newItem = ServiceOrderItem::latest('id')->first();
        $this->assertEquals(30, $newItem->warranty_period_days);
        $this->assertEquals(now()->addDays(30)->toDateString(), $newItem->warranty_expiry_date->toDateString());
        $this->assertTrue($newItem->is_under_warranty);

        // --- STEP 5: Complete Service ---
        $response = $this->post(route('service-orders.complete', $order), [
            'solution_description' => 'Selesai mengganti oli mesin Vario dengan SPX2.',
        ]);

        $response->assertRedirect(route('service-orders.show', $order));

        $order->refresh();
        $this->assertEquals('completed', $order->status);
        $this->assertNotNull($order->completed_at);
        $this->assertEquals('Selesai mengganti oli mesin Vario dengan SPX2.', $order->solution_description);

        // --- STEP 6: Record Payment ---
        // Verify balance before payment
        $this->assertEquals(85000.00, $order->remaining_amount);
        $this->assertFalse($order->is_paid);

        $response = $this->post(route('payments.store', $order), [
            'amount' => 85000.00,
            'method' => 'cash',
            'notes' => 'Pembayaran lunas cash',
        ]);

        $response->assertRedirect(route('service-orders.show', $order));

        $order->refresh();
        $this->assertEquals(85000.00, $order->amount_paid);
        $this->assertEquals(0.00, $order->remaining_amount);
        $this->assertTrue($order->is_paid);

        // Verify customer total_spent is updated
        $this->customer->refresh();
        $this->assertEquals(85000.00, $this->customer->total_spent);
        $this->assertEquals(1, $this->customer->total_orders);

        // Verify audit logs are created for payment
        $this->assertDatabaseHas('audit_logs', [
            'table_name' => 'payments',
            'action' => 'CREATE',
        ]);

        // --- STEP 7: Submit Customer Feedback & Rating ---
        $response = $this->post(route('service-orders.feedback', $order), [
            'rating' => 5,
            'customer_feedback' => 'Bagus sekali layanannya, cepat dan ramah.',
        ]);

        $response->assertRedirect(route('service-orders.show', $order));

        $order->refresh();
        $this->assertEquals(5, $order->rating);
        $this->assertEquals('Bagus sekali layanannya, cepat dan ramah.', $order->customer_feedback);

        $this->assertDatabaseHas('service_orders', [
            'id' => $order->id,
            'rating' => 5,
            'customer_feedback' => 'Bagus sekali layanannya, cepat dan ramah.',
        ]);
    }
}
