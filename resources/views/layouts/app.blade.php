<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') - CV Masman Sejahtera</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Tabler Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
            overflow-x: hidden;
        }

        /* Sidebar Styling */
        .sidebar {
            width: 260px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #0f172a; /* Slate 900 */
            color: #94a3b8;
            padding: 24px 16px;
            z-index: 1000;
            transition: all 0.3s;
            box-shadow: 4px 0 10px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .sidebar-brand {
            font-size: 18px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 32px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-left: 8px;
        }

        .sidebar-brand i {
            color: #10b981; /* Emerald 500 */
            font-size: 24px;
        }

        .nav-menu {
            list-style: none;
            padding: 0;
            margin: 0;
            flex-grow: 1;
        }

        .nav-item {
            margin-bottom: 8px;
        }

        .nav-link-custom {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: #94a3b8;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .nav-link-custom:hover {
            background: rgba(255, 255, 255, 0.05);
            color: #f8fafc;
        }

        .nav-link-custom.active {
            background: #10b981;
            color: #ffffff;
            font-weight: 600;
        }

        .nav-link-custom i {
            font-size: 18px;
        }

        .sidebar-user {
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 16px;
            margin-top: 16px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #334155;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 16px;
        }

        .user-details {
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .user-name {
            font-size: 14px;
            font-weight: 600;
            color: #ffffff;
            white-space: nowrap;
            text-overflow: ellipsis;
            overflow: hidden;
        }

        .user-role {
            font-size: 11px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            padding: 10px 16px;
            background: transparent;
            border: none;
            color: #ef4444;
            font-size: 14px;
            font-weight: 500;
            text-align: left;
            border-radius: 8px;
            transition: all 0.2s;
            cursor: pointer;
            margin-top: 8px;
        }

        .logout-btn:hover {
            background: rgba(239, 68, 68, 0.1);
        }

        /* Main Content Panel */
        .main-content {
            margin-left: 260px;
            padding: 40px;
            min-height: 100vh;
            transition: all 0.3s;
        }

        /* Card styles overrides */
        .card {
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
            background-color: #ffffff;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        /* Form elements overrides */
        .form-control, .form-select {
            padding: 10px 14px;
            font-size: 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background-color: #ffffff;
        }

        .form-control:focus, .form-select:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15);
        }

        /* Alerts design */
        .alert {
            border-radius: 8px;
            border: none;
            font-size: 14px;
            font-weight: 500;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                left: -260px;
            }
            .sidebar.active {
                left: 0;
            }
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            .main-content.active {
                margin-left: 260px;
            }
        }

        /* Collapsed Sidebar (Desktop) */
        @media (min-width: 992px) {
            .sidebar.collapsed {
                width: 80px;
                padding: 24px 8px;
            }
            .sidebar.collapsed .sidebar-brand span,
            .sidebar.collapsed .nav-link-custom span,
            .sidebar.collapsed .user-details,
            .sidebar.collapsed .logout-btn span {
                display: none;
            }
            .sidebar.collapsed .sidebar-brand {
                justify-content: center;
                padding-left: 0;
                margin-bottom: 24px;
            }
            .sidebar.collapsed .nav-link-custom {
                justify-content: center;
                padding: 12px 0;
                gap: 0;
            }
            .sidebar.collapsed .logout-btn {
                justify-content: center;
                padding: 10px 0;
                gap: 0;
            }
            .sidebar.collapsed .user-info {
                justify-content: center;
                padding: 8px 0;
                gap: 0;
            }
            .main-content.collapsed {
                margin-left: 80px;
            }
        }
    </style>
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div>
            <div class="sidebar-brand">
                <i class="ti ti-tool"></i>
                <span>Masman Sejahtera</span>
            </div>
            
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}" class="nav-link-custom {{ Request::routeIs('dashboard') ? 'active' : '' }}">
                        <i class="ti ti-layout-dashboard"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('customers.index') }}" class="nav-link-custom {{ Request::routeIs('customers.*') ? 'active' : '' }}">
                        <i class="ti ti-users"></i>
                        <span>Customers</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('service-orders.index') }}" class="nav-link-custom {{ Request::routeIs('service-orders.*') || Request::routeIs('payments.*') ? 'active' : '' }}">
                        <i class="ti ti-clipboard-list"></i>
                        <span>Service Orders</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('inventory.index') }}" class="nav-link-custom {{ Request::routeIs('inventory.*') ? 'active' : '' }}">
                        <i class="ti ti-package"></i>
                        <span>Inventory</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('reports.dashboard') }}" class="nav-link-custom {{ Request::routeIs('reports.*') ? 'active' : '' }}">
                        <i class="ti ti-chart-bar"></i>
                        <span>Reports & Analytics</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('audit-logs.index') }}" class="nav-link-custom {{ Request::routeIs('audit-logs.*') ? 'active' : '' }}">
                        <i class="ti ti-history"></i>
                        <span>Audit Logs</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="sidebar-user">
            @auth
            <div class="user-info">
                <div class="user-avatar">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </div>
                <div class="user-details">
                    <span class="user-name">{{ Auth::user()->name }}</span>
                    <span class="user-role">{{ Auth::user()->role }}</span>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="logout-btn">
                    <i class="ti ti-logout"></i>
                    <span>Log Out</span>
                </button>
            </form>
            @else
            <div class="p-2 text-center">
                <a href="{{ route('login') }}" class="btn btn-sm btn-outline-light w-100">Log In</a>
            </div>
            @endauth
        </div>
    </div>

    <!-- Main Content Container -->
    <div class="main-content" id="content">
        <!-- Breadcrumb & Top Bar -->
        <div class="d-flex align-items-center mb-4 gap-3">
            <button class="btn btn-outline-secondary" id="sidebarToggle" style="border-radius: 8px;">
                <i class="ti ti-menu-2"></i>
            </button>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-muted">Home</a></li>
                    @yield('breadcrumb')
                </ol>
            </nav>
        </div>

        <!-- Flash Alert Messages -->
        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="ti ti-circle-check-filled me-2" style="font-size: 16px;"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="ti ti-alert-triangle-filled me-2" style="font-size: 16px;"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        <!-- Main View Content -->
        @yield('content')
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Sidebar Toggle Script -->
    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            if (window.innerWidth > 992) {
                document.getElementById('sidebar').classList.toggle('collapsed');
                document.getElementById('content').classList.toggle('collapsed');
            } else {
                document.getElementById('sidebar').classList.toggle('active');
                document.getElementById('content').classList.toggle('active');
            }
        });
    </script>
    @yield('scripts')
</body>
</html>
