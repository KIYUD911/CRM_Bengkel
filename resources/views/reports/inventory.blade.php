@extends('layouts.app')

@section('title', 'Laporan Valuasi Inventori')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('reports.dashboard') }}" class="text-decoration-none text-muted">Dashboard Analytics</a></li>
    <li class="breadcrumb-item active" aria-current="page">Laporan Valuasi Inventori</li>
@endsection

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 font-weight-bold text-slate-800">Laporan Valuasi Aset Inventori</h1>
            <p class="text-muted mb-0" style="font-size: 14px;">Tinjau nilai valuasi aset dari persediaan katalog spare part bengkel</p>
        </div>
        <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary" style="border-radius: 8px;">
            <i class="ti ti-package"></i> Buka Manajemen Inventori
        </a>
    </div>

    <!-- Summary Statistics Grid -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card p-3 border-0 shadow-sm bg-white" style="border-radius: 12px;">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-light rounded text-muted" style="font-size: 24px;">
                        <i class="ti ti-box"></i>
                    </div>
                    <div>
                        <span class="text-muted d-block" style="font-size: 13px; font-weight: 500;">Jumlah Item Terkatalog</span>
                        <span class="h3 font-weight-bold text-dark mb-0">{{ $summary['total_items'] }} Barang</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3 border-0 shadow-sm bg-white" style="border-radius: 12px;">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-success-subtle rounded text-success" style="font-size: 24px;">
                        <i class="ti ti-coin"></i>
                    </div>
                    <div>
                        <span class="text-muted d-block" style="font-size: 13px; font-weight: 500;">Total Valuasi Nilai Barang</span>
                        <span class="h3 font-weight-bold text-success mb-0">Rp {{ number_format($summary['total_value'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3 border-0 shadow-sm bg-white" style="border-radius: 12px;">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 bg-danger-subtle rounded text-danger" style="font-size: 24px;">
                        <i class="ti ti-alert-triangle"></i>
                    </div>
                    <div>
                        <span class="text-muted d-block" style="font-size: 13px; font-weight: 500;">Banyak Item Rendah Stok</span>
                        <span class="h3 font-weight-bold text-danger mb-0">{{ $summary['low_stock_count'] }} Barang</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Inventory Valuation Table -->
    <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white py-3 border-0" style="border-bottom: 1px solid #f1f5f9;">
            <h5 class="mb-0 font-weight-bold text-dark">Rincian Valuasi Stok Barang</h5>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0" style="font-size: 14px;">
                <thead class="table-light text-muted" style="font-size: 12px; text-transform: uppercase;">
                    <tr>
                        <th class="ps-4">Nama Spare Part</th>
                        <th class="text-center">Stok Tersedia</th>
                        <th class="text-end">Harga Jual Satuan</th>
                        <th class="text-end">Total Nilai Aset (Valuasi)</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($inventory as $row)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td class="ps-4">
                            <strong>{{ $row['part_name'] }}</strong>
                        </td>
                        <td class="text-center font-weight-semibold">
                            {{ $row['quantity'] }}
                        </td>
                        <td class="text-end font-weight-medium">
                            Rp {{ number_format($row['unit_price'], 0, ',', '.') }}
                        </td>
                        <td class="text-end text-success font-weight-bold">
                            Rp {{ number_format($row['total_value'], 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            @if($row['status'] === 'Low Stock')
                                <span class="badge bg-warning text-dark" style="font-size: 11px; font-weight: 500;">Stok Rendah</span>
                            @else
                                <span class="badge bg-success" style="font-size: 11px; font-weight: 500;">OK</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            Tidak ada barang terdaftar dalam inventori.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
