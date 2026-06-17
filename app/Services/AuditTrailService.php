<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * AuditTrailService - Handles automatic logging of all data changes
 * 
 * This is THE VIBE - every model change gets logged automatically
 * without cluttering the controller code.
 * 
 * Usage dalam Controller:
 *   $auditService = app(AuditTrailService::class);
 *   $auditService->log($customer, 'CREATE', oldValues, newValues);
 */
class AuditTrailService
{
    /**
     * Log perubahan data ke audit_logs table
     * 
     * @param Model $model Model yang berubah
     * @param string $action CREATE|UPDATE|DELETE|RESTORE
     * @param array|null $oldValues Previous data (untuk UPDATE/DELETE)
     * @param array|null $newValues Current data
     */
    public function log(
        Model $model,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null
    ) {
        $changedFields = [];

        // Jika ada old & new values, identify field yang berubah
        if ($oldValues && $newValues) {
            foreach ($newValues as $field => $newValue) {
                $oldValue = $oldValues[$field] ?? null;
                if ($oldValue != $newValue) {
                    $changedFields[] = $field;
                }
            }
        }

        // Create audit log entry
        AuditLog::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()?->name ?? 'System',
            'table_name' => $model->getTable(),
            'record_id' => $model->id,
            'action' => $action,
            'old_values' => $oldValues ? json_encode($oldValues) : null,
            'new_values' => $newValues ? json_encode($newValues) : null,
            'changed_fields' => !empty($changedFields) ? json_encode($changedFields) : null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'description' => $this->generateDescription($model, $action, $changedFields),
        ]);
    }

    /**
     * Generate human-readable description untuk audit log
     */
    private function generateDescription(Model $model, string $action, array $changedFields): string
    {
        $modelName = class_basename($model);

        switch ($action) {
            case 'CREATE':
                return "$modelName baru (ID: {$model->id}) dibuat";
            
            case 'UPDATE':
                $fields = implode(', ', $changedFields) ?: 'several fields';
                return "$modelName (ID: {$model->id}) diupdate: $fields";
            
            case 'DELETE':
                return "$modelName (ID: {$model->id}) dihapus";
            
            case 'RESTORE':
                return "$modelName (ID: {$model->id}) dipulihkan";
            
            default:
                return "$modelName (ID: {$model->id}) $action";
        }
    }

    /**
     * Get audit history untuk specific model/record
     * Usage: $history = $auditService->getHistory(Customer::class, $customerId);
     */
    public function getHistory(string $modelClass, int $recordId)
    {
        $tableName = app($modelClass)->getTable();

        return AuditLog::where('table_name', $tableName)
            ->where('record_id', $recordId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get all audit logs untuk user tertentu
     */
    public function getUserActivity(int $userId, $limit = 50)
    {
        return AuditLog::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get all changes untuk specific table
     */
    public function getTableHistory(string $tableName, $limit = 100)
    {
        return AuditLog::where('table_name', $tableName)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Compare two versions of a record
     * Shows exactly apa yang berubah
     */
    public function compareVersions(int $auditLogId)
    {
        $log = AuditLog::find($auditLogId);
        
        if (!$log) {
            return null;
        }

        $oldValues = json_decode($log->old_values, true) ?? [];
        $newValues = json_decode($log->new_values, true) ?? [];

        return [
            'action' => $log->action,
            'timestamp' => $log->created_at,
            'user' => $log->user_name,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'changed_fields' => json_decode($log->changed_fields, true) ?? [],
        ];
    }

    /**
     * Get recent activity across all tables (for dashboard)
     */
    public function getRecentActivity($limit = 20)
    {
        return AuditLog::orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }
}
