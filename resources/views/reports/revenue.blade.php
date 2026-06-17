@extends('layouts.app')

@section('title', 'Laporan Keuangan Bengkel')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('reports.dashboard') }}" class="text-decoration-none text-muted">Dashboard Analytics</a></li>
    <li class="breadcrumb-item active" aria-current="page">Laporan Keuangan</li>
@endsection

@section('content')
<div class="container-fluid py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h1 class="h3 mb-0 font-weight-bold text-slate-800">Laporan Finansial & Omzet</h1>
            <p class="text-muted mb-0" style="font-size: 14px;">Tinjau pendapatan, total kas diterima, dan saldo piutang pelanggan</p>
        </div>
        <a href="{{ route('reports.revenue.export', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn btn-success" style="background: #10b981; border: none; border-radius: 8px;">
            <i class="ti ti-file-spreadsheet"></i> Export ke Excel (.CSV)
        </a>
    </div>

    <!-- Date Filter Card -->
    <div class="card mb-4 border-0 shadow-sm" style="border-radius: 12px;">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('reports.revenue') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="start_date" class="form-label font-weight-medium" style="font-size: 13px;">Tanggal Mulai</label>
                        <input type="date" name="start_date" id="start_date" class="form-control" value="{{ $startDate }}" required>
                    </div>
                    <div class="col-md-4">
                        <label for="end_date" class="form-label font-weight-medium" style="font-size: 13px;">Tanggal Akhir</label>
                        <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $endDate }}" required>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-outline-primary w-100" style="border-radius: 8px; border-width: 1px; height: 41px;">
                            <i class="ti ti-filter"></i> Terapkan Filter Periode
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Statistics Grid -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card p-3 border-0 shadow-sm bg-white" style="border-radius: 12px;">
                <span class="text-muted d-block mb-1" style="font-size: 12px; font-weight: 500;">Jumlah Transaksi Selesai</span>
                <span class="h3 font-weight-bold text-dark mb-0">{{ $summary['total_orders'] }} WO</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3 border-0 shadow-sm bg-white" style="border-radius: 12px;">
                <span class="text-muted d-block mb-1" style="font-size: 12px; font-weight: 500;">Total Omzet Pendapatan</span>
                <span class="h3 font-weight-bold text-success mb-0">Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3 border-0 shadow-sm bg-white" style="border-radius: 12px;">
                <span class="text-muted d-block mb-1" style="font-size: 12px; font-weight: 500;">Total Kas Diterima</span>
                <span class="h3 font-weight-bold text-primary mb-0">Rp {{ number_format($summary['total_collected'], 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3 border-0 shadow-sm bg-white" style="border-radius: 12px;">
                <span class="text-muted d-block mb-1" style="font-size: 12px; font-weight: 500;">Total Piutang Belum Lunas</span>
                <span class="h3 font-weight-bold text-danger mb-0">Rp {{ number_format($summary['total_outstanding'], 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <!-- Revenue Data Table -->
    <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white py-3 border-0" style="border-bottom: 1px solid #f1f5f9;">
            <h5 class="mb-0 font-weight-bold text-dark">Laporan Rincian Pendapatan Service</h5>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0" style="font-size: 14px;">
                <thead class="table-light text-muted" style="font-size: 12px; text-transform: uppercase;">
                    <tr>
                        <th class="ps-4">No. WO</th>
                        <th>Tanggal Selesai</th>
                        <th>Customer</th>
                        <th class="text-end">Total Biaya (Omzet)</th>
                        <th class="text-end">Telah Dibayar</th>
                        <th class="text-end">Sisa Piutang</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data as $row)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td class="ps-4">
                            <strong>{{ $row['wo_number'] }}</strong>
                        </td>
                        <td class="text-muted">
                            {{ \Carbon\Carbon::parse($row['completed_at'])->format('d M Y') }}
                        </td>
                        <td>
                            {{ $row['customer'] }}
                        </td>
                        <td class="text-end font-weight-semibold text-dark">
                            Rp {{ number_format($row['total_cost'], 0, ',', '.') }}
                        </td>
                        <td class="text-end text-success">
                            Rp {{ number_format($row['amount_paid'], 0, ',', '.') }}
                        </td>
                        <td class="text-end text-danger font-weight-medium">
                            Rp {{ number_format($row['balance'], 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            @if($row['balance'] <= 0)
                                <span class="badge bg-success" style="font-size: 11px; font-weight: 500;">Lunas</span>
                            @else
                                <span class="badge bg-warning text-dark" style="font-size: 11px; font-weight: 500;">Piutang</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            Tidak ada transaksi selesai pada periode tanggal yang dipilih.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
