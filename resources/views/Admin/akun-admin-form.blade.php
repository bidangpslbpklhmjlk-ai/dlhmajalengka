<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $admin->exists ? 'Ubah Admin' : 'Tambah Admin' }} - Admin DLH Majalengka</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/dashboard-admin.css') }}">
</head>
<body>

    @include('Admin.partials.topbar')

    <div class="container-fluid">
        <div class="row">
            @include('Admin.partials.sidebar', ['active' => 'kelola-akun-form'])

            <main class="col-md-9 ms-sm-auto col-lg-10 px-3 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-1 pb-3 mb-3 border-bottom gap-2">
                    <div>
                        <h1 class="h4 fw-bold text-dark mb-1">{{ $admin->exists ? 'Ubah Akun Admin' : 'Tambah Admin Baru' }}</h1>
                        <p class="text-muted small mb-0">
                            {{ $admin->exists ? 'Ubah username, data akun, role, atau reset passwordnya.' : 'Buat akun administrator baru beserta password awalnya.' }}
                        </p>
                    </div>
                    <a href="{{ route('admin.kelola-akun.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Kembali
                    </a>
                </div>

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <strong>Periksa kembali isian berikut:</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row g-4">
                    <div class="col-12 col-xl-7">
                        <form action="{{ $admin->exists ? route('admin.kelola-akun.update', $admin) : route('admin.kelola-akun.store') }}" method="POST">
                            @csrf
                            @if ($admin->exists)
                                @method('PUT')
                            @endif

                            <div class="card border-0 shadow-sm rounded-4">
                                <div class="card-header bg-white border-0 pt-4 px-4">
                                    <h2 class="h6 fw-bold mb-1"><i class="bi bi-person-lines-fill me-2"></i> Data Akun</h2>
                                </div>
                                <div class="card-body px-4 pb-4">
                                    <div class="mb-3">
                                        <label for="name" class="form-label small fw-semibold">Nama Lengkap</label>
                                        <input type="text" id="name" name="name"
                                               class="form-control @error('name') is-invalid @enderror"
                                               value="{{ old('name', $admin->name) }}" required autocomplete="name">
                                        @error('name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="username" class="form-label small fw-semibold">Username</label>
                                            <input type="text" id="username" name="username"
                                                   class="form-control @error('username') is-invalid @enderror"
                                                   value="{{ old('username', $admin->username) }}" required autocomplete="username">
                                            @error('username')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="col-md-6">
                                            <label for="email" class="form-label small fw-semibold">Email</label>
                                            <input type="email" id="email" name="email"
                                                   class="form-control @error('email') is-invalid @enderror"
                                                   value="{{ old('email', $admin->email) }}" required autocomplete="email">
                                            @error('email')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="mt-3">
                                        <label for="role" class="form-label small fw-semibold">Role / Bidang</label>
                                        <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                                            @foreach ($roles as $roleKey => $role)
                                                <option value="{{ $roleKey }}"
                                                    {{ old('role', $admin->role ?: \App\Models\Admin::ROLE_SUPER_ADMIN) === $roleKey ? 'selected' : '' }}>
                                                    {{ $role['label'] ?? $roleKey }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('role')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    @unless ($admin->exists)
                                        <div class="row g-3 mt-1">
                                            <div class="col-md-6">
                                                <label for="password" class="form-label small fw-semibold">Password Awal</label>
                                                <input type="password" id="password" name="password"
                                                       class="form-control @error('password') is-invalid @enderror"
                                                       required autocomplete="new-password">
                                                @error('password')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Password</label>
                                                <input type="password" id="password_confirmation" name="password_confirmation"
                                                       class="form-control" required autocomplete="new-password">
                                            </div>
                                        </div>
                                    @endunless
                                </div>
                                <div class="card-footer bg-white border-0 px-4 pb-4">
                                    <button type="submit" class="btn btn-primary btn-sm px-4">
                                        <i class="bi bi-save me-1"></i> {{ $admin->exists ? 'Simpan Perubahan' : 'Tambah Admin' }}
                                    </button>
                                </div>
                            </div>
                        </form>

                        @if ($admin->exists)
                            <div class="card border-0 shadow-sm rounded-4 mt-4">
                                <div class="card-header bg-white border-0 pt-4 px-4">
                                    <h2 class="h6 fw-bold mb-1"><i class="bi bi-key me-2"></i> Reset Password</h2>
                                    <p class="text-muted small mb-0">Password baru minimal 8 karakter. Password lama langsung tidak berlaku.</p>
                                </div>
                                <div class="card-body px-4 pb-4">
                                    <form action="{{ route('admin.kelola-akun.password', $admin) }}" method="POST">
                                        @csrf
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label for="reset_password" class="form-label small fw-semibold">Password Baru</label>
                                                <input type="password" id="reset_password" name="password"
                                                       class="form-control @error('password') is-invalid @enderror"
                                                       required autocomplete="new-password">
                                            </div>
                                            <div class="col-md-6">
                                                <label for="reset_password_confirmation" class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                                                <input type="password" id="reset_password_confirmation" name="password_confirmation"
                                                       class="form-control" required autocomplete="new-password">
                                            </div>
                                        </div>
                                        @error('password')
                                            <div class="text-danger small mt-2">{{ $message }}</div>
                                        @enderror
                                        <button type="submit" class="btn btn-outline-primary btn-sm px-4 mt-3">
                                            <i class="bi bi-shield-lock me-1"></i> Reset Password
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="col-12 col-xl-5">
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-body p-4">
                                <h2 class="h6 fw-bold mb-3"><i class="bi bi-info-circle me-2"></i> Catatan</h2>
                                <ul class="small text-muted mb-0">
                                    <li class="mb-2">Username dipakai sebagai kredensial login admin.</li>
                                    <li class="mb-2">Perubahan username tidak mengubah session login yang sedang aktif.</li>
                                    <li class="mb-2">Setiap admin hanya bisa melihat layanan sesuai bidangnya.</li>
                                    <li class="mb-0">Akun super admin tidak bisa diturunkan role-nya bila hanya ada satu super admin.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @include('Admin.partials.push-notification')
</body>
</html>
