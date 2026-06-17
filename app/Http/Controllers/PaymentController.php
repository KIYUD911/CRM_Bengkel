<?php

namespace App\Http\Controllers;

use App\Models\ServiceOrder;
use App\Services\PaymentService;
use App\Services\ExportService;
use App\Exceptions\InvalidPaymentException;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService,
        protected ExportService $exportService
    ) {}

    /**
     * Show record payment form
     */
    public function create(ServiceOrder $serviceOrder)
    {
        if ($serviceOrder->status !== 'completed') {
            return back()->with('error', 'Status pekerjaan service harus "completed" sebelum menerima pembayaran!');
        }

        $invoice = $this->paymentService->generateInvoice($serviceOrder);

        return view('payments.record', compact('serviceOrder', 'invoice'));
    }

    /**
     * Record a payment
     */
    public function store(ServiceOrder $serviceOrder, Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:cash,transfer,card,check',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $payment = $this->paymentService->recordPayment(
                $serviceOrder,
                (float)$validated['amount'],
                $validated['method'],
                $validated['reference'] ?? null,
                $validated['notes'] ?? null
            );

            // Generate receipt PDF and store path
            $receiptPath = $this->exportService->generateReceipt($payment);

            return redirect()
                ->route('service-orders.show', $serviceOrder)
                ->with('success', 'Pembayaran berhasil dicatat!')
                ->with('receipt_path', $receiptPath);
        } catch (InvalidPaymentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Download Invoice as PDF
     */
    public function downloadInvoice(ServiceOrder $serviceOrder)
    {
        $invoice = $this->paymentService->generateInvoice($serviceOrder);
        
        return $this->exportService->generateInvoice($invoice);
    }

    /**
     * Show payments history list
     */
    public function history(ServiceOrder $serviceOrder)
    {
        $payments = $this->paymentService->getPaymentHistory($serviceOrder);

        return view('payments.history', compact('serviceOrder', 'payments'));
    }
}
