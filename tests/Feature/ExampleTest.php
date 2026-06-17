<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Customer;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test redirecting unauthenticated users to login
     */
    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $response = $this->get('/');
        $response->assertRedirect(route('login'));
    }

    /**
     * Test full flow: register, login, customer CRUD, and audit log verification
     */
    public function test_full_user_and_customer_crud_flow_with_audit_trail(): void
    {
        // 1. Register a new user
        $registerResponse = $this->post(route('register.post'), [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'admin',
        ]);

        $registerResponse->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'role' => 'admin',
        ]);

        // Get the authenticated user
        $user = User::where('email', 'john@example.com')->first();
        $this->actingAs($user);

        // 2. Create a customer
        $customerData = [
            'name' => 'Ahmad Fauzi',
            'phone' => '081234567890',
            'email' => 'ahmad@example.com',
            'address' => 'Jl. Merdeka No. 10',
            'notes' => 'Sering service berkala',
        ];

        $createResponse = $this->post(route('customers.store'), $customerData);
        
        $customer = Customer::first();
        $createResponse->assertRedirect(route('customers.show', $customer));

        $this->assertDatabaseHas('customers', [
            'name' => 'Ahmad Fauzi',
            'phone' => '081234567890',
            'status' => 'active',
        ]);

        // Verify creation audit log
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'table_name' => 'customers',
            'record_id' => $customer->id,
            'action' => 'CREATE',
        ]);

        $createLog = AuditLog::where('action', 'CREATE')->first();
        $newValues = json_decode($createLog->new_values, true);
        $this->assertEquals('Ahmad Fauzi', $newValues['name']);
        $this->assertEquals('081234567890', $newValues['phone']);

        // 3. Update the customer
        $updateData = [
            'name' => 'Ahmad Fauzi Siregar',
            'phone' => '081234567891',
            'email' => 'ahmad.siregar@example.com',
            'address' => 'Jl. Merdeka No. 20',
            'notes' => 'Sering service berkala & VIP preference',
            'status' => 'active',
        ];

        $updateResponse = $this->put(route('customers.update', $customer), $updateData);
        $updateResponse->assertRedirect(route('customers.show', $customer));

        $this->assertDatabaseHas('customers', [
            'name' => 'Ahmad Fauzi Siregar',
            'phone' => '081234567891',
        ]);

        // Verify update audit log
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'table_name' => 'customers',
            'record_id' => $customer->id,
            'action' => 'UPDATE',
        ]);

        $updateLog = AuditLog::where('action', 'UPDATE')->first();
        $changedFields = json_decode($updateLog->changed_fields, true);
        $this->assertContains('name', $changedFields);
        $this->assertContains('phone', $changedFields);
        $this->assertContains('email', $changedFields);
        $this->assertContains('address', $changedFields);
        $this->assertContains('notes', $changedFields);

        // 4. Delete the customer (soft delete)
        $deleteResponse = $this->delete(route('customers.destroy', $customer));
        $deleteResponse->assertRedirect(route('customers.index'));

        // Customer should be soft-deleted
        $this->assertSoftDeleted('customers', [
            'id' => $customer->id,
        ]);

        // Verify deletion audit log
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'table_name' => 'customers',
            'record_id' => $customer->id,
            'action' => 'DELETE',
        ]);
    }
}
