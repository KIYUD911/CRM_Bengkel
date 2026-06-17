@extends('layouts.app')

@section('title', 'Dashboard')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
@endsection

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 font-weight-bold text-slate-800">Ringkasan Sistem</h1>
            <p class="text-muted mb-0" style="font-size: 14px;">Selamat datang di Dashboard CV Masman Sejahtera</p>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="row g-4 mb-4">
        <!-- Revenue Card -->
        <div class="col-md-3">
            <div class="card h-100 p-3" style="border-radius: 12px; border: 1px solid #e2e8f0; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff;">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span style="font-size: 13px; font-weight: 500; color: rgba(255,255,255,0.75);">Total Revenue</span>
                    <span class="p-2 bg-white bg-opacity-10 rounded-3 text-white"><i class="ti ti-currency-rupiah" style="font-size: 20px;"></i></span>
                </div>
                <h3 class="font-weight-bold mb-0 mt-2">Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}</h3>
                <span class="text-white-50 mt-1" style="font-size: 11px;">Akumulasi pendapatan customer</span>
            </div>
        </div>

        <!-- Active Orders Card -->
        <div class="col-md-3">
            <div class="card h-100 p-3" style="border-radius: 12px; border: 1px solid #e2e8f0;">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted" style="font-size: 13px; font-weight: 500;">Service Order Aktif</span>
                    <span class="p-2 rounded-3 text-warning" style="background: #fffbeb;"><i class="ti ti-settings" style="font-size: 20px;"></i></span>
                </div>
                <h3 class="font-weight-bold mb-0 mt-2">{{ $stats['in_progress_orders'] + $stats['pending_orders'] }}</h3>
                <div class="mt-1 d-flex gap-2" style="font-size: 11px;">
                    <span class="text-warning font-weight-medium">{{ $stats['pending_orders'] }} Menunggu</span>
                    <span class="text-muted">•</span>
                    <span class="text-info font-weight-medium">{{ $stats['in_progress_orders'] }} Dikerjakan</span>
                </div>
            </div>
        </div>

        <!-- Total Customers Card -->
        <div class="col-md-3">
            <div class="card h-100 p-3" style="border-radius: 12px; border: 1px solid #e2e8f0;">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted" style="font-size: 13px; font-weight: 500;">Total Customer</span>
                    <span class="p-2 rounded-3 text-emerald" style="background: #ecfdf5;"><i class="ti ti-users" style="font-size: 20px;"></i></span>
                </div>
                <h3 class="font-weight-bold mb-0 mt-2">{{ $stats['total_customers'] }}</h3>
                <span class="text-muted mt-1" style="font-size: 11px;">Customer terdaftar di database</span>
            </div>
        </div>

        <!-- Total Vehicles Card -->
        <div class="col-md-3">
            <div class="card h-100 p-3" style="border-radius: 12px; border: 1px solid #e2e8f0;">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="text-muted" style="font-size: 13px; font-weight: 500;">Total Kendaraan</span>
                    <span class="p-2 rounded-3 text-indigo" style="background: #eef2ff;"><i class="ti ti-car" style="font-size: 20px;"></i></span>
                </div>
                <h3 class="font-weight-bold mb-0 mt-2">{{ $stats['total_vehicles'] }}</h3>
                <span class="text-muted mt-1" style="font-size: 11px;">Mobil, motor & truk terdaftar</span>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left Column: Recent Service Orders -->
        <div class="col-lg-7">
            <div class="card h-100" style="border-radius: 12px; border: 1px solid #e2e8f0;">
                <div class="card-header bg-white p-4 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="card-title font-weight-bold mb-0">Service Order Terbaru</h5>
                    <span class="badge bg-secondary-subtle text-secondary" style="font-size: 11px;">Total WO: {{ $stats['total_orders'] }}</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle" style="margin: 0;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4" style="font-size: 13px;">No. WO</th>
                                    <th style="font-size: 13px;">Customer</th>
                                    <th style="font-size: 13px;">Status</th>
                                    <th style="font-size: 13px;">Total Cost</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentOrders as $order)
                                <tr>
                                    <td class="ps-4"><strong>{{ $order->wo_number }}</strong></td>
                                    <td>
                                        <span class="d-block font-weight-medium">{{ $order->customer->name }}</span>
                                        <span class="text-muted" style="font-size: 11px;">{{ $order->vehicle->brand }} {{ $order->vehicle->model }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $order->status_color }}" style="font-size: 11px;">
                                            {{ $order->status_label }}
                                        </span>
                                    </td>
                                    <td class="font-weight-medium">Rp {{ number_format($order->total_cost, 0, ',', '.') }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center p-4 text-muted" style="font-size: 13px;">
                                        Belum ada service order yang dibuat.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Audit Logs / Recent Activity -->
        <div class="col-lg-5">
            <div class="card h-100" style="border-radius: 12px; border: 1px solid #e2e8f0;">
                <div class="card-header bg-white p-4 border-0">
                    <h5 class="card-title font-weight-bold mb-0">Aktivitas Sistem Terbaru</h5>
                </div>
                <div class="card-body p-4 pt-0" style="max-height: 400px; overflow-y: auto;">
                    <div class="timeline" style="position: relative; padding-left: 24px; border-left: 2px solid #e2e8f0;">
                        @forelse($recentActivity as $activity)
                        <div class="timeline-item mb-3" style="position: relative;">
                            <!-- Indicator icon dot -->
                            <span style="
                                position: absolute;
                                left: -31px;
                                top: 4px;
                                width: 12px;
                                height: 12px;
                                border-radius: 50%;
                                background-color: @if($activity->action == 'CREATE') #10b981 @elseif($activity->action == 'UPDATE') #3b82f6 @elseif($activity->action == 'DELETE') #ef4444 @else #64748b @endif;
                                border: 2px solid #ffffff;
                            "></span>
                            
                            <div class="d-flex justify-content-between align-items-start">
                                <strong style="font-size: 13px; color: #1e293b;">{{ $activity->description }}</strong>
                                <span class="text-muted" style="font-size: 11px; white-space: nowrap;">{{ $activity->created_at->diffForHumans() }}</span>
                            </div>
                            <span class="d-block text-muted" style="font-size: 11px;">
                                Oleh: <strong>{{ $activity->user_name }}</strong> ({{\Route::has('audit-logs.show') ? '' : ''}}IP: {{ $activity->ip_address }})
                            </span>
                        </div>
                        @empty
                        <p class="text-muted text-center py-4 mb-0" style="font-size: 13px;">Belum ada aktivitas tercatat.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
