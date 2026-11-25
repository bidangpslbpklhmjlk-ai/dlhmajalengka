<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Super Admin DLH Majalengka</title>
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/login-admin.css') }}">
</head>
<body class="d-flex align-items-center justify-content-center p-3">

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                
                <div class="card card-login shadow-lg p-4 p-md-5">
                    
                    <!-- Header & Logo -->
                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center text-success rounded-4 p-3 mb-3 shadow-sm" >
                            <img src="{{ asset('assets/img/logo-dlh-1.png') }} "style="width: 200px; height: 50px;">
                        </div>
                        <h1 class="h5 fw-bold text-dark mb-1">Dinas Lingkungan Hidup</h1>
                        <p class="text-success fw-semibold small text-uppercase tracking-wide mb-0">Kabupaten Majalengka</p>
                    </div>

                    <!-- Pesan Error -->
                    @if ($errors->any())
                        <div class="alert alert-danger d-flex align-items-center gap-2 py-2 px-3 small rounded-3 mb-4 shadow-sm" role="alert">
                            <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                            <div>{{ $errors->first() }}</div>
                        </div>
                    @endif

                    <!-- Form Login -->
                    <form action="{{ route('admin.login.submit') }}" method="POST">
                        @csrf
                        
                        <div class="mb-3">
                            <label class="form-label text-secondary fw-semibold small text-uppercase">Username Admin</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 rounded-start-3 text-muted"><i class="bi bi-person"></i></span>
                                <input type="text" name="username" value="{{ old('username') }}" required 
                                    placeholder="Masukkan username..."
                                    class="form-control bg-light border-start-0 rounded-end-3 py-2 fs-6">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label text-secondary fw-semibold small text-uppercase">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 rounded-start-3 text-muted"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" required 
                                    placeholder="••••••••••••"
                                    class="form-control bg-light border-start-0 rounded-end-3 py-2 fs-6">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100 py-2.5 fw-semibold rounded-3 shadow-sm d-flex align-items-center justify-content-center gap-2">
                            <span>Masuk ke Panel</span>
                            <i class="bi bi-arrow-right"></i>
                        </button>
                    </form>

                    <!-- Footer Kecil -->
                    <div class="text-center mt-4 text-muted small" style="font-size: 0.75rem;">
                        &copy; 2026 Dinas Lingkungan Hidup Kab. Majalengka
                    </div>

                </div>

            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>