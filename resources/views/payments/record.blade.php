@extends('layouts.app')

@section('title', 'Catat Pembayaran WO ' . $serviceOrder->wo_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('service-orders.index') }}" class="text-decoration-none text-muted">Service Orders</a></li>
    <li class="breadcrumb-item"><a href="{{ route('service-orders.show', $serviceOrder) }}" class="text-decoration-none text-muted">{{ $serviceOrder->wo_number }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">Catat Pembayaran</li>
@endsection

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 font-weight-bold text-slate-800">Catat Pembayaran</h1>
            <p class="text-muted mb-0" style="font-size: 14px;">Rekam penerimaan kas masuk dari pengerjaan service order</p>
        </div>
        <a href="{{ route('service-orders.show', $serviceOrder) }}" class="btn btn-outline-secondary" style="border-radius: 8px;">
            <i class="ti ti-arrow-left"></i> Kembali ke WO
        </a>
    </div>

    <!-- Main Grid layout -->
    <div class="row g-4">
        <!-- Left Side: Invoice Summary -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white py-3" style="border-bottom: 1px solid #f1f5f9;">
                    <h5 class="mb-0 font-weight-bold text-dark">Ringkasan Invoice #{{ $invoice['invoice_number'] }}</h5>
                </div>
                <div class="card-body p-4">
                    <!-- Customer & Vehicle info in rows -->
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <span class="text-uppercase text-muted d-block mb-1" style="font-size: 11px; font-weight: 600;">Pelanggan</span>
                            <strong>{{ $invoice['customer']->name }}</strong>
                            <div class="text-muted" style="font-size: 13px;">{{ $invoice['customer']->phone }}</div>
                            <div class="text-muted" style="font-size: 13px;">{{ $invoice['customer']->address }}</div>
                        </div>
                        <div class="col-md-6">
                            <span class="text-uppercase text-muted d-block mb-1" style="font-size: 11px; font-weight: 600;">Kendaraan</span>
                            <strong>{{ $invoice['vehicle']->brand }} {{ $invoice['vehicle']->model }}</strong>
                            <div class="text-muted" style="font-size: 13px;">No. Polisi: <span class="badge bg-dark">{{ $invoice['vehicle']->plate_number }}</span></div>
                            <div class="text-muted" style="font-size: 13px;">Tahun: {{ $invoice['vehicle']->year ?? '-' }}</div>
                        </div>
                    </div>

                    <!-- Items Table -->
                    <div class="table-responsive mb-4">
                        <table class="table align-middle" style="font-size: 13px;">
                            <thead class="table-light text-muted" style="font-size: 11px; text-transform: uppercase;">
                                <tr>
                                    <th>Deskripsi Spare Part / Jasa</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Harga Satuan</th>
                                    <th class="text-end">Jasa Pasang</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($invoice['items'] as $item)
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td>{{ $item->inventory->part_name }}</td>
                                    <td class="text-center">{{ $item->quantity_used }}</td>
                                    <td class="text-end">Rp {{ number_format($item->unit_price_at_time, 0, ',', '.') }}</td>
                                    <td class="text-end text-muted">Rp {{ number_format($item->labor_cost, 0, ',', '.') }}</td>
                                    <td class="text-end font-weight-medium">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Totals breakdown -->
                    <div class="row justify-content-end pt-3" style="border-top: 1px dashed #e2e8f0;">
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between mb-2" style="font-size: 13px;">
                                <span class="text-muted">Total Spare Parts:</span>
                                <span>Rp {{ number_format($invoice['parts_cost'], 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2" style="font-size: 13px;">
                                <span class="text-muted">Total Biaya Jasa:</span>
                                <span>Rp {{ number_format($invoice['labor_cost'], 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2" style="font-size: 13px;">
                                <span class="text-muted">Sudah Dibayar:</span>
                                <span class="text-success font-weight-medium">Rp {{ number_format($invoice['amount_paid'], 0, ',', '.') }}</span>
                            </div>
                            <hr class="my-2" style="border-color: #cbd5e1;">
                            <div class="d-flex justify-content-between">
                                <span class="text-dark font-weight-bold" style="font-size: 14px;">Total Tagihan:</span>
                                <span class="text-dark font-weight-bold" style="font-size: 14px;">Rp {{ number_format($invoice['total_cost'], 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between mt-1">
                                <span class="text-danger font-weight-bold" style="font-size: 15px;">Sisa Tagihan (Due):</span>
                                <span class="text-danger font-weight-bold" style="font-size: 15px;">Rp {{ number_format($invoice['balance_due'], 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side: Record Form -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-header bg-white py-3" style="border-bottom: 1px solid #f1f5f9;">
                    <h5 class="mb-0 font-weight-bold text-dark">Form Pembayaran</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('payments.store', $serviceOrder) }}">
                        @csrf
                        
                        <!-- Paid amount -->
                        <div class="mb-4">
                            <label for="amount" class="form-label font-weight-semibold" style="font-size: 14px;">Nominal Pembayaran (Rp) <span class="text-danger">*</span></label>
                            <input 
                                type="number" 
                                name="amount" 
                                id="amount" 
                                class="form-control form-control-lg @error('amount') is-invalid @enderror" 
                                value="{{ old('amount', intval($invoice['balance_due'])) }}" 
                                min="0.01" 
                                max="{{ $invoice['balance_due'] }}" 
                                step="any"
                                required
                            >
                            <div class="form-text text-muted" style="font-size: 11px;">Default terisi sisa tagihan. Boleh dicicil (bayar sebagian).</div>
                            @error('amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Method selection -->
                        <div class="mb-4">
                            <label for="method" class="form-label font-weight-semibold" style="font-size: 14px;">Metode Pembayaran <span class="text-danger">*</span></label>
                            <select name="method" id="method" class="form-select @error('method') is-invalid @enderror" required>
                                <option value="cash" {{ old('method') == 'cash' ? 'selected' : '' }}>Cash (Tunai)</option>
                                <option value="transfer" {{ old('method') == 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                                <option value="card" {{ old('method') == 'card' ? 'selected' : '' }}>Kartu Debit/Kredit</option>
                                <option value="check" {{ old('method') == 'check' ? 'selected' : '' }}>Cek / Giro</option>
                            </select>
                            @error('method')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Reference number -->
                        <div class="mb-4">
                            <label for="reference" class="form-label font-weight-semibold" style="font-size: 14px;">No. Referensi / No. Dokumen</label>
                            <input 
                                type="text" 
                                name="reference" 
                                id="reference" 
                                class="form-control @error('reference') is-invalid @enderror" 
                                value="{{ old('reference') }}" 
                                placeholder="Contoh: No. Ref Bank, 4 digit terakhir kartu..."
                            >
                            <div class="form-text text-muted" style="font-size: 11px;">Opsional. Jika dikosongkan, nomor referensi unik akan di-generate otomatis.</div>
                            @error('reference')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Notes -->
                        <div class="mb-4">
                            <label for="notes" class="form-label font-weight-semibold" style="font-size: 14px;">Catatan Tambahan</label>
                            <textarea 
                                name="notes" 
                                id="notes" 
                                rows="3" 
                                class="form-control @error('notes') is-invalid @enderror" 
                                placeholder="Tulis keterangan atau informasi tambahan pembayaran (opsional)..."
                            >{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-success w-100 py-2.5 font-weight-bold" style="background: #10b981; border: none; border-radius: 8px;">
                            <i class="ti ti-device-floppy"></i> Simpan Pembayaran
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
