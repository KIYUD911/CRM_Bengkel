<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Vehicle;
use App\Models\ServiceOrder;
use App\Services\AuditTrailService;

class DashboardController extends Controller
{
    public function __construct(
        protected AuditTrailService $auditService
    ) {}

    /**
     * Show dashboard page
     */
    public function index()
    {
        $stats = [
            'total_customers' => Customer::count(),
            'total_vehicles' => Vehicle::count(),
            'total_orders' => ServiceOrder::count(),
            'total_revenue' => Customer::sum('total_spent'),
            'pending_orders' => ServiceOrder::pending()->count(),
            'in_progress_orders' => ServiceOrder::inProgress()->count(),
        ];

        // Recent activity from AuditLog
        $recentActivity = $this->auditService->getRecentActivity(10);

        // Recent service orders
        $recentOrders = ServiceOrder::with(['customer', 'vehicle'])->latest()->limit(5)->get();

        return view('dashboard.index', compact('stats', 'recentActivity', 'recentOrders'));
    }
}
