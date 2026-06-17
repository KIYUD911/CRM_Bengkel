@extends('layouts.app')

@section('title', 'Edit Customer')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customers.index') }}" class="text-decoration-none text-muted">Customers</a></li>
    <li class="breadcrumb-item active" aria-current="page">Edit</li>
@endsection

@section('content')
<div class="container-fluid py-4" style="max-width: 800px;">
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-secondary me-3" style="border-radius: 8px; padding: 8px 12px;">
            <i class="ti ti-arrow-left" style="font-size: 18px;"></i>
        </a>
        <h1 class="h3 mb-0 font-weight-bold">Edit Customer: {{ $customer->name }}</h1>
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
            <form action="{{ route('customers.update', $customer) }}" method="POST">
                @csrf
                @method('PUT')
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input 
                            type="text" 
                            name="name" 
                            id="name" 
                            class="form-control" 
                            value="{{ old('name', $customer->name) }}" 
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
                            value="{{ old('phone', $customer->phone) }}" 
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">Alamat Email (Opsional)</label>
                        <input 
                            type="email" 
                            name="email" 
                            id="email" 
                            class="form-control" 
                            value="{{ old('email', $customer->email) }}"
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="status" class="form-label">Status Akun <span class="text-danger">*</span></label>
                        <select name="status" id="status" class="form-select" required>
                            <option value="active" {{ old('status', $customer->status) == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ old('status', $customer->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            <option value="blocked" {{ old('status', $customer->status) == 'blocked' ? 'selected' : '' }}>Blocked</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="address" class="form-label">Alamat Lengkap (Opsional)</label>
                        <textarea 
                            name="address" 
                            id="address" 
                            rows="3" 
                            class="form-control"
                        >{{ old('address', $customer->address) }}</textarea>
                    </div>

                    <div class="col-12">
                        <label for="notes" class="form-label">Catatan CRM / Preferensi Customer (Opsional)</label>
                        <textarea 
                            name="notes" 
                            id="notes" 
                            rows="2" 
                            class="form-control"
                        >{{ old('notes', $customer->notes) }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-3 mt-4 pt-3 border-top">
                    <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-secondary px-4" style="border-radius: 8px;">Batal</a>
                    <button type="submit" class="btn btn-primary px-4" style="background: #10b981; border: none; border-radius: 8px;">
                        Update Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
