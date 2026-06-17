<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Vehicle;

/**
 * CRMService - Handles all customer relationship logic
 * 
 * Ini adalah tempat business logic untuk CRM bukan di controller.
 * Controller HANYA orchestrate, logic ada di sini.
 */
class CRMService
{
    public function __construct(
        protected AuditTrailService $auditService
    ) {}

    /**
     * Create new customer dengan automatic audit trail logging
     */
    public function createCustomer(array $data): Customer
    {
        // Prepare data
        $customerData = [
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => 'active',
        ];

        // Create customer
        $customer = Customer::create($customerData);

        // Log ke audit trail
        $this->auditService->log(
            $customer,
            'CREATE',
            oldValues: null,
            newValues: $customerData
        );

        return $customer;
    }

    /**
     * Update customer dengan tracking changes via audit trail
     */
    public function updateCustomer(Customer $customer, array $data): Customer
    {
        // Capture old values SEBELUM update
        $oldValues = $customer->only([
            'name', 'phone', 'email', 'address', 'notes', 'status'
        ]);

        // Prepare new data
        $updateData = [
            'name' => $data['name'] ?? $customer->name,
            'phone' => $data['phone'] ?? $customer->phone,
            'email' => $data['email'] ?? $customer->email,
            'address' => $data['address'] ?? $customer->address,
            'notes' => $data['notes'] ?? $customer->notes,
            'status' => $data['status'] ?? $customer->status,
        ];

        // Update
        $customer->update($updateData);

        // Log changes
        $this->auditService->log(
            $customer,
            'UPDATE',
            oldValues: $oldValues,
            newValues: $updateData
        );

        return $customer;
    }

    /**
     * Delete customer (soft delete) dengan audit trail
     */
    public function deleteCustomer(Customer $customer): bool
    {
        $oldValues = $customer->only([
            'name', 'phone', 'email', 'address', 'notes', 'status'
        ]);

        // Soft delete
        $customer->delete();

        // Log deletion
        $this->auditService->log(
            $customer,
            'DELETE',
            oldValues: $oldValues,
            newValues: null
        );

        return true;
    }

    /**
     * Restore deleted customer
     */
    public function restoreCustomer(Customer $customer): Customer
    {
        $customer->restore();

        $this->auditService->log(
            $customer,
            'RESTORE',
            oldValues: null,
            newValues: $customer->only(['name', 'phone', 'email', 'address'])
        );

        return $customer;
    }

    /**
     * Add vehicle untuk customer (1:N relationship)
     */
    public function addVehicle(Customer $customer, array $vehicleData): Vehicle
    {
        $vehicle = $customer->vehicles()->create([
            'type' => $vehicleData['type'], // motorcycle, car, etc
            'brand' => $vehicleData['brand'],
            'model' => $vehicleData['model'],
            'plate_number' => $vehicleData['plate_number'],
        ]);

        // Log vehicle creation
        $this->auditService->log(
            $vehicle,
            'CREATE',
            oldValues: null,
            newValues: $vehicle->only(['type', 'brand', 'model', 'plate_number'])
        );

        return $vehicle;
    }

    /**
     * Get customer dengan semua vehicles dan recent service orders
     */
    public function getCustomerProfile(int $customerId)
    {
        return Customer::with([
            'vehicles',
            'serviceOrders' => function ($query) {
                $query->latest()->limit(5); // 5 recent orders
            }
        ])->findOrFail($customerId);
    }

    /**
     * Search customers with filter
     */
    public function searchCustomers(string $query, string $status = 'all')
    {
        $customers = Customer::search($query);

        if ($status !== 'all') {
            $customers->where('status', $status);
        }

        return $customers->orderBy('created_at', 'desc')->paginate(15);
    }

    /**
     * Get VIP customers (high spenders)
     */
    public function getVipCustomers()
    {
        return Customer::vip()
            ->orderBy('total_spent', 'desc')
            ->get();
    }

    /**
     * Get recent customers
     */
    public function getRecentCustomers($days = 30)
    {
        return Customer::where('last_visit_date', '>=', now()->subDays($days))
            ->orderBy('last_visit_date', 'desc')
            ->get();
    }

    /**
     * Get customer statistics untuk dashboard
     */
    public function getCustomerStats()
    {
        return [
            'total_customers' => Customer::count(),
            'active_customers' => Customer::active()->count(),
            'vip_customers' => Customer::vip()->count(),
            'total_revenue' => Customer::sum('total_spent'),
            'avg_spending' => Customer::avg('total_spent'),
        ];
    }
}
