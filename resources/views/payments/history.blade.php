@extends('layouts.app')

@section('title', 'Riwayat Pembayaran WO ' . $serviceOrder->wo_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('service-orders.index') }}" class="text-decoration-none text-muted">Service Orders</a></li>
    <li class="breadcrumb-item"><a href="{{ route('service-orders.show', $serviceOrder) }}" class="text-decoration-none text-muted">{{ $serviceOrder->wo_number }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">Riwayat Pembayaran</li>
@endsection

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 font-weight-bold text-slate-800">Riwayat Pembayaran WO: {{ $serviceOrder->wo_number }}</h1>
            <p class="text-muted mb-0" style="font-size: 14px;">Catatan lengkap seluruh transaksi kas masuk pada Work Order ini</p>
        </div>
        <a href="{{ route('service-orders.show', $serviceOrder) }}" class="btn btn-outline-secondary" style="border-radius: 8px;">
            <i class="ti ti-arrow-left"></i> Kembali ke WO
        </a>
    </div>

    <!-- Financial Stats Card -->
    <div class="card mb-4 border-0 shadow-sm" style="border-radius: 12px;">
        <div class="card-body p-4">
            <div class="row g-4 text-center">
                <div class="col-md-3">
                    <span class="text-muted d-block mb-1" style="font-size: 12px;">Total Tagihan WO</span>
                    <span class="h4 font-weight-bold text-dark mb-0">Rp {{ number_format($serviceOrder->total_cost, 0, ',', '.') }}</span>
                </div>
                <div class="col-md-3">
                    <span class="text-muted d-block mb-1" style="font-size: 12px;">Total yang Telah Dibayar</span>
                    <span class="h4 font-weight-bold text-success mb-0">Rp {{ number_format($serviceOrder->amount_paid, 0, ',', '.') }}</span>
                </div>
                <div class="col-md-3">
                    <span class="text-muted d-block mb-1" style="font-size: 12px;">Sisa Tagihan (Due)</span>
                    <span class="h4 font-weight-bold text-danger mb-0">Rp {{ number_format($serviceOrder->remaining_amount, 0, ',', '.') }}</span>
                </div>
                <div class="col-md-3">
                    <span class="text-muted d-block mb-1" style="font-size: 12px;">Status Pelunasan</span>
                    <div class="mt-1">
                        @if($serviceOrder->is_paid)
                            <span class="badge bg-success py-2 px-3" style="border-radius: 6px; font-size: 12px;">LUNAS</span>
                        @else
                            <span class="badge bg-danger py-2 px-3" style="border-radius: 6px; font-size: 12px;">BELUM LUNAS</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payments Table Card -->
    <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white py-3" style="border-bottom: 1px solid #f1f5f9;">
            <h5 class="mb-0 font-weight-bold text-dark">Daftar Kuitansi / Pembayaran Masuk</h5>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0" style="font-size: 14px;">
                <thead class="table-light text-muted" style="font-size: 12px; text-transform: uppercase;">
                    <tr>
                        <th class="ps-4">No. Kuitansi / Ref</th>
                        <th>Waktu Bayar</th>
                        <th>Metode</th>
                        <th class="text-end">Jumlah Bayar</th>
                        <th>Petugas Penerima</th>
                        <th>Catatan</th>
                        <th class="text-end pe-4">Kuitansi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td class="ps-4">
                            <strong>{{ $payment->reference }}</strong>
                        </td>
                        <td class="text-muted">
                            {{ $payment->paid_at->format('d M Y, H:i') }}
                        </td>
                        <td>
                            <span class="badge bg-light text-dark text-capitalize" style="font-size: 12px;">
                                {{ $payment->method }}
                            </span>
                        </td>
                        <td class="text-end font-weight-bold text-success">
                            Rp {{ number_format($payment->amount, 0, ',', '.') }}
                        </td>
                        <td class="text-muted">
                            {{ $payment->receivedBy->name ?? 'System' }}
                        </td>
                        <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" class="text-muted">
                            {{ $payment->notes ?? '-' }}
                        </td>
                        <td class="text-end pe-4">
                            <a href="{{ asset('storage/receipts/receipt_RCP-' . $payment->id . '.pdf') }}" target="_blank" class="btn btn-sm btn-outline-dark" style="border-radius: 6px;">
                                <i class="ti ti-download"></i> Cetak PDF
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            Belum ada pembayaran terekam untuk Work Order ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
