@extends('layouts.app')

@section('title', 'Service Orders')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Service Orders</li>
@endsection

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 font-weight-bold text-slate-800">Daftar Service Order (Work Order)</h1>
            <p class="text-muted mb-0" style="font-size: 14px;">Kelola pengerjaan service dan pelacakan unit masuk</p>
        </div>
        <a href="{{ route('service-orders.create') }}" class="btn btn-primary" style="background: #10b981; border: none; border-radius: 8px;">
            <i class="ti ti-plus"></i> Buat Work Order (WO)
        </a>
    </div>

    <!-- Quick Stats Header -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card p-3" style="border-radius: 10px; border: 1px solid #e2e8f0; background: #fffbeb;">
                <span class="text-muted d-block" style="font-size: 12px; font-weight: 500;">Antrean PENDING</span>
                <span class="h3 font-weight-bold text-warning mb-0">{{ $stats['pending'] }}</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3" style="border-radius: 10px; border: 1px solid #e2e8f0; background: #f0f9ff;">
                <span class="text-muted d-block" style="font-size: 12px; font-weight: 500;">Sedang DIKERJAKAN</span>
                <span class="h3 font-weight-bold text-info mb-0">{{ $stats['in_progress'] }}</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3" style="border-radius: 10px; border: 1px solid #e2e8f0; background: #ecfdf5;">
                <span class="text-muted d-block" style="font-size: 12px; font-weight: 500;">Selesai HARI INI</span>
                <span class="h3 font-weight-bold text-success mb-0">{{ $stats['completed_today'] }}</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3" style="border-radius: 10px; border: 1px solid #e2e8f0; background: #f8fafc;">
                <span class="text-muted d-block" style="font-size: 12px; font-weight: 500;">Estimasi Omzet HARI INI</span>
                <span class="h3 font-weight-bold text-dark mb-0">Rp {{ number_format($stats['revenue_today'], 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="card mb-4" style="border-radius: 12px; border: 1px solid #e2e8f0;">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('service-orders.index') }}">
                <div class="row g-3">
                    <div class="col-md-6">
                        <input 
                            type="text" 
                            name="search" 
                            class="form-control" 
                            placeholder="Cari nomor WO, nama customer, atau nomor telepon..."
                            value="{{ $search }}"
                        >
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="all" {{ $status == 'all' ? 'selected' : '' }}>Semua Status</option>
                            <option value="pending" {{ $status == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="in_progress" {{ $status == 'in_progress' ? 'selected' : '' }}>In Progress</option>
                            <option value="completed" {{ $status == 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="cancelled" {{ $status == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-outline-secondary w-100" style="border-radius: 8px; border-width: 1px; height: 41px;">
                            <i class="ti ti-search"></i> Cari WO
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- WO Table Card -->
    <div class="card" style="border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden;">
        <div class="table-responsive">
            <table class="table align-middle" style="margin: 0;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4" style="font-size: 13px;">No. WO</th>
                        <th style="font-size: 13px;">Customer & Telepon</th>
                        <th style="font-size: 13px;">Kendaraan</th>
                        <th style="font-size: 13px;">Deskripsi Masalah</th>
                        <th style="font-size: 13px;">Total Biaya</th>
                        <th style="font-size: 13px;">Status</th>
                        <th style="font-size: 13px;">Tanggal Buat</th>
                        <th class="text-end pe-4" style="font-size: 13px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($serviceOrders as $order)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td class="ps-4">
                            <strong>{{ $order->wo_number }}</strong>
                        </td>
                        <td>
                            <span class="d-block font-weight-semibold" style="font-size: 14px; color: #1e293b;">{{ $order->customer->name }}</span>
                            <span class="text-muted" style="font-size: 11px;">{{ $order->customer->phone }}</span>
                        </td>
                        <td>
                            <span class="d-block font-weight-medium" style="font-size: 13px; color: #334155;">{{ $order->vehicle->brand }} {{ $order->vehicle->model }}</span>
                            <span class="badge bg-dark" style="font-size: 11px;">{{ $order->vehicle->plate_number }}</span>
                        </td>
                        <td style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            <span style="font-size: 13px; color: #475569;">{{ $order->issue_description }}</span>
                        </td>
                        <td class="font-weight-bold" style="font-size: 14px;">
                            Rp {{ number_format($order->total_cost, 0, ',', '.') }}
                        </td>
                        <td>
                            <span class="badge bg-{{ $order->status_color }}" style="font-size: 11px; font-weight: 500;">
                                {{ $order->status_label }}
                            </span>
                        </td>
                        <td class="text-muted" style="font-size: 13px;">
                            {{ $order->created_at->format('d M Y, H:i') }}
                        </td>
                        <td class="text-end pe-4">
                            <a href="{{ route('service-orders.show', $order) }}" class="btn btn-sm btn-outline-secondary" style="border-radius: 6px;">
                                <i class="ti ti-eye"></i> Detail
                            </a>
                            @if($order->status === 'pending')
                            <form method="POST" action="{{ route('service-orders.destroy', $order) }}" style="display: inline;" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan WO ini?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius: 6px;">
                                    <i class="ti ti-trash"></i> Batal
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center p-4 text-muted" style="font-size: 13px;">
                            <i class="ti ti-settings-off d-block mb-2 text-muted-40" style="font-size: 32px;"></i>
                            Tidak ada data service order ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($serviceOrders->hasPages())
        <div class="card-footer bg-white border-0 p-3">
            {{ $serviceOrders->appends(request()->query())->links('pagination::bootstrap-5') }}
        </div>
        @endif
    </div>
</div>
@endsection
