<?php

namespace App\Services;

use App\Models\ServiceOrder;
use App\Models\Payment;
use App\Exceptions\InvalidPaymentException;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        protected AuditTrailService $auditService
    ) {}

    /**
     * Record payment for service order
     */
    public function recordPayment(
        ServiceOrder $serviceOrder,
        float $amount,
        string $method = 'cash',
        string $reference = null,
        string $notes = null
    ): Payment {
        return DB::transaction(function () use ($serviceOrder, $amount, $method, $reference, $notes) {
            // Validate amount
            if ($amount <= 0) {
                throw new InvalidPaymentException("Nominal pembayaran harus lebih besar dari Rp 0.");
            }

            $remaining = $serviceOrder->remaining_amount;
            if ($amount > $remaining && $remaining > 0) {
                throw new InvalidPaymentException(
                    "Nominal pembayaran (Rp " . number_format($amount, 0, ',', '.') . ") melebihi sisa tagihan (Rp " . number_format($remaining, 0, ',', '.') . ")."
                );
            }

            // Capture old WO amount_paid
            $oldValues = $serviceOrder->only(['amount_paid']);

            // Create payment reference if empty
            if (empty($reference)) {
                if ($amount >= $remaining) {
                    $reference = $this->generateInvoiceNumber();
                } else {
                    $reference = $this->generateReceiptNumber();
                }
            }

            // Create payment record
            $payment = Payment::create([
                'service_order_id' => $serviceOrder->id,
                'received_by' => auth()->id() ?? 1, // Fallback for CLI/tests
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
                'status' => 'completed',
                'paid_at' => now(),
                'notes' => $notes,
            ]);

            // Update service order amount_paid
            $serviceOrder->recordPayment($amount);

            // Log update in AuditTrail for ServiceOrder
            $this->auditService->log(
                $serviceOrder,
                'UPDATE',
                $oldValues,
                $serviceOrder->only(['amount_paid'])
            );

            // Log creation of Payment
            $this->auditService->log($payment, 'CREATE', null, [
                'wo_number' => $serviceOrder->wo_number,
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
            ]);

            return $payment;
        });
    }

    /**
     * Generate invoice details
     */
    public function generateInvoice(ServiceOrder $serviceOrder): array
    {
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
     * Generate receipt details (simplified invoice)
     */
    public function generateReceipt(Payment $payment): array
    {
        $serviceOrder = $payment->serviceOrder;

        return [
            'receipt_number' => $payment->reference ?? $this->generateReceiptNumber(),
            'receipt_date' => $payment->paid_at,
            'wo_number' => $serviceOrder->wo_number,
            'customer_name' => $serviceOrder->customer->name,
            'customer_phone' => $serviceOrder->customer->phone,
            'amount_paid' => $payment->amount,
            'method' => $payment->method,
            'received_by' => $payment->receivedBy?->name ?? 'System',
        ];
    }

    /**
     * Get payment history for service order
     */
    public function getPaymentHistory(ServiceOrder $serviceOrder)
    {
        return $serviceOrder->payments()
            ->with('receivedBy')
            ->latest()
            ->get();
    }

    /**
     * Generate unique invoice number
     */
    private function generateInvoiceNumber(): string
    {
        $date = now()->format('Ymd');
        $lastInvoice = Payment::where('reference', 'like', 'INV-%')->orderBy('id', 'desc')->first();
        $nextNumber = $lastInvoice ? ((int)substr($lastInvoice->reference, -4)) + 1 : 1;
        return 'INV-' . $date . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate unique receipt number
     */
    private function generateReceiptNumber(): string
    {
        $date = now()->format('Ymd');
        $lastReceipt = Payment::where('reference', 'like', 'RCP-%')->orderBy('id', 'desc')->first();
        $nextNumber = $lastReceipt ? ((int)substr($lastReceipt->reference, -4)) + 1 : 1;
        return 'RCP-' . $date . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
