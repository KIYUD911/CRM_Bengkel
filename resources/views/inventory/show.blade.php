@extends('layouts.app')

@section('title', 'Detail Barang: ' . $inventory->part_name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('inventory.index') }}" class="text-decoration-none text-muted">Inventory</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $inventory->part_name }}</li>
@endsection

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h1 class="h3 mb-0 font-weight-bold text-slate-800">{{ $inventory->part_name }}</h1>
                @if($inventory->quantity <= 0)
                    <span class="badge bg-danger py-2 px-3" style="font-size: 13px; font-weight: 500; border-radius: 6px;">Stok Habis</span>
                @elseif($inventory->is_low_stock)
                    <span class="badge bg-warning text-dark py-2 px-3" style="font-size: 13px; font-weight: 500; border-radius: 6px;">Low Stock (Batas: {{ $inventory->min_stock }})</span>
                @else
                    <span class="badge bg-success py-2 px-3" style="font-size: 13px; font-weight: 500; border-radius: 6px;">Stok Aman</span>
                @endif
            </div>
            <p class="text-muted mb-0 mt-1" style="font-size: 14px;">{{ $inventory->description ?? 'Tidak ada deskripsi rincian barang.' }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary" style="border-radius: 8px;">
                <i class="ti ti-arrow-left"></i> Kembali
            </a>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#restockModal" style="background: #10b981; border: none; border-radius: 8px;">
                <i class="ti ti-plus"></i> Restock Barang
            </button>
        </div>
    </div>

    <!-- Quick Stats Row -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card p-3 border-0 shadow-sm text-center bg-white" style="border-radius: 12px;">
                <span class="text-muted d-block mb-1" style="font-size: 12px;">Stok Saat Ini</span>
                <span class="h4 font-weight-bold text-dark mb-0">{{ $inventory->quantity }} unit</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3 border-0 shadow-sm text-center bg-white" style="border-radius: 12px;">
                <span class="text-muted d-block mb-1" style="font-size: 12px;">Harga Satuan</span>
                <span class="h4 font-weight-bold text-dark mb-0">Rp {{ number_format($inventory->unit_price, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3 border-0 shadow-sm text-center bg-white" style="border-radius: 12px;">
                <span class="text-muted d-block mb-1" style="font-size: 12px;">Total Nilai Persediaan</span>
                <span class="h4 font-weight-bold text-success mb-0">Rp {{ number_format($inventory->total_value, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3 border-0 shadow-sm text-center bg-white" style="border-radius: 12px;">
                <span class="text-muted d-block mb-1" style="font-size: 12px;">Stok Minimum</span>
                <span class="h4 font-weight-bold text-warning mb-0">{{ $inventory->min_stock }} unit</span>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Stock Movement History (Left) -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white py-3" style="border-bottom: 1px solid #f1f5f9;">
                    <h5 class="mb-0 font-weight-bold text-dark">Riwayat Pergerakan Stok</h5>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="font-size: 14px;">
                        <thead class="table-light text-muted" style="font-size: 12px; text-transform: uppercase;">
                            <tr>
                                <th class="ps-4">Waktu</th>
                                <th class="text-center">Tipe</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Harga Satuan</th>
                                <th>Petugas</th>
                                <th class="pe-4">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movements as $m)
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td class="ps-4 text-muted">
                                    {{ $m->created_at->format('d M Y, H:i') }}
                                </td>
                                <td class="text-center">
                                    @if($m->type === 'in')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle py-1.5 px-2" style="font-weight: 600; font-size: 11px;">
                                            <i class="ti ti-arrow-up-right"></i> MASUK
                                        </span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle py-1.5 px-2" style="font-weight: 600; font-size: 11px;">
                                            <i class="ti ti-arrow-down-left"></i> KELUAR
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center font-weight-semibold">
                                    {{ $m->quantity }}
                                </td>
                                <td class="text-end text-dark">
                                    Rp {{ number_format($m->unit_price, 0, ',', '.') }}
                                </td>
                                <td class="text-muted">
                                    {{ $m->user->name ?? 'System' }}
                                </td>
                                <td class="pe-4 text-slate-700" style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    {{ $m->notes ?? '-' }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    Belum ada log pergerakan stok untuk barang ini.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Usage in Work Orders (Right) -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white py-3" style="border-bottom: 1px solid #f1f5f9;">
                    <h5 class="mb-0 font-weight-bold text-dark">Penggunaan di WO Terbaru</h5>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse($recentUsage as $usage)
                        <li class="list-group-item p-3 bg-white" style="border-bottom: 1px solid #f1f5f9;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <a href="{{ route('service-orders.show', $usage->serviceOrder) }}" class="font-weight-bold text-decoration-none" style="font-size: 14px; color: #1e293b;">
                                    {{ $usage->serviceOrder->wo_number }}
                                </a>
                                <span class="badge bg-light text-dark">{{ $usage->quantity_used }} unit</span>
                            </div>
                            <div class="text-muted mb-1" style="font-size: 13px;">
                                {{ $usage->serviceOrder->customer->name }} - {{ $usage->serviceOrder->vehicle->plate_number }}
                            </div>
                            <div class="d-flex justify-content-between text-muted" style="font-size: 11px;">
                                <span>{{ $usage->created_at->format('d M Y, H:i') }}</span>
                                <span>Jasa: Rp {{ number_format($usage->labor_cost, 0) }}</span>
                            </div>
                        </li>
                        @empty
                        <li class="list-group-item p-4 text-center text-muted bg-white" style="border: none;">
                            Barang ini belum pernah digunakan pada Work Order manapun.
                        </li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Restock Modal -->
<div class="modal fade" id="restockModal" tabindex="-1" aria-labelledby="restockModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: none;">
            <div class="modal-header bg-white py-3" style="border-bottom: 1px solid #f1f5f9;">
                <h5 class="modal-title font-weight-bold text-dark" id="restockModalLabel">Restock Spare Part</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('inventory.restock', $inventory) }}">
                @csrf
                <div class="modal-body p-4">
                    <p class="text-muted" style="font-size: 13px;">Gunakan formulir ini untuk mencatat penambahan stok barang hasil dari pembelian/restock baru.</p>
                    
                    <div class="mb-3">
                        <label for="quantity" class="form-label font-weight-semibold" style="font-size: 14px;">Jumlah (Qty) Masuk <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" id="quantity" class="form-control" value="1" min="1" required>
                    </div>

                    <div class="mb-3">
                        <label for="unit_price" class="form-label font-weight-semibold" style="font-size: 14px;">Harga Jual Satuan Baru (Rp)</label>
                        <input type="number" name="unit_price" id="unit_price" class="form-control" value="{{ intval($inventory->unit_price) }}" min="0" placeholder="Kosongkan jika harga tidak berubah">
                        <div class="form-text text-muted" style="font-size: 11px;">Jika diisi, harga satuan barang di katalog akan diperbarui ke harga baru ini.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-3 d-flex justify-content-end gap-2" style="border-top: 1px solid #f1f5f9;">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" style="background: #10b981; border: none; font-weight: 500;">
                        Simpan Restock
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
