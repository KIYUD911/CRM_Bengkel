<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\CRMService;
use Illuminate\Http\Request;

/**
 * CustomerController - THIN CONTROLLER
 * 
 * Philosophi: Controller HANYA pass data dari request ke service,
 * dan service return response. No business logic here!
 */
class CustomerController extends Controller
{
    public function __construct(
        protected CRMService $crmService
    ) {}

    /**
     * Show list of customers
     */
    public function index(Request $request)
    {
        $search = $request->query('search', '');
        $status = $request->query('status', 'all');

        if ($search) {
            $customers = $this->crmService->searchCustomers($search, $status);
        } else {
            $query = Customer::query();
            
            if ($status !== 'all') {
                $query->where('status', $status);
            }

            $customers = $query->latest()->paginate(15);
        }

        return view('customers.index', compact('customers', 'search', 'status'));
    }

    /**
     * Show customer detail page
     */
    public function show(Customer $customer)
    {
        // Load profile dengan relationships
        $profile = $this->crmService->getCustomerProfile($customer->id);

        return view('customers.show', compact('profile'));
    }

    /**
     * Show create customer form
     */
    public function create()
    {
        return view('customers.create');
    }

    /**
     * Store new customer
     */
    public function store(Request $request)
    {
        // Validate input
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|unique:customers|digits_between:10,13',
            'email' => 'nullable|email|unique:customers',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        // Use CRM service untuk create (dengan automatic audit trail)
        $customer = $this->crmService->createCustomer($validated);

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', "Customer {$customer->name} berhasil ditambahkan!");
    }

    /**
     * Show edit form
     */
    public function edit(Customer $customer)
    {
        return view('customers.edit', compact('customer'));
    }

    /**
     * Update customer
     */
    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => "required|unique:customers,phone,{$customer->id}|digits_between:10,13",
            'email' => "nullable|email|unique:customers,email,{$customer->id}",
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
            'status' => 'required|in:active,inactive,blocked',
        ]);

        // Update via service (dengan audit trail)
        $customer = $this->crmService->updateCustomer($customer, $validated);

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'Customer berhasil diupdate!');
    }

    /**
     * Delete customer
     */
    public function destroy(Customer $customer)
    {
        $name = $customer->name;
        
        $this->crmService->deleteCustomer($customer);

        return redirect()
            ->route('customers.index')
            ->with('success', "Customer $name berhasil dihapus!");
    }

    /**
     * Add vehicle untuk customer
     */
    public function addVehicle(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'type' => 'required|in:motorcycle,car,truck',
            'brand' => 'required|string|max:100',
            'model' => 'required|string|max:100',
            'plate_number' => 'required|unique:vehicles|max:20',
        ]);

        $vehicle = $this->crmService->addVehicle($customer, $validated);

        return redirect()
            ->route('customers.show', $customer)
            ->with('success', "Kendaraan {$vehicle->brand} {$vehicle->model} berhasil ditambahkan!");
    }
}
