@extends('layouts.app')

@section('title', 'Customers')

@section('content')
<div class="container-fluid py-4">
    <!-- Header with search -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Customer Management</h1>
        <a href="{{ route('customers.create') }}" class="btn btn-primary">
            <i class="ti ti-plus"></i> Tambah Customer
        </a>
    </div>

    <!-- Search & Filter -->
    <div class="card mb-4" style="border: 0.5px solid #e5e5e5; border-radius: 8px;">
        <form method="GET" class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <input 
                        type="text" 
                        name="search" 
                        class="form-control" 
                        placeholder="🔍 Cari nama atau nomor HP..."
                        value="{{ request('search') }}"
                        style="height: 40px; border: 0.5px solid #ddd; border-radius: 6px;"
                    >
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-control" style="height: 40px;">
                        <option value="all">Semua Status</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="blocked" {{ request('status') == 'blocked' ? 'selected' : '' }}>Blocked</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-outline-secondary w-100">
                        <i class="ti ti-search"></i> Search
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Customer Stats (Dashboard) -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card" style="background: #f5f5f5; border: none; border-radius: 8px; padding: 1rem;">
                <p style="color: #888; font-size: 13px; margin: 0;">Total Customers</p>
                <p style="font-size: 24px; font-weight: 500; margin: 0;">{{ $stats['total_customers'] ?? 0 }}</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card" style="background: #f5f5f5; border: none; border-radius: 8px; padding: 1rem;">
                <p style="color: #888; font-size: 13px; margin: 0;">VIP Customers</p>
                <p style="font-size: 24px; font-weight: 500; margin: 0;">{{ $stats['vip_customers'] ?? 0 }}</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card" style="background: #f5f5f5; border: none; border-radius: 8px; padding: 1rem;">
                <p style="color: #888; font-size: 13px; margin: 0;">Total Revenue</p>
                <p style="font-size: 18px; font-weight: 500; margin: 0;">Rp {{ number_format($stats['total_revenue'] ?? 0, 0, ',', '.') }}</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card" style="background: #f5f5f5; border: none; border-radius: 8px; padding: 1rem;">
                <p style="color: #888; font-size: 13px; margin: 0;">Avg Spending</p>
                <p style="font-size: 18px; font-weight: 500; margin: 0;">Rp {{ number_format($stats['avg_spending'] ?? 0, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    <!-- Customer List (Table) -->
    <div class="card" style="border: 0.5px solid #e5e5e5; border-radius: 8px; overflow: hidden;">
        <div style="overflow-x: auto;">
            <table class="table" style="margin: 0;">
                <thead style="background: #fafafa; border-bottom: 0.5px solid #e5e5e5;">
                    <tr>
                        <th style="padding: 16px; color: #666; font-weight: 500; font-size: 13px;">Name</th>
                        <th style="padding: 16px; color: #666; font-weight: 500; font-size: 13px;">Phone</th>
                        <th style="padding: 16px; color: #666; font-weight: 500; font-size: 13px;">Email</th>
                        <th style="padding: 16px; color: #666; font-weight: 500; font-size: 13px;">Total Orders</th>
                        <th style="padding: 16px; color: #666; font-weight: 500; font-size: 13px;">Total Spent</th>
                        <th style="padding: 16px; color: #666; font-weight: 500; font-size: 13px;">Status</th>
                        <th style="padding: 16px; color: #666; font-weight: 500; font-size: 13px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                    <tr style="border-bottom: 0.5px solid #e5e5e5;">
                        <td style="padding: 16px;">
                            <strong>{{ $customer->name }}</strong>
                        </td>
                        <td style="padding: 16px; color: #666;">
                            <i class="ti ti-phone" style="font-size: 14px;"></i> {{ $customer->phone }}
                        </td>
                        <td style="padding: 16px; color: #666;">
                            {{ $customer->email ?? '-' }}
                        </td>
                        <td style="padding: 16px; text-align: center;">
                            <span style="background: #f0f0f0; padding: 4px 12px; border-radius: 4px;">
                                {{ $customer->total_orders }}
                            </span>
                        </td>
                        <td style="padding: 16px; font-weight: 500;">
                            Rp {{ number_format($customer->total_spent, 0, ',', '.') }}
                        </td>
                        <td style="padding: 16px;">
                            <span style="
                                padding: 6px 12px; 
                                border-radius: 4px;
                                font-size: 12px;
                                font-weight: 500;
                                @if($customer->status == 'active')
                                    background: #e8f5e9; color: #2e7d32;
                                @elseif($customer->status == 'inactive')
                                    background: #f5f5f5; color: #666;
                                @else
                                    background: #ffebee; color: #c62828;
                                @endif
                            ">
                                {{ ucfirst($customer->status) }}
                            </span>
                        </td>
                        <td style="padding: 16px;">
                            <a href="{{ route('customers.show', $customer) }}" class="btn btn-sm btn-outline-secondary">
                                <i class="ti ti-eye" style="font-size: 14px;"></i>
                            </a>
                            <a href="{{ route('customers.edit', $customer) }}" class="btn btn-sm btn-outline-secondary">
                                <i class="ti ti-edit" style="font-size: 14px;"></i>
                            </a>
                            <form method="POST" action="{{ route('customers.destroy', $customer) }}" style="display: inline;">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin delete?');">
                                    <i class="ti ti-trash" style="font-size: 14px;"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" style="padding: 32px; text-align: center; color: #999;">
                            <i class="ti ti-inbox" style="font-size: 48px; opacity: 0.3;"></i>
                            <p>No customers found</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($customers instanceof \Illuminate\Pagination\Paginator)
        <div style="padding: 16px; border-top: 0.5px solid #e5e5e5;">
            {{ $customers->links('pagination::bootstrap-5') }}
        </div>
        @endif
    </div>
</div>

<style>
    .btn {
        border-radius: 6px;
        padding: 8px 16px;
        font-size: 14px;
        border-width: 0.5px;
        transition: all 0.2s;
    }

    .btn-primary {
        background: #1D9E75;
        color: white;
        border: none;
    }

    .btn-primary:hover {
        background: #157a5f;
        transform: scale(0.98);
    }

    .btn-outline-secondary {
        border: 0.5px solid #ddd;
        color: #666;
    }

    .btn-outline-secondary:hover {
        background: #f5f5f5;
    }

    .form-control {
        border: 0.5px solid #ddd;
        border-radius: 6px;
    }

    .form-control:focus {
        border-color: #1D9E75;
        box-shadow: none;
    }
</style>
@endsection
