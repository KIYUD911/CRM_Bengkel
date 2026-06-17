@extends('layouts.app')

@section('title', 'Tambah Spare Part')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('inventory.index') }}" class="text-decoration-none text-muted">Inventory</a></li>
    <li class="breadcrumb-item active" aria-current="page">Tambah</li>
@endsection

@section('content')
<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-header bg-white py-3" style="border-bottom: 1px solid #f1f5f9;">
                    <h5 class="mb-0 font-weight-bold" style="color: #0f172a;">Registrasi Spare Part Baru</h5>
                    <p class="text-muted mb-0" style="font-size: 13px;">Daftarkan barang atau spare part baru ke dalam database inventori</p>
                </div>
                
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('inventory.store') }}">
                        @csrf
                        
                        <!-- Part Name -->
                        <div class="mb-4">
                            <label for="part_name" class="form-label" style="font-weight: 500; font-size: 14px;">Nama Barang / Spare Part <span class="text-danger">*</span></label>
                            <input type="text" name="part_name" id="part_name" class="form-control @error('part_name') is-invalid @enderror" value="{{ old('part_name') }}" placeholder="Contoh: Oli Mesin Shell Helix HX7 1L" required>
                            @error('part_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Description -->
                        <div class="mb-4">
                            <label for="description" class="form-label" style="font-weight: 500; font-size: 14px;">Deskripsi / Keterangan</label>
                            <textarea name="description" id="description" rows="3" class="form-control @error('description') is-invalid @enderror" placeholder="Tulis rincian barang, spesifikasi, nomor seri, dll (opsional)...">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Quantities & Pricing Row -->
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <label for="initial_quantity" class="form-label" style="font-weight: 500; font-size: 14px;">Stok Awal <span class="text-danger">*</span></label>
                                <input type="number" name="initial_quantity" id="initial_quantity" class="form-control @error('initial_quantity') is-invalid @enderror" value="{{ old('initial_quantity', 0) }}" min="0" required>
                                @error('initial_quantity')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="min_stock" class="form-label" style="font-weight: 500; font-size: 14px;">Stok Minimum <span class="text-danger">*</span></label>
                                <input type="number" name="min_stock" id="min_stock" class="form-control @error('min_stock') is-invalid @enderror" value="{{ old('min_stock', 5) }}" min="1" required>
                                <div class="form-text text-muted" style="font-size: 11px;">Batas stok sebelum alert berbunyi.</div>
                                @error('min_stock')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="unit_price" class="form-label" style="font-weight: 500; font-size: 14px;">Harga Jual Satuan (Rp) <span class="text-danger">*</span></label>
                                <input type="number" name="unit_price" id="unit_price" class="form-control @error('unit_price') is-invalid @enderror" value="{{ old('unit_price') }}" min="0" placeholder="Harga Satuan" required>
                                @error('unit_price')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-3" style="border-top: 1px solid #f1f5f9;">
                            <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary" style="border-radius: 8px; font-weight: 500;">
                                Batal
                            </a>
                            <button type="submit" class="btn btn-primary" style="background: #10b981; border: none; border-radius: 8px; font-weight: 500;">
                                <i class="ti ti-device-floppy"></i> Daftarkan Spare Part
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
