<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - CV Masman Sejahtera</title>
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
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }

        .register-card {
            width: 100%;
            max-width: 480px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3), 0 8px 10px -6px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            border: none;
            padding: 36px 32px;
        }

        .brand-logo {
            width: 48px;
            height: 48px;
            background: #e6f4ea;
            color: #10b981;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin: 0 auto 16px auto;
        }

        .register-title {
            font-size: 22px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
            text-align: center;
        }

        .register-subtitle {
            font-size: 13px;
            color: #64748b;
            text-align: center;
            margin-bottom: 24px;
        }

        .form-label {
            font-size: 13px;
            font-weight: 500;
            color: #334155;
            margin-bottom: 6px;
        }

        .form-control, .form-select {
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 14px;
            border: 1px solid #cbd5e1;
            transition: all 0.2s;
        }

        .form-control:focus, .form-select:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15);
        }

        .btn-primary-custom {
            background: #10b981;
            border: none;
            color: #ffffff;
            padding: 12px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 8px;
            width: 100%;
            transition: all 0.2s;
        }

        .btn-primary-custom:hover {
            background: #059669;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>

    <div class="register-card">
        <div class="brand-logo">
            <i class="ti ti-user-plus"></i>
        </div>
        <h1 class="register-title">Daftar Akun Baru</h1>
        <p class="register-subtitle">Buat akun staf atau admin untuk sistem Masman Sejahtera</p>

        @if($errors->any())
        <div class="alert alert-danger p-2" role="alert">
            <ul class="mb-0 ps-3" style="font-size: 13px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form action="{{ route('register.post') }}" method="POST">
            @csrf
            <div class="mb-3">
                <label for="name" class="form-label">Nama Lengkap</label>
                <input 
                    type="text" 
                    name="name" 
                    id="name" 
                    class="form-control" 
                    placeholder="Nama Lengkap" 
                    value="{{ old('name') }}" 
                    required 
                    autofocus
                >
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Alamat Email</label>
                <input 
                    type="email" 
                    name="email" 
                    id="email" 
                    class="form-control" 
                    placeholder="nama@perusahaan.com" 
                    value="{{ old('email') }}" 
                    required
                >
            </div>

            <div class="mb-3">
                <label for="role" class="form-label">Peran (Role)</label>
                <select name="role" id="role" class="form-select" required>
                    <option value="staff" {{ old('role') == 'staff' ? 'selected' : '' }}>Staff Bengkel</option>
                    <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>Administrator</option>
                </select>
            </div>

            <div class="row mb-3">
                <div class="col-6">
                    <label for="password" class="form-label">Password</label>
                    <input 
                        type="password" 
                        name="password" 
                        id="password" 
                        class="form-control" 
                        placeholder="••••••••" 
                        required
                    >
                </div>
                <div class="col-6">
                    <label for="password_confirmation" class="form-label">Konfirmasi</label>
                    <input 
                        type="password" 
                        name="password_confirmation" 
                        id="password_confirmation" 
                        class="form-control" 
                        placeholder="••••••••" 
                        required
                    >
                </div>
            </div>

            <button type="submit" class="btn btn-primary-custom mt-2">
                Daftar Akun
            </button>
        </form>

        <div class="text-center mt-3">
            <p class="text-muted mb-0" style="font-size: 13px;">
                Sudah punya akun? <a href="{{ route('login') }}" class="text-decoration-none text-emerald" style="color: #10b981; font-weight: 600;">Log in di sini</a>
            </p>
        </div>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
