@extends('layouts.app')

@section('title', 'Detail Work Order ' . $serviceOrder->wo_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('service-orders.index') }}" class="text-decoration-none text-muted">Service Orders</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $serviceOrder->wo_number }}</li>
@endsection

@section('content')
<div class="container-fluid py-4">
    <!-- Header Summary -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h1 class="h3 mb-0 font-weight-bold text-slate-800">Work Order: {{ $serviceOrder->wo_number }}</h1>
                <span class="badge bg-{{ $serviceOrder->status_color }} py-2 px-3" style="font-size: 13px; font-weight: 600; border-radius: 6px;">
                    {{ $serviceOrder->status_label }}
                </span>
            </div>
            <p class="text-muted mb-0 mt-1" style="font-size: 14px;">
                Dibuat oleh: <strong>{{ $serviceOrder->createdBy->name ?? 'System' }}</strong> pada {{ $serviceOrder->created_at->format('d M Y, H:i') }}
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('service-orders.index') }}" class="btn btn-outline-secondary" style="border-radius: 8px;">
                <i class="ti ti-arrow-left"></i> Kembali
            </a>
            @if($serviceOrder->status === 'completed')
                <a href="{{ route('payments.download-invoice', $serviceOrder) }}" class="btn btn-outline-dark" style="border-radius: 8px;">
                    <i class="ti ti-download"></i> Cetak Invoice PDF
                </a>
            @endif
        </div>
    </div>

    <!-- Main Grid -->
    <div class="row g-4">
        <!-- Left Side: WO Details, Parts & Payments -->
        <div class="col-lg-8">
            <!-- Details Card -->
            <div class="card mb-4 border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-body p-4">
                    <h5 class="font-weight-bold mb-3 text-dark">Detail Pekerjaan</h5>
                    
                    <div class="mb-4">
                        <label class="text-muted d-block mb-1" style="font-size: 13px; font-weight: 500;">Deskripsi Masalah / Keluhan:</label>
                        <div class="p-3 bg-light rounded" style="font-size: 14px; color: #334155; border-left: 4px solid #f59e0b;">
                            {{ $serviceOrder->issue_description }}
                        </div>
                    </div>

                    @if($serviceOrder->status === 'completed')
                    <div>
                        <label class="text-muted d-block mb-1" style="font-size: 13px; font-weight: 500;">Solusi / Deskripsi Pengerjaan:</label>
                        <div class="p-3 bg-light rounded" style="font-size: 14px; color: #334155; border-left: 4px solid #10b981;">
                            {{ $serviceOrder->solution_description }}
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Spare Parts Used Card -->
            <div class="card mb-4 border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid #f1f5f9;">
                    <h5 class="mb-0 font-weight-bold text-dark">Rincian Penggunaan Spare Part & Jasa</h5>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="font-size: 14px;">
                        <thead class="table-light text-muted" style="font-size: 12px; text-transform: uppercase;">
                            <tr>
                                <th class="ps-4">Nama Part</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Harga Satuan</th>
                                <th class="text-end">Biaya Jasa</th>
                                <th class="text-end">Subtotal</th>
                                @if($serviceOrder->status === 'in_progress' || $serviceOrder->status === 'pending')
                                <th class="text-end pe-4">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($serviceOrder->items as $item)
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td class="ps-4">
                                    <strong>{{ $item->inventory->part_name }}</strong>
                                    @if($item->warranty_period_days > 0)
                                        <span class="d-block mt-1" style="font-size: 11px;">
                                            @if($item->is_under_warranty)
                                                <span class="badge bg-success-subtle text-success border border-success-subtle py-0.5 px-1.5" style="font-size: 10px; font-weight: 500;">
                                                    <i class="ti ti-shield-check"></i> Garansi ({{ $item->warranty_period_days }} hari - s/d {{ $item->warranty_expiry_date->format('d M Y') }})
                                                </span>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle py-0.5 px-1.5" style="font-size: 10px; font-weight: 500;">
                                                    <i class="ti ti-shield-x"></i> Garansi Habis (s/d {{ $item->warranty_expiry_date->format('d M Y') }})
                                                </span>
                                            @endif
                                        </span>
                                    @endif
                                </td>
                                <td class="text-center">{{ $item->quantity_used }}</td>
                                <td class="text-end">Rp {{ number_format($item->unit_price_at_time, 0, ',', '.') }}</td>
                                <td class="text-end text-muted">Rp {{ number_format($item->labor_cost, 0, ',', '.') }}</td>
                                <td class="text-end font-weight-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                @if($serviceOrder->status === 'in_progress' || $serviceOrder->status === 'pending')
                                <td class="text-end pe-4">
                                    <form method="POST" action="{{ route('service-order-items.destroy', $item) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus spare part ini dari pengerjaan? Stok akan dikembalikan.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger p-1" style="border-radius: 6px;" title="Hapus Part">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </form>
                                </td>
                                @endif
                            </tr>
                            @empty
                            <tr>
                                <td colspan="{{ $serviceOrder->status === 'in_progress' || $serviceOrder->status === 'pending' ? '6' : '5' }}" class="text-center py-4 text-muted">
                                    Belum ada spare part yang ditambahkan ke Work Order ini.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Financial Summary inside Card Footer -->
                <div class="card-footer bg-white p-4" style="border-top: 1px solid #f1f5f9;">
                    <div class="row justify-content-end">
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Total Spare Parts:</span>
                                <span class="font-weight-medium">Rp {{ number_format($serviceOrder->parts_cost, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Total Biaya Jasa:</span>
                                <span class="font-weight-medium">Rp {{ number_format($serviceOrder->labor_cost, 0, ',', '.') }}</span>
                            </div>
                            <hr class="my-2" style="border-color: #cbd5e1;">
                            <div class="d-flex justify-content-between">
                                <span class="text-dark font-weight-bold h6">Total Biaya:</span>
                                <span class="text-primary font-weight-bold h5 mb-0">Rp {{ number_format($serviceOrder->total_cost, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Summary Card (Only shown if completed) -->
            @if($serviceOrder->status === 'completed')
            <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center" style="border-bottom: 1px solid #f1f5f9;">
                    <h5 class="mb-0 font-weight-bold text-dark">Status Pembayaran</h5>
                    @if($serviceOrder->is_paid)
                        <span class="badge bg-success py-2 px-3" style="border-radius: 6px;">LUNAS</span>
                    @else
                        <span class="badge bg-danger py-2 px-3" style="border-radius: 6px;">BELUM LUNAS</span>
                    @endif
                </div>
                <div class="card-body p-4">
                    <div class="row g-4 mb-4">
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded text-center">
                                <span class="text-muted d-block mb-1" style="font-size: 12px;">Total Tagihan</span>
                                <span class="h5 font-weight-bold text-dark mb-0">Rp {{ number_format($serviceOrder->total_cost, 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded text-center">
                                <span class="text-muted d-block mb-1" style="font-size: 12px;">Telah Dibayar</span>
                                <span class="h5 font-weight-bold text-success mb-0">Rp {{ number_format($serviceOrder->amount_paid, 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded text-center">
                                <span class="text-muted d-block mb-1" style="font-size: 12px;">Sisa Tagihan</span>
                                <span class="h5 font-weight-bold text-danger mb-0">Rp {{ number_format($serviceOrder->remaining_amount, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            @if(!$serviceOrder->is_paid)
                                <a href="{{ route('payments.create', $serviceOrder) }}" class="btn btn-success" style="background: #10b981; border: none; border-radius: 8px; font-weight: 500;">
                                    <i class="ti ti-cash"></i> Catat Pembayaran
                                </a>
                            @endif
                        </div>
                        @if($serviceOrder->payments->count() > 0)
                            <a href="{{ route('payments.history', $serviceOrder) }}" class="btn btn-outline-secondary btn-sm" style="border-radius: 8px;">
                                <i class="ti ti-history"></i> Riwayat Pembayaran ({{ $serviceOrder->payments->count() }})
                            </a>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            <!-- Customer Feedback & Rating Card (Only shown if completed and paid) -->
            @if($serviceOrder->status === 'completed' && $serviceOrder->is_paid)
            <div class="card border-0 shadow-sm mt-4" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white py-3 border-0" style="border-bottom: 1px solid #f1f5f9;">
                    <h5 class="mb-0 font-weight-bold text-dark">Umpan Balik Pelanggan</h5>
                </div>
                <div class="card-body p-4">
                    @if($serviceOrder->rating)
                        <div class="mb-3">
                            <span class="text-muted d-block mb-1" style="font-size: 12px; font-weight: 500;">Rating Kepuasan:</span>
                            <div class="text-warning" style="font-size: 18px;">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="ti ti-star{{ $i <= $serviceOrder->rating ? '-filled' : '' }}"></i>
                                @endfor
                            </div>
                        </div>
                        @if($serviceOrder->customer_feedback)
                            <div>
                                <span class="text-muted d-block mb-1" style="font-size: 12px; font-weight: 500;">Ulasan / Komentar:</span>
                                <div class="p-3 bg-light rounded" style="font-size: 14px; color: #334155; border-left: 4px solid #10b981;">
                                    {{ $serviceOrder->customer_feedback }}
                                </div>
                            </div>
                        @endif
                    @else
                        <form method="POST" action="{{ route('service-orders.feedback', $serviceOrder) }}">
                            @csrf
                            <p class="text-muted" style="font-size: 13px;">Berikan rating kepuasan dan masukan pelanggan untuk transaksi service ini.</p>
                            
                            <div class="mb-3">
                                <label class="form-label font-weight-semibold d-block mb-2" style="font-size: 14px;">Tingkat Kepuasan Pelanggan</label>
                                <div class="d-flex gap-3">
                                    @for($i = 1; $i <= 5; $i++)
                                        <div class="form-check form-check-inline m-0">
                                            <input class="form-check-input" type="radio" name="rating" id="rating_{{ $i }}" value="{{ $i }}" {{ $i == 5 ? 'checked' : '' }} required>
                                            <label class="form-check-label font-weight-medium" for="rating_{{ $i }}" style="font-size: 14px; cursor: pointer;">
                                                {{ $i }} <i class="ti ti-star-filled text-warning"></i>
                                            </label>
                                        </div>
                                    @endfor
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="customer_feedback" class="form-label font-weight-semibold" style="font-size: 14px;">Ulasan / Masukan</label>
                                <textarea name="customer_feedback" id="customer_feedback" rows="3" class="form-control" placeholder="Masukkan ulasan atau masukan tambahan dari pelanggan..."></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100" style="background: #10b981; border: none; border-radius: 8px; font-weight: 500;">
                                Kirim Ulasan
                            </button>
                        </form>
                    @endif
                </div>
            </div>
            @endif
        </div>

        <!-- Right Side: Status/Actions & Customer/Vehicle Info -->
        <div class="col-lg-4">
            <!-- Status/Actions Card -->
            <div class="card mb-4 border-0 shadow-sm text-center p-4" style="border-radius: 12px; background: #fff;">
                <h6 class="text-muted font-weight-bold mb-3">Tindakan Work Order</h6>
                
                @if($serviceOrder->status === 'pending')
                    <p class="text-muted mb-4" style="font-size: 13px;">Unit service telah didaftarkan dan sedang mengantre untuk dikerjakan.</p>
                    <form method="POST" action="{{ route('service-orders.start', $serviceOrder) }}">
                        @csrf
                        <button type="submit" class="btn btn-info w-100 py-2.5" style="border-radius: 8px; font-weight: 600;">
                            <i class="ti ti-player-play"></i> Mulai Pengerjaan
                        </button>
                    </form>
                @elseif($serviceOrder->status === 'in_progress')
                    <p class="text-muted mb-4" style="font-size: 13px;">Unit sedang dalam proses pengerjaan oleh teknisi.</p>
                    <button class="btn btn-success w-100 py-2.5" data-bs-toggle="modal" data-bs-target="#completeServiceModal" style="border-radius: 8px; font-weight: 600;">
                        <i class="ti ti-circle-check"></i> Selesaikan Service
                    </button>
                @elseif($serviceOrder->status === 'completed')
                    <p class="text-success mb-2" style="font-weight: 600; font-size: 15px;">
                        <i class="ti ti-circle-check-filled"></i> Pekerjaan Telah Selesai
                    </p>
                    <span class="text-muted" style="font-size: 12px; display: block; margin-bottom: 20px;">
                        Diselesaikan pada {{ $serviceOrder->completed_at->format('d M Y, H:i') }}
                    </span>
                    @if($serviceOrder->is_paid)
                        <div class="alert alert-success m-0" style="font-size: 13px;">
                            Transaksi ini lunas dan selesai.
                        </div>
                    @else
                        <div class="alert alert-warning m-0" style="font-size: 13px;">
                            Menunggu pelunasan sisa tagihan.
                        </div>
                    @endif
                @elseif($serviceOrder->status === 'cancelled')
                    <p class="text-danger font-weight-semibold mb-0">
                        <i class="ti ti-circle-x-filled"></i> Work Order Dibatalkan
                    </p>
                @endif
            </div>

            <!-- Spare Part Addition Card (Shown if in_progress) -->
            @if($serviceOrder->status === 'in_progress')
            <div class="card mb-4 border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-header bg-white py-3" style="border-bottom: 1px solid #f1f5f9;">
                    <h6 class="mb-0 font-weight-bold text-dark">Tambah Penggunaan Spare Part</h6>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('service-orders.add-part', $serviceOrder) }}">
                        @csrf
                        <div class="mb-3">
                            <label for="inventory_id" class="form-label" style="font-size: 13px; font-weight: 500;">Pilih Barang</label>
                            <select name="inventory_id" id="inventory_id" class="form-select @error('inventory_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Barang --</option>
                                @foreach($availableInventory as $inv)
                                    <option value="{{ $inv->id }}" {{ old('inventory_id') == $inv->id ? 'selected' : '' }}>
                                        {{ $inv->part_name }} (Stok: {{ $inv->quantity }}) - Rp {{ number_format($inv->unit_price, 0) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('inventory_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="quantity_used" class="form-label" style="font-size: 13px; font-weight: 500;">Jumlah (Qty)</label>
                            <input type="number" name="quantity_used" id="quantity_used" class="form-control @error('quantity_used') is-invalid @enderror" value="{{ old('quantity_used', 1) }}" min="1" required>
                            @error('quantity_used')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="labor_cost" class="form-label" style="font-size: 13px; font-weight: 500;">Biaya Jasa Pasang (Rp)</label>
                            <input type="number" name="labor_cost" id="labor_cost" class="form-control @error('labor_cost') is-invalid @enderror" value="{{ old('labor_cost', 0) }}" min="0">
                            @error('labor_cost')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="warranty_period_days" class="form-label" style="font-size: 13px; font-weight: 500;">Masa Garansi (Hari)</label>
                            <input type="number" name="warranty_period_days" id="warranty_period_days" class="form-control @error('warranty_period_days') is-invalid @enderror" value="{{ old('warranty_period_days', 0) }}" min="0">
                            <div class="form-text text-muted" style="font-size: 11px;">Isi 0 jika tidak ada garansi.</div>
                            @error('warranty_period_days')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary w-100" style="background: #10b981; border: none; border-radius: 8px; font-weight: 500;">
                            <i class="ti ti-plus"></i> Tambah Part
                        </button>
                    </form>
                </div>
            </div>
            @endif

            <!-- Customer & Vehicle Info Card -->
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-header bg-white py-3" style="border-bottom: 1px solid #f1f5f9;">
                    <h6 class="mb-0 font-weight-bold text-dark">Informasi Pelanggan & Unit</h6>
                </div>
                <div class="card-body p-4">
                    <!-- Customer Details -->
                    <div class="mb-4 pb-3" style="border-bottom: 1px dashed #e2e8f0;">
                        <span class="text-uppercase text-muted d-block mb-2" style="font-size: 11px; font-weight: 600; letter-spacing: 0.5px;">Customer</span>
                        <a href="{{ route('customers.show', $serviceOrder->customer) }}" class="text-decoration-none h6 font-weight-bold text-slate-800 d-block mb-1">
                            {{ $serviceOrder->customer->name }}
                        </a>
                        <span class="text-muted d-block mb-1" style="font-size: 13px;"><i class="ti ti-phone"></i> {{ $serviceOrder->customer->phone }}</span>
                        @if($serviceOrder->customer->email)
                            <span class="text-muted d-block mb-1" style="font-size: 13px;"><i class="ti ti-mail"></i> {{ $serviceOrder->customer->email }}</span>
                        @endif
                        <span class="text-muted d-block" style="font-size: 13px;"><i class="ti ti-map-pin"></i> {{ $serviceOrder->customer->address }}</span>
                    </div>

                    <!-- Vehicle Details -->
                    <div>
                        <span class="text-uppercase text-muted d-block mb-2" style="font-size: 11px; font-weight: 600; letter-spacing: 0.5px;">Kendaraan</span>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted" style="font-size: 13px;">Merek / Model:</span>
                            <span class="font-weight-medium text-dark" style="font-size: 13px;">{{ $serviceOrder->vehicle->brand }} {{ $serviceOrder->vehicle->model }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted" style="font-size: 13px;">Nomor Polisi:</span>
                            <span class="badge bg-dark font-weight-semibold" style="font-size: 12px;">{{ $serviceOrder->vehicle->plate_number }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted" style="font-size: 13px;">Tahun Pembuatan:</span>
                            <span class="text-dark font-weight-medium" style="font-size: 13px;">{{ $serviceOrder->vehicle->year ?? '-' }}</span>
                        </div>
                        @if($serviceOrder->vehicle->color)
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted" style="font-size: 13px;">Warna:</span>
                            <span class="text-dark font-weight-medium" style="font-size: 13px;">{{ $serviceOrder->vehicle->color }}</span>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Complete Service Modal -->
@if($serviceOrder->status === 'in_progress')
<div class="modal fade" id="completeServiceModal" tabindex="-1" aria-labelledby="completeServiceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: none;">
            <div class="modal-header bg-white py-3" style="border-bottom: 1px solid #f1f5f9;">
                <h5 class="modal-title font-weight-bold text-dark" id="completeServiceModalLabel">Selesaikan Pekerjaan Service</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('service-orders.complete', $serviceOrder) }}">
                @csrf
                <div class="modal-body p-4">
                    <p class="text-muted" style="font-size: 13px;">Catat solusi, pengerjaan yang telah diselesaikan, atau detail reparasi pada kendaraan ini.</p>
                    <div class="mb-3">
                        <label for="solution_description" class="form-label font-weight-semibold" style="font-size: 14px;">Deskripsi Tindakan / Solusi <span class="text-danger">*</span></label>
                        <textarea name="solution_description" id="solution_description" rows="4" class="form-control" placeholder="Contoh: Mengganti oli mesin, membersihkan filter udara, dan menyetel rantai penggerak..." required minlength="5"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-3 d-flex justify-content-end gap-2" style="border-top: 1px solid #f1f5f9;">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" style="background: #10b981; border: none; font-weight: 500;">
                        Selesaikan Service
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
