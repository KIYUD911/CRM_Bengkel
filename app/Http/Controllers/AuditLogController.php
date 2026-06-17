<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\AuditTrailService;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function __construct(
        protected AuditTrailService $auditService
    ) {}

    /**
     * Show audit log listing page
     */
    public function index(Request $request)
    {
        $action = $request->query('action', 'all');
        $table = $request->query('table', 'all');
        $search = $request->query('search', '');

        $query = AuditLog::query();

        if ($action !== 'all') {
            $query->where('action', $action);
        }

        if ($table !== 'all') {
            $query->where('table_name', $table);
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('user_name', 'like', "%{$search}%")
                  ->orWhere('record_id', 'like', "%{$search}%");
            });
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(25);

        // Get unique actions and tables for filter dropdowns
        $actions = ['CREATE', 'UPDATE', 'DELETE', 'RESTORE'];
        $tables = AuditLog::select('table_name')->distinct()->pluck('table_name')->toArray();

        return view('audit_logs.index', compact('logs', 'action', 'table', 'search', 'actions', 'tables'));
    }

    /**
     * Show single audit log detail / JSON comparison
     */
    public function show(int $id)
    {
        $comparison = $this->auditService->compareVersions($id);
        
        if (!$comparison) {
            abort(404, 'Audit log tidak ditemukan.');
        }

        return view('audit_logs.show', compact('comparison', 'id'));
    }
}
