<?php

namespace App\Services;

use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class ExportService
{
    /**
     * Generate invoice PDF and download on-the-fly
     */
    public function generateInvoice(array $invoiceData)
    {
        $pdf = Pdf::loadView('exports.invoice', ['invoice' => $invoiceData]);

        $filename = 'invoice_' . $invoiceData['invoice_number'] . '.pdf';
        
        return $pdf->download($filename);
    }

    /**
     * Generate receipt PDF and save to storage
     */
    public function generateReceipt(Payment $payment)
    {
        $receipt = [
            'receipt_number' => 'RCP-' . $payment->id,
            'date' => $payment->paid_at,
            'wo_number' => $payment->serviceOrder->wo_number,
            'customer_name' => $payment->serviceOrder->customer->name,
            'customer_phone' => $payment->serviceOrder->customer->phone,
            'amount_paid' => $payment->amount,
            'method' => $payment->method,
            'received_by' => $payment->receivedBy?->name ?? 'System',
        ];

        $pdf = Pdf::loadView('exports.receipt', ['receipt' => $receipt]);

        $filename = 'receipt_' . $receipt['receipt_number'] . '.pdf';
        $path = 'receipts/' . $filename;

        // Ensure the directory exists
        Storage::disk('public')->makeDirectory('receipts');
        
        // Save the PDF file to storage/app/public/receipts/
        Storage::disk('public')->put($path, $pdf->output());

        return $path;
    }

    /**
     * Export reports natively to Excel-compatible CSV format
     */
    public function exportToExcel(string $reportType, array $data)
    {
        $filename = $reportType . '_' . now()->format('Y-m-d-His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function() use ($data) {
            $file = fopen('php://output', 'w');
            
            // Add UTF-8 BOM to support Indonesian characters in Excel
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            if (!empty($data)) {
                // Write header row
                fputcsv($file, array_keys($data[0]));
                
                // Write data rows
                foreach ($data as $row) {
                    fputcsv($file, $row);
                }
            } else {
                fputcsv($file, ['No data found']);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
