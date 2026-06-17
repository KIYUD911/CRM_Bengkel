@extends('layouts.app')

@section('title', 'Tambah Customer')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customers.index') }}" class="text-decoration-none text-muted">Customers</a></li>
    <li class="breadcrumb-item active" aria-current="page">Tambah</li>
@endsection

@section('content')
<div class="container-fluid py-4" style="max-width: 800px;">
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary me-3" style="border-radius: 8px; padding: 8px 12px;">
            <i class="ti ti-arrow-left" style="font-size: 18px;"></i>
        </a>
        <h1 class="h3 mb-0 font-weight-bold">Tambah Customer Baru</h1>
    </div>

    @if($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="card" style="border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0;">
        <div class="card-body p-4">
            <form action="{{ route('customers.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input 
                            type="text" 
                            name="name" 
                            id="name" 
                            class="form-control" 
                            placeholder="Contoh: Budi Santoso"
                            value="{{ old('name') }}" 
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label">No. Telepon / WhatsApp <span class="text-danger">*</span></label>
                        <input 
                            type="text" 
                            name="phone" 
                            id="phone" 
                            class="form-control" 
                            placeholder="Contoh: 081234567890"
                            value="{{ old('phone') }}" 
                            required
                        >
                        <div class="form-text">Masukkan 10-13 digit angka.</div>
                    </div>

                    <div class="col-12">
                        <label for="email" class="form-label">Alamat Email (Opsional)</label>
                        <input 
                            type="email" 
                            name="email" 
                            id="email" 
                            class="form-control" 
                            placeholder="Contoh: budi@gmail.com"
                            value="{{ old('email') }}"
                        >
                    </div>

                    <div class="col-12">
                        <label for="address" class="form-label">Alamat Lengkap (Opsional)</label>
                        <textarea 
                            name="address" 
                            id="address" 
                            rows="3" 
                            class="form-control" 
                            placeholder="Tulis alamat rumah lengkap customer..."
                        >{{ old('address') }}</textarea>
                    </div>

                    <div class="col-12">
                        <label for="notes" class="form-label">Catatan CRM / Preferensi Customer (Opsional)</label>
                        <textarea 
                            name="notes" 
                            id="notes" 
                            rows="2" 
                            class="form-control" 
                            placeholder="Contoh: Lebih suka dihubungi via WhatsApp, sering service berkala..."
                        >{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-3 mt-4 pt-3 border-top">
                    <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary px-4" style="border-radius: 8px;">Batal</a>
                    <button type="submit" class="btn btn-primary px-4" style="background: #10b981; border: none; border-radius: 8px;">
                        Simpan Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
