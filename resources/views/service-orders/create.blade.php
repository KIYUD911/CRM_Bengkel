@extends('layouts.app')

@section('title', 'Buat Work Order')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('service-orders.index') }}" class="text-decoration-none text-muted">Service Orders</a></li>
    <li class="breadcrumb-item active" aria-current="page">Buat WO</li>
@endsection

@section('content')
<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-header bg-white py-3" style="border-bottom: 1px solid #f1f5f9;">
                    <h5 class="mb-0 font-weight-bold" style="color: #0f172a;">Buat Work Order Baru</h5>
                    <p class="text-muted mb-0 style" style="font-size: 13px;">Isi formulir di bawah ini untuk mendaftarkan unit service baru</p>
                </div>
                
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('service-orders.store') }}">
                        @csrf
                        
                        <!-- Customer Selection -->
                        <div class="mb-4">
                            <label for="customer_id" class="form-label" style="font-weight: 500; font-size: 14px;">Pilih Customer <span class="text-danger">*</span></label>
                            <select name="customer_id" id="customer_id" class="form-select @error('customer_id') is-invalid @enderror">
                                <option value="">-- Pilih Customer --</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                        {{ $customer->name }} ({{ $customer->phone }})
                                    </option>
                                @endforeach
                            </select>
                            @error('customer_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Vehicle Selection -->
                        <div class="mb-4">
                            <label for="vehicle_id" class="form-label" style="font-weight: 500; font-size: 14px;">Pilih Kendaraan <span class="text-danger">*</span></label>
                            <select name="vehicle_id" id="vehicle_id" class="form-select @error('vehicle_id') is-invalid @enderror" disabled>
                                <option value="">-- Pilih Kendaraan --</option>
                            </select>
                            <div class="form-text text-muted" id="vehicle-helper-text">Pilih customer terlebih dahulu untuk memuat daftar kendaraan.</div>
                            @error('vehicle_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Issue Description -->
                        <div class="mb-4">
                            <label for="issue_description" class="form-label" style="font-weight: 500; font-size: 14px;">Deskripsi Masalah / Keluhan <span class="text-danger">*</span></label>
                            <textarea name="issue_description" id="issue_description" rows="4" class="form-control @error('issue_description') is-invalid @enderror" placeholder="Deskripsikan masalah atau keluhan kendaraan secara detail...">{{ old('issue_description') }}</textarea>
                            @error('issue_description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-3" style="border-top: 1px solid #f1f5f9;">
                            <a href="{{ route('service-orders.index') }}" class="btn btn-outline-secondary" style="border-radius: 8px; font-weight: 500;">
                                Batal
                            </a>
                            <button type="submit" class="btn btn-primary" style="background: #10b981; border: none; border-radius: 8px; font-weight: 500;">
                                <i class="ti ti-device-floppy"></i> Simpan Work Order
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const customerSelect = document.getElementById('customer_id');
        const vehicleSelect = document.getElementById('vehicle_id');
        const helperText = document.getElementById('vehicle-helper-text');
        
        // Map customers with their vehicles
        const customerVehicles = {
            @foreach($customers as $customer)
                "{{ $customer->id }}": [
                    @foreach($customer->vehicles as $vehicle)
                        {
                            id: "{{ $vehicle->id }}",
                            plate_number: "{{ $vehicle->plate_number }}",
                            brand: "{{ $vehicle->brand }}",
                            model: "{{ $vehicle->model }}"
                        },
                    @endforeach
                ],
            @endforeach
        };

        function updateVehicles() {
            const customerId = customerSelect.value;
            
            // Clear existing options except first
            vehicleSelect.innerHTML = '<option value="">-- Pilih Kendaraan --</option>';
            
            if (customerId && customerVehicles[customerId] && customerVehicles[customerId].length > 0) {
                vehicleSelect.disabled = false;
                helperText.textContent = "Silakan pilih salah satu kendaraan milik customer.";
                
                customerVehicles[customerId].forEach(vehicle => {
                    const option = document.createElement('option');
                    option.value = vehicle.id;
                    option.textContent = `${vehicle.brand} ${vehicle.model} - [${vehicle.plate_number}]`;
                    if (option.value === "{{ old('vehicle_id') }}") {
                        option.selected = true;
                    }
                    vehicleSelect.appendChild(option);
                });
            } else {
                vehicleSelect.disabled = true;
                if (!customerId) {
                    helperText.textContent = "Pilih customer terlebih dahulu untuk memuat daftar kendaraan.";
                } else {
                    helperText.innerHTML = '<span class="text-danger">Customer ini tidak memiliki kendaraan terdaftar!</span> <a href="{{ route("customers.show", ":id") }}".replace(":id", customerId) + "#add-vehicle-form" class="text-decoration-none">Tambah Kendaraan Sekarang</a>';
                }
            }
        }

        customerSelect.addEventListener('change', updateVehicles);
        
        // Run on page load for old values
        if (customerSelect.value) {
            updateVehicles();
        }
    });
</script>
@endsection
