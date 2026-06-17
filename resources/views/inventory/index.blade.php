@extends('layouts.app')

@section('title', 'Manajemen Inventori')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Inventory</li>
@endsection

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 font-weight-bold text-slate-800">Manajemen Inventori & Stok</h1>
            <p class="text-muted mb-0" style="font-size: 14px;">Pantau level persediaan spare part dan riwayat pergerakan stok</p>
        </div>
        <a href="{{ route('inventory.create') }}" class="btn btn-primary" style="background: #10b981; border: none; border-radius: 8px;">
            <i class="ti ti-plus"></i> Tambah Spare Part
        </a>
    </div>

    <!-- Stats Dashboard -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card p-3 border-0 shadow-sm" style="border-radius: 12px; background: #fff;">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-light rounded" style="color: #64748b; font-size: 24px;">
                        <i class="ti ti-box"></i>
                    </div>
                    <div>
                        <span class="text-muted d-block" style="font-size: 13px; font-weight: 500;">Total Item Barang</span>
                        <span class="h3 font-weight-bold text-dark mb-0">{{ $stats['total_items'] }}</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3 border-0 shadow-sm" style="border-radius: 12px; background: #fff;">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-danger-subtle rounded text-danger" style="font-size: 24px;">
                        <i class="ti ti-alert-triangle"></i>
                    </div>
                    <div>
                        <span class="text-muted d-block" style="font-size: 13px; font-weight: 500;">Stok Menipis (Low Stock)</span>
                        <span class="h3 font-weight-bold text-danger mb-0">{{ $stats['low_stock_count'] }}</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3 border-0 shadow-sm" style="border-radius: 12px; background: #fff;">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-success-subtle rounded text-success" style="font-size: 24px;">
                        <i class="ti ti-coin"></i>
                    </div>
                    <div>
                        <span class="text-muted d-block" style="font-size: 13px; font-weight: 500;">Total Nilai Inventori</span>
                        <span class="h3 font-weight-bold text-success mb-0">Rp {{ number_format($stats['total_value'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="card mb-4 border-0 shadow-sm" style="border-radius: 12px;">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('inventory.index') }}">
                <div class="row g-3">
                    <div class="col-md-6">
                        <input 
                            type="text" 
                            name="search" 
                            class="form-control" 
                            placeholder="Cari nama barang atau deskripsi..."
                            value="{{ $search }}"
                        >
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="all" {{ $status == 'all' ? 'selected' : '' }}>Semua Status</option>
                            <option value="low" {{ $status == 'low' ? 'selected' : '' }}>Stok Menipis (Low Stock)</option>
                            <option value="out" {{ $status == 'out' ? 'selected' : '' }}>Stok Habis (Out of Stock)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-outline-secondary w-100" style="border-radius: 8px; border-width: 1px; height: 41px;">
                            <i class="ti ti-search"></i> Filter Barang
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Inventory Table -->
    <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
        <div class="table-responsive">
            <table class="table align-middle" style="margin: 0; font-size: 14px;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4" style="font-size: 13px;">Nama Barang</th>
                        <th style="font-size: 13px;">Deskripsi</th>
                        <th class="text-center" style="font-size: 13px;">Stok Tersedia</th>
                        <th class="text-center" style="font-size: 13px;">Batas Min</th>
                        <th class="text-end" style="font-size: 13px;">Harga Satuan</th>
                        <th class="text-end" style="font-size: 13px;">Total Nilai</th>
                        <th style="font-size: 13px;">Status</th>
                        <th class="text-end pe-4" style="font-size: 13px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($inventory as $item)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td class="ps-4">
                            <strong>{{ $item->part_name }}</strong>
                        </td>
                        <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" class="text-muted">
                            {{ $item->description ?? '-' }}
                        </td>
                        <td class="text-center font-weight-semibold">
                            {{ $item->quantity }}
                        </td>
                        <td class="text-center text-muted">
                            {{ $item->min_stock }}
                        </td>
                        <td class="text-end font-weight-medium">
                            Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                        </td>
                        <td class="text-end text-success font-weight-medium">
                            Rp {{ number_format($item->total_value, 0, ',', '.') }}
                        </td>
                        <td>
                            @if($item->quantity <= 0)
                                <span class="badge bg-danger" style="font-size: 11px; font-weight: 500;">Habis</span>
                            @elseif($item->is_low_stock)
                                <span class="badge bg-warning text-dark" style="font-size: 11px; font-weight: 500;">Low Stock</span>
                            @else
                                <span class="badge bg-success" style="font-size: 11px; font-weight: 500;">Tersedia</span>
                            @endif
                        </td>
                        <td class="text-end pe-4">
                            <a href="{{ route('inventory.show', $item) }}" class="btn btn-sm btn-outline-secondary" style="border-radius: 6px;">
                                <i class="ti ti-history"></i> Riwayat & Restock
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center p-4 text-muted" style="font-size: 13px;">
                            <i class="ti ti-package-off d-block mb-2 text-muted" style="font-size: 32px;"></i>
                            Tidak ada spare part ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($inventory->hasPages())
        <div class="card-footer bg-white border-0 p-3">
            {{ $inventory->appends(request()->query())->links('pagination::bootstrap-5') }}
        </div>
        @endif
    </div>
</div>
@endsection
