@extends('layouts.app')

@section('title', 'Audit Logs')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Audit Logs</li>
@endsection

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 font-weight-bold text-slate-800">Audit Trail System</h1>
            <p class="text-muted mb-0" style="font-size: 14px;">Log histori perubahan data otomatis pada sistem</p>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="card mb-4" style="border-radius: 12px; border: 1px solid #e2e8f0;">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('audit-logs.index') }}">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="search" class="form-label text-muted" style="font-size: 12px; font-weight: 600;">Cari Aktivitas</label>
                        <input 
                            type="text" 
                            name="search" 
                            id="search"
                            class="form-control" 
                            placeholder="Cari deskripsi, staff, ID record..."
                            value="{{ $search }}"
                        >
                    </div>
                    <div class="col-md-3">
                        <label for="action" class="form-label text-muted" style="font-size: 12px; font-weight: 600;">Filter Aksi</label>
                        <select name="action" id="action" class="form-select">
                            <option value="all">Semua Aksi</option>
                            @foreach($actions as $act)
                                <option value="{{ $act }}" {{ $action == $act ? 'selected' : '' }}>{{ $act }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="table" class="form-label text-muted" style="font-size: 12px; font-weight: 600;">Filter Tabel</label>
                        <select name="table" id="table" class="form-select">
                            <option value="all">Semua Tabel</option>
                            @foreach($tables as $tbl)
                                <option value="{{ $tbl }}" {{ $table == $tbl ? 'selected' : '' }}>{{ $tbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100" style="background: #10b981; border: none; height: 41px; border-radius: 8px;">
                            Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Audit Logs Table -->
    <div class="card" style="border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden;">
        <div class="table-responsive">
            <table class="table align-middle" style="margin: 0;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4" style="font-size: 13px;">Tanggal & Waktu</th>
                        <th style="font-size: 13px;">Staff</th>
                        <th style="font-size: 13px;">Aksi</th>
                        <th style="font-size: 13px;">Tabel</th>
                        <th style="font-size: 13px;">Deskripsi Perubahan</th>
                        <th style="font-size: 13px;">IP Address</th>
                        <th class="text-end pe-4" style="font-size: 13px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td class="ps-4">
                            <span class="d-block font-weight-medium" style="font-size: 14px;">{{ $log->created_at->format('d M Y') }}</span>
                            <span class="text-muted" style="font-size: 11px;">{{ $log->created_at->format('H:i:s') }}</span>
                        </td>
                        <td>
                            <strong style="font-size: 14px;">{{ $log->user_name }}</strong>
                            <span class="text-muted d-block" style="font-size: 11px;">ID: #{{ $log->user_id ?? 'System' }}</span>
                        </td>
                        <td>
                            <span class="badge bg-{{ $log->action == 'CREATE' ? 'success' : ($log->action == 'UPDATE' ? 'primary' : ($log->action == 'DELETE' ? 'danger' : 'info')) }}" style="font-size: 11px; font-weight: 600;">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-secondary-subtle text-secondary" style="font-size: 11px; text-transform: uppercase;">{{ $log->table_name }}</span>
                        </td>
                        <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            <span style="font-size: 14px; color: #334155;">{{ $log->description }}</span>
                        </td>
                        <td class="text-muted" style="font-size: 13px;">{{ $log->ip_address }}</td>
                        <td class="text-end pe-4">
                            <a href="{{ route('audit-logs.show', $log->id) }}" class="btn btn-sm btn-outline-secondary" style="border-radius: 6px;">
                                <i class="ti ti-arrows-diff"></i> Perbandingan
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center p-4 text-muted" style="font-size: 13px;">
                            <i class="ti ti-history-toggle d-block mb-2 text-muted-40" style="font-size: 32px;"></i>
                            Tidak ada log audit ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        @if($logs->hasPages())
        <div class="card-footer bg-white border-0 p-3">
            {{ $logs->appends(request()->query())->links('pagination::bootstrap-5') }}
        </div>
        @endif
    </div>
</div>
@endsection
