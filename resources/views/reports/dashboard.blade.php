@extends('layouts.app')

@section('title', 'Dashboard Analytics')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Dashboard Analytics</li>
@endsection

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 font-weight-bold text-slate-800">Dashboard Analytics & Laporan</h1>
            <p class="text-muted mb-0" style="font-size: 14px;">Ringkasan performa bisnis dan kesehatan finansial bengkel</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('reports.revenue') }}" class="btn btn-outline-primary" style="border-radius: 8px;">
                <i class="ti ti-report-money"></i> Laporan Keuangan
            </a>
            <a href="{{ route('reports.inventory') }}" class="btn btn-outline-success" style="border-radius: 8px;">
                <i class="ti ti-package"></i> Laporan Valuasi Inventori
            </a>
        </div>
    </div>

    <!-- Key Metrics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white" style="border-radius: 12px;">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted" style="font-size: 13px; font-weight: 500;">WO Selesai (Bulan Ini)</span>
                    <span class="badge bg-primary-subtle text-primary" style="font-size: 10px;">Monthly</span>
                </div>
                <p style="font-size: 28px; font-weight: 700; color: #0f172a;" class="mb-0">{{ $stats['total_orders_month'] }} WO</p>
                <span class="text-muted" style="font-size: 12px;"><i class="ti ti-circle-check-filled text-success"></i> +{{ $stats['orders_completed_today'] }} diselesaikan hari ini</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white" style="border-radius: 12px;">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted" style="font-size: 13px; font-weight: 500;">Omzet (Bulan Ini)</span>
                    <span class="badge bg-success-subtle text-success" style="font-size: 10px;">Monthly</span>
                </div>
                <p style="font-size: 24px; font-weight: 700; color: #22c55e;" class="mb-0">Rp {{ number_format($stats['revenue_month'], 0, ',', '.') }}</p>
                <span class="text-muted" style="font-size: 12px;">Hari ini: Rp {{ number_format($stats['revenue_today'], 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white" style="border-radius: 12px;">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted" style="font-size: 13px; font-weight: 500;">Kas Diterima (Bulan Ini)</span>
                    <span class="badge bg-info-subtle text-info" style="font-size: 10px;">Collected</span>
                </div>
                <p style="font-size: 24px; font-weight: 700; color: #0ea5e9;" class="mb-0">Rp {{ number_format($stats['collected_month'], 0, ',', '.') }}</p>
                <span class="text-danger" style="font-size: 12px; font-weight: 500;">Piutang WO: Rp {{ number_format($stats['outstanding'], 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white" style="border-radius: 12px;">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted" style="font-size: 13px; font-weight: 500;">Valuasi Stok Inventori</span>
                    <span class="badge bg-warning-subtle text-warning" style="font-size: 10px;">Asset</span>
                </div>
                <p style="font-size: 24px; font-weight: 700; color: #eab308;" class="mb-0">Rp {{ number_format($stats['total_inventory_value'], 0, ',', '.') }}</p>
                @if($stats['low_stock_items'] > 0)
                    <span class="text-danger" style="font-size: 12px; font-weight: 500;"><i class="ti ti-alert-triangle"></i> {{ $stats['low_stock_items'] }} item hampir habis!</span>
                @else
                    <span class="text-success" style="font-size: 12px; font-weight: 500;"><i class="ti ti-circle-check"></i> Stok seluruh barang aman</span>
                @endif
            </div>
        </div>
    </div>

    <!-- Charts & Main Metrics Panel -->
    <div class="row g-4 mb-4">
        <!-- Revenue Line Chart (Col-8) -->
        <div class="col-md-8">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-header bg-white py-3 border-0" style="border-bottom: 1px solid #f1f5f9;">
                    <h5 class="mb-0 font-weight-bold text-dark">Tren Omzet Bengkel (30 Hari Terakhir)</h5>
                </div>
                <div class="card-body">
                    <div style="height: 320px; position: relative;">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Customers (Col-4) -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-header bg-white py-3 border-0" style="border-bottom: 1px solid #f1f5f9;">
                    <h5 class="mb-0 font-weight-bold text-dark">Top 10 Pelanggan VIP</h5>
                </div>
                <div class="card-body p-0" style="max-height: 350px; overflow-y: auto;">
                    <ul class="list-group list-group-flush">
                        @forelse($topCustomers as $customer)
                        <li class="list-group-item d-flex justify-content-between align-items-center p-3 bg-white" style="border-bottom: 1px solid #f1f5f9;">
                            <div>
                                <h6 class="mb-1 font-weight-bold text-slate-800" style="font-size: 14px;">{{ $customer['name'] }}</h6>
                                <span class="text-muted" style="font-size: 11px;">{{ $customer['order_count'] }} Kunjungan Service</span>
                            </div>
                            <div class="text-end">
                                <span class="d-block font-weight-bold text-success" style="font-size: 14px;">Rp {{ number_format($customer['total_spent'], 0, ',', '.') }}</span>
                                <span class="text-muted" style="font-size: 11px;">Total Spent</span>
                            </div>
                        </li>
                        @empty
                        <li class="list-group-item text-center p-4 text-muted bg-white">Belum ada data kunjungan transaksi pelanggan.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Parts & Inventory Status Row -->
    <div class="row g-4">
        <!-- Most Used Spare Parts -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-white py-3" style="border-bottom: 1px solid #f1f5f9;">
                    <h5 class="mb-0 font-weight-bold text-dark"><i class="ti ti-star-filled text-warning"></i> Spare Part Paling Laris / Banyak Digunakan</h5>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="font-size: 14px;">
                        <thead class="table-light text-muted" style="font-size: 12px; text-transform: uppercase;">
                            <tr>
                                <th class="ps-4">Nama Barang</th>
                                <th class="text-center">Dipakai di WO (Times)</th>
                                <th class="text-center">Total Kuantitas</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topParts as $part)
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td class="ps-4">
                                    <strong>{{ $part['part_name'] }}</strong>
                                </td>
                                <td class="text-center font-weight-medium">{{ $part['times_used'] }} kali</td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark font-weight-bold py-2 px-3" style="font-size: 12px;">{{ $part['total_quantity'] }} unit</span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted">Belum ada riwayat penggunaan spare part.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Inventory Alerts Box -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-4 bg-white" style="border-radius: 12px;">
                <h5 class="font-weight-bold text-dark mb-3"><i class="ti ti-alert-circle-filled text-danger"></i> Alert Kesehatan Inventori</h5>
                
                @if($stats['low_stock_items'] > 0)
                    <div class="alert alert-warning d-flex align-items-center gap-3 p-3 mb-4" style="border-radius: 8px;">
                        <i class="ti ti-alert-triangle" style="font-size: 24px;"></i>
                        <div>
                            <strong>Peringatan!</strong> Ada {{ $stats['low_stock_items'] }} item spare part yang stoknya berada di bawah batas minimum.
                        </div>
                    </div>
                    <p class="text-muted mb-4" style="font-size: 13px;">Segera lakukan restock untuk mencegah kehabisan persediaan saat melayani perbaikan motor pelanggan.</p>
                    <a href="{{ route('inventory.index', ['status' => 'low']) }}" class="btn btn-warning w-100 py-2.5 font-weight-bold" style="border-radius: 8px;">
                        <i class="ti ti-eye"></i> Tinjau Barang Stok Rendah
                    </a>
                @else
                    <div class="alert alert-success d-flex align-items-center gap-3 p-3 mb-4" style="border-radius: 8px; background: #ecfdf5; color: #065f46;">
                        <i class="ti ti-circle-check" style="font-size: 24px;"></i>
                        <div>
                            <strong>Semua Aman!</strong> Ketersediaan stok inventori spare part berada pada level yang sangat sehat.
                        </div>
                    </div>
                    <p class="text-muted mb-4" style="font-size: 13px;">Semua catalog spare part terisi aman dan berada di atas batas toleransi minimal stok.</p>
                    <a href="{{ route('inventory.index') }}" class="btn btn-outline-success w-100 py-2.5 font-weight-bold" style="border-radius: 8px;">
                        <i class="ti ti-box"></i> Buka Katalog Inventori
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('revenueChart').getContext('2d');
    
    const dates = {!! json_encode(collect($revenueChart)->pluck('date')) !!};
    const values = {!! json_encode(collect($revenueChart)->pluck('revenue')) !!};
    
    // Formatting date helper
    const formattedDates = dates.map(d => {
        const dateObj = new Date(d);
        return dateObj.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
    });

    const revenueChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: formattedDates.length > 0 ? formattedDates : ['No Data'],
            datasets: [{
                label: 'Omzet Penjualan (Rp)',
                data: values.length > 0 ? values : [0],
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.08)',
                borderWidth: 3,
                tension: 0.35,
                fill: true,
                pointBackgroundColor: '#10b981',
                pointHoverRadius: 7,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    padding: 12,
                    callbacks: {
                        label: function(context) {
                            return ' ' + context.dataset.label + ': Rp ' + context.raw.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#f1f5f9'
                    },
                    ticks: {
                        callback: function(value) {
                            if (value >= 1000000) {
                                return 'Rp ' + (value / 1000000) + 'jt';
                            }
                            return 'Rp ' + value.toLocaleString('id-ID');
                        },
                        color: '#64748b'
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: '#64748b'
                    }
                }
            }
        }
    });
});
</script>
@endsection
