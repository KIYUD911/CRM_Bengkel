@extends('layouts.app')

@section('title', 'Detail Customer')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customers.index') }}" class="text-decoration-none text-muted">Customers</a></li>
    <li class="breadcrumb-item active" aria-current="page">Detail</li>
@endsection

@section('content')
<div class="container-fluid py-4">
    <!-- Header with Back & Action buttons -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="d-flex align-items-center">
            <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary me-3" style="border-radius: 8px; padding: 8px 12px;">
                <i class="ti ti-arrow-left" style="font-size: 18px;"></i>
            </a>
            <div>
                <h1 class="h3 mb-0 font-weight-bold" style="display: flex; align-items: center; gap: 10px;">
                    {{ $profile->name }}
                    @if($profile->isVip())
                        <span class="badge bg-warning text-dark" style="font-size: 12px; font-weight: 600;">VIP</span>
                    @endif
                </h1>
                <span class="text-muted" style="font-size: 13px;">ID Customer: #{{ $profile->id }}</span>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('customers.edit', $profile) }}" class="btn btn-outline-primary" style="border-radius: 8px; border-color: #10b981; color: #10b981;">
                <i class="ti ti-edit"></i> Edit Profil
            </a>
            <form method="POST" action="{{ route('customers.destroy', $profile) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus customer ini?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger" style="border-radius: 8px;">
                    <i class="ti ti-trash"></i> Hapus
                </button>
            </form>
        </div>
    </div>

    <div class="row g-4">
        <!-- Profile info & stats column -->
        <div class="col-lg-4">
            <div class="card mb-4" style="border-radius: 12px; border: 1px solid #e2e8f0;">
                <div class="card-body p-4">
                    <h5 class="font-weight-bold mb-3">Informasi Kontak</h5>
                    <hr class="text-muted opacity-25">
                    
                    <div class="mb-3">
                        <span class="text-muted d-block" style="font-size: 12px;">No. Telepon / WhatsApp</span>
                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $profile->phone) }}" target="_blank" class="text-decoration-none text-dark font-weight-medium">
                            <i class="ti ti-brand-whatsapp text-success me-1"></i> {{ $profile->phone }}
                        </a>
                    </div>
                    
                    <div class="mb-3">
                        <span class="text-muted d-block" style="font-size: 12px;">Email</span>
                        <span class="font-weight-medium">{{ $profile->email ?? '-' }}</span>
                    </div>

                    <div class="mb-3">
                        <span class="text-muted d-block" style="font-size: 12px;">Alamat</span>
                        <span class="font-weight-medium">{{ $profile->address ?? '-' }}</span>
                    </div>

                    <div class="mb-3">
                        <span class="text-muted d-block" style="font-size: 12px;">Status Akun</span>
                        <span class="badge bg-{{ $profile->status_badge }}" style="font-size: 12px;">
                            {{ ucfirst($profile->status) }}
                        </span>
                    </div>

                    @if($profile->notes)
                    <div class="p-3 bg-light rounded-3 mt-3">
                        <span class="text-muted d-block mb-1" style="font-size: 12px; font-weight: 600;">Catatan CRM:</span>
                        <p class="mb-0 text-muted" style="font-size: 13px; line-height: 1.5;">{{ $profile->notes }}</p>
                    </div>
                    @endif
                </div>
            </div>

            <!-- CRM Metric summary card -->
            <div class="card" style="border-radius: 12px; border: 1px solid #e2e8f0; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff;">
                <div class="card-body p-4">
                    <h5 class="mb-3 text-white-50">Ringkasan Aktivitas</h5>
                    <div class="row g-3 text-center">
                        <div class="col-6 border-end border-white-10">
                            <span class="d-block text-white-50" style="font-size: 12px;">Total Kunjungan</span>
                            <span class="h2 font-weight-bold mb-0">{{ $profile->total_orders }}</span>
                        </div>
                        <div class="col-6">
                            <span class="d-block text-white-50" style="font-size: 12px;">Total Transaksi</span>
                            <span class="h4 font-weight-bold mb-0 d-block mt-2">{{ $profile->formatted_total_spent }}</span>
                        </div>
                    </div>
                    <hr class="border-white-20 my-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-white-50" style="font-size: 12px;">Kunjungan Terakhir</span>
                        <span class="font-weight-medium text-white" style="font-size: 13px;">
                            {{ $profile->last_visit_date ? $profile->last_visit_date->format('d M Y') : 'Belum pernah' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vehicles and WO column -->
        <div class="col-lg-8">
            <!-- Vehicles management -->
            <div class="card mb-4" style="border-radius: 12px; border: 1px solid #e2e8f0;">
                <div class="card-header bg-white p-4 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="card-title font-weight-bold mb-0">Daftar Kendaraan</h5>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addVehicleModal" style="background: #10b981; border: none; border-radius: 6px;">
                        <i class="ti ti-plus"></i> Tambah Kendaraan
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle" style="margin: 0;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Tipe</th>
                                    <th>Merek & Model</th>
                                    <th>No. Plat</th>
                                    <th>Terdaftar</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($profile->vehicles as $vehicle)
                                <tr>
                                    <td class="ps-4">
                                        <span class="badge bg-secondary-subtle text-secondary" style="font-size: 12px; text-transform: uppercase;">
                                            @if($vehicle->type == 'motorcycle')
                                                <i class="ti ti-motorbike me-1"></i> Motor
                                            @elseif($vehicle->type == 'car')
                                                <i class="ti ti-car me-1"></i> Mobil
                                            @else
                                                <i class="ti ti-truck me-1"></i> Truk
                                            @endif
                                        </span>
                                    </td>
                                    <td><strong>{{ $vehicle->brand }}</strong> {{ $vehicle->model }}</td>
                                    <td>
                                        <span class="bg-dark text-white px-2 py-1 rounded font-monospace" style="font-size: 13px; font-weight: 600;">
                                            {{ $vehicle->plate_number }}
                                        </span>
                                    </td>
                                    <td class="text-muted" style="font-size: 13px;">{{ $vehicle->created_at->format('d M Y') }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center p-4 text-muted">
                                        <i class="ti ti-car-off d-block mb-2 text-muted-40" style="font-size: 32px;"></i>
                                        Belum ada kendaraan terdaftar.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Service Order (WO) History -->
            <div class="card" style="border-radius: 12px; border: 1px solid #e2e8f0;">
                <div class="card-header bg-white p-4 border-0">
                    <h5 class="card-title font-weight-bold mb-0">Riwayat Service Order (5 Terakhir)</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle" style="margin: 0;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">No. WO</th>
                                    <th>Kendaraan</th>
                                    <th>Deskripsi Masalah</th>
                                    <th>Total Biaya</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($profile->serviceOrders as $order)
                                <tr>
                                    <td class="ps-4">
                                        <strong>{{ $order->wo_number }}</strong>
                                    </td>
                                    <td>{{ $order->vehicle->brand }} {{ $order->vehicle->model }}</td>
                                    <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        {{ $order->issue_description }}
                                    </td>
                                    <td class="font-weight-medium">
                                        Rp {{ number_format($order->total_cost, 0, ',', '.') }}
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $order->status_color }}">
                                            {{ $order->status_label }}
                                        </span>
                                    </td>
                                    <td class="text-muted" style="font-size: 13px;">{{ $order->created_at->format('d M Y') }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center p-4 text-muted">
                                        <i class="ti ti-inbox-off d-block mb-2 text-muted-40" style="font-size: 32px;"></i>
                                        Belum ada riwayat service order.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Kendaraan -->
<div class="modal fade" id="addVehicleModal" tabindex="-1" aria-labelledby="addVehicleModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius: 12px;">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="addVehicleModalLabel">Tambah Kendaraan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('customers.vehicles.store', $profile) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="type" class="form-label">Tipe Kendaraan</label>
                        <select name="type" id="type" class="form-select" required>
                            <option value="motorcycle">Sepeda Motor</option>
                            <option value="car">Mobil</option>
                            <option value="truck">Truk / Kendaraan Besar</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="brand" class="form-label">Merek</label>
                        <input type="text" name="brand" id="brand" class="form-control" placeholder="Contoh: Honda, Toyota" required>
                    </div>
                    <div class="mb-3">
                        <label for="model" class="form-label">Model / Tipe</label>
                        <input type="text" name="model" id="model" class="form-control" placeholder="Contoh: Vario 150, Avanza" required>
                    </div>
                    <div class="mb-3">
                        <label for="plate_number" class="form-label">Nomor Plat Polisi</label>
                        <input type="text" name="plate_number" id="plate_number" class="form-control" placeholder="Contoh: B 1234 ABC" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" style="background: #10b981; border: none;">Simpan Kendaraan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
