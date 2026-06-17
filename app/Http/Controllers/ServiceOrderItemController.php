<?php

namespace App\Http\Controllers;

use App\Models\ServiceOrderItem;
use App\Services\ServiceOrderService;

class ServiceOrderItemController extends Controller
{
    public function __construct(
        protected ServiceOrderService $serviceOrderService
    ) {}

    /**
     * Remove a part item from a service order
     */
    public function destroy(ServiceOrderItem $item)
    {
        $serviceOrder = $item->serviceOrder;
        
        // Only allow part removal if WO is pending or in progress
        if ($serviceOrder->status === 'completed' || $serviceOrder->status === 'cancelled') {
            return back()->with('error', 'Tidak dapat menghapus spare part pada WO yang sudah selesai atau batal!');
        }

        $this->serviceOrderService->removePart($serviceOrder, $item);

        return redirect()
            ->route('service-orders.show', $serviceOrder)
            ->with('success', 'Spare part berhasil dihapus dari daftar pemakaian!');
    }
}
