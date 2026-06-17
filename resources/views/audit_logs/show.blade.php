@extends('layouts.app')

@section('title', 'Detail Perubahan Data')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('audit-logs.index') }}" class="text-decoration-none text-muted">Audit Logs</a></li>
    <li class="breadcrumb-item active" aria-current="page">Perbandingan</li>
@endsection

@section('content')
<div class="container-fluid py-4" style="max-width: 1000px;">
    <!-- Header -->
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('audit-logs.index') }}" class="btn btn-outline-secondary me-3" style="border-radius: 8px; padding: 8px 12px;">
            <i class="ti ti-arrow-left" style="font-size: 18px;"></i>
        </a>
        <div>
            <h1 class="h3 mb-0 font-weight-bold">Detail Perubahan Data</h1>
            <span class="text-muted" style="font-size: 13px;">Log ID: #{{ $id }}</span>
        </div>
    </div>

    <!-- Metadata Details Card -->
    <div class="card mb-4" style="border-radius: 12px; border: 1px solid #e2e8f0;">
        <div class="card-body p-4">
            <h5 class="font-weight-bold mb-3">Informasi Aktivitas</h5>
            <div class="row g-3">
                <div class="col-md-3">
                    <span class="text-muted d-block" style="font-size: 12px;">Tanggal & Waktu</span>
                    <strong style="font-size: 14px;">{{ $comparison['timestamp']->format('d M Y, H:i:s') }}</strong>
                </div>
                <div class="col-md-3">
                    <span class="text-muted d-block" style="font-size: 12px;">Pelaksana (Staff)</span>
                    <strong style="font-size: 14px;">{{ $comparison['user'] }}</strong>
                </div>
                <div class="col-md-3">
                    <span class="text-muted d-block" style="font-size: 12px;">Aksi (Action)</span>
                    <span class="badge bg-{{ $comparison['action'] == 'CREATE' ? 'success' : ($comparison['action'] == 'UPDATE' ? 'primary' : 'danger') }}">
                        {{ $comparison['action'] }}
                    </span>
                </div>
                <div class="col-md-3">
                    <span class="text-muted d-block" style="font-size: 12px;">Field yang Berubah</span>
                    <strong style="font-size: 14px;">
                        {{ count($comparison['changed_fields']) > 0 ? implode(', ', $comparison['changed_fields']) : 'Tidak ada (atau Create/Delete)' }}
                    </strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Old vs New Values Comparison Table -->
    <div class="card" style="border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden;">
        <div class="card-header bg-light p-3 border-bottom">
            <h5 class="card-title font-weight-bold mb-0" style="font-size: 15px;">Perbandingan Data Sebelum & Sesudah</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle" style="margin: 0;">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4" style="width: 25%; font-size: 13px;">Nama Field (Kolom)</th>
                            <th style="width: 37.5%; font-size: 13px;">Nilai Lama (Sebelum)</th>
                            <th class="pe-4" style="width: 37.5%; font-size: 13px;">Nilai Baru (Sesudah)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $allKeys = array_unique(array_merge(
                                array_keys($comparison['old_values']),
                                array_keys($comparison['new_values'])
                            ));
                        @endphp

                        @forelse($allKeys as $key)
                            @php
                                $isChanged = in_array($key, $comparison['changed_fields']);
                                $oldVal = $comparison['old_values'][$key] ?? null;
                                $newVal = $comparison['new_values'][$key] ?? null;
                            @endphp
                            <tr style="border-bottom: 1px solid #f1f5f9; @if($isChanged) background-color: #f0fdf4; @endif">
                                <td class="ps-4 font-monospace" style="font-size: 13px; font-weight: 600; color: #475569;">
                                    {{ $key }}
                                </td>
                                <td style="font-size: 14px; color: #334155;">
                                    @if(is_array($oldVal))
                                        <pre style="font-size: 11px; margin: 0;">{{ json_encode($oldVal, JSON_PRETTY_PRINT) }}</pre>
                                    @elseif($oldVal === null)
                                        <span class="text-muted-50 font-italic" style="font-size: 12px; opacity: 0.5;">[NULL]</span>
                                    @else
                                        <span class="@if($isChanged) text-danger text-decoration-line-through @endif">{{ $oldVal }}</span>
                                    @endif
                                </td>
                                <td class="pe-4" style="font-size: 14px; color: #334155;">
                                    @if(is_array($newVal))
                                        <pre style="font-size: 11px; margin: 0;">{{ json_encode($newVal, JSON_PRETTY_PRINT) }}</pre>
                                    @elseif($newVal === null)
                                        <span class="text-muted-50 font-italic" style="font-size: 12px; opacity: 0.5;">[NULL]</span>
                                    @else
                                        <span class="@if($isChanged) text-success font-weight-bold @endif">{{ $newVal }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center p-4 text-muted" style="font-size: 13px;">
                                    Tidak ada data untuk dibandingkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
