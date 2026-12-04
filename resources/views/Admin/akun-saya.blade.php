<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun Saya - Admin DLH Majalengka</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/dashboard-admin.css') }}">
</head>
<body>

    @include('Admin.partials.topbar')

    <div class="container-fluid">
        <div class="row">
            @include('Admin.partials.sidebar', ['active' => 'akun-saya'])

            <main class="col-md-9 ms-sm-auto col-lg-10 px-3 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-1 pb-3 mb-4 border-bottom gap-2">
                    <div>
                        <h1 class="h4 fw-bold text-dark mb-1">Akun Saya</h1>
                        <p class="text-muted small mb-0">Perbarui username dan password akun yang sedang digunakan.</p>
                    </div>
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
                    <div class="col-12 col-lg-4">
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-body text-center p-4">
                                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary fw-bold"
                                     style="width: 72px; height: 72px; font-size: 1.6rem;">
                                    {{ strtoupper(substr($admin->name ?: 'A', 0, 1)) }}
                                </div>
                                <h5 class="fw-bold mb-1">{{ $admin->name }}</h5>
                                <span class="badge text-bg-primary mb-3">
                                    {{ config('bidang.roles.' . $admin->role . '.label', $admin->role) }}
                                </span>

                                <div class="text-start small border-top pt-3">
                                    <div class="d-flex justify-content-between py-1">
                                        <span class="text-muted">Username</span>
                                        <strong>{{ $admin->username }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between py-1">
                                        <span class="text-muted">Email</span>
                                        <span class="text-break">{{ $admin->email ?: '-' }}</span>
                                    </div>
                                </div>

                                @if ($admin->isSuperAdmin())
                                    <a href="{{ route('admin.kelola-akun.index') }}" class="btn btn-outline-primary btn-sm w-100 mt-4">
                                        <i class="bi bi-people-gear me-1"></i> Kelola Akun Admin
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-8">
                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-header bg-white border-0 pt-4 px-4">
                                <h2 class="h6 fw-bold mb-1">
                                    <i class="bi bi-bell me-2"></i> Notifikasi Perangkat
                                </h2>
                                <p class="text-muted small mb-0">Aktifkan agar notifikasi permohonan tetap masuk ke HP/laptop walau website sedang ditutup.</p>
                            </div>
                            <div class="card-body px-4 pb-4">
                                @if (config('services.onesignal.app_id') && config('services.onesignal.rest_api_key'))
                                    <div id="push-status" class="alert alert-secondary small mb-3">
                                        Memeriksa status notifikasi perangkat...
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button" id="push-enable" class="btn btn-primary btn-sm px-4">
                                            <i class="bi bi-bell-fill me-1"></i> Aktifkan Notifikasi
                                        </button>
                                        <button type="button" id="push-disable" class="btn btn-outline-secondary btn-sm px-4">
                                            <i class="bi bi-bell-slash me-1"></i> Nonaktifkan Perangkat Ini
                                        </button>
                                    </div>
                                    <p class="text-muted small mt-3 mb-0">
                                        Gunakan HTTPS saat di hosting. Di iPhone, buka dari browser lalu tambah ke Home Screen.
                                    </p>
                                @else
                                    <div class="alert alert-warning small mb-0">
                                        OneSignal belum dikonfigurasi. Isi <code>ONESIGNAL_APP_ID</code> dan <code>ONESIGNAL_REST_API_KEY</code> di file <code>.env</code>, lalu jalankan <code>php artisan optimize:clear</code>.
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4 mb-4">
                            <div class="card-header bg-white border-0 pt-4 px-4">
                                <h2 class="h6 fw-bold mb-1">
                                    <i class="bi bi-person-badge me-2"></i> Ubah Username & Data Akun
                                </h2>
                                <p class="text-muted small mb-0">Username dipakai untuk login. Gunakan huruf, angka, titik, underscore, atau tanda hubung.</p>
                            </div>
                            <div class="card-body px-4 pb-4">
                                <form action="{{ route('admin.akun-saya.username') }}" method="POST">
                                    @csrf

                                    <div class="mb-3">
                                        <label for="name" class="form-label small fw-semibold">Nama Lengkap</label>
                                        <input type="text" id="name" name="name"
                                               class="form-control @error('name') is-invalid @enderror"
                                               value="{{ old('name', $admin->name) }}" required autocomplete="name">
                                        @error('name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label for="username" class="form-label small fw-semibold">Username</label>
                                        <input type="text" id="username" name="username"
                                               class="form-control @error('username') is-invalid @enderror"
                                               value="{{ old('username', $admin->username) }}" required autocomplete="username">
                                        @error('username')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-4">
                                        <label for="email" class="form-label small fw-semibold">Email</label>
                                        <input type="email" id="email" name="email"
                                               class="form-control @error('email') is-invalid @enderror"
                                               value="{{ old('email', $admin->email) }}" required autocomplete="email">
                                        @error('email')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-sm px-4">
                                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-header bg-white border-0 pt-4 px-4">
                                <h2 class="h6 fw-bold mb-1">
                                    <i class="bi bi-key me-2"></i> Ganti Password
                                </h2>
                                <p class="text-muted small mb-0">Password baru minimal 8 karakter dan harus dikonfirmasi.</p>
                            </div>
                            <div class="card-body px-4 pb-4">
                                <form action="{{ route('admin.akun-saya.password') }}" method="POST">
                                    @csrf

                                    <div class="mb-3">
                                        <label for="current_password" class="form-label small fw-semibold">Password Saat Ini</label>
                                        <input type="password" id="current_password" name="current_password"
                                               class="form-control @error('current_password') is-invalid @enderror"
                                               required autocomplete="current-password">
                                        @error('current_password')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="row g-3 mb-4">
                                        <div class="col-md-6">
                                            <label for="password" class="form-label small fw-semibold">Password Baru</label>
                                            <input type="password" id="password" name="password"
                                                   class="form-control @error('password') is-invalid @enderror"
                                                   required autocomplete="new-password">
                                            @error('password')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="col-md-6">
                                            <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                                            <input type="password" id="password_confirmation" name="password_confirmation"
                                                   class="form-control" required autocomplete="new-password">
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-outline-primary btn-sm px-4">
                                        <i class="bi bi-shield-lock me-1"></i> Perbarui Password
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @include('Admin.partials.push-notification')
    <script>
    (() => {
        const statusEl = document.getElementById('push-status');
        const enableBtn = document.getElementById('push-enable');
        const disableBtn = document.getElementById('push-disable');
        if (!statusEl || !window.DlhPush) return;

        const setStatus = (type, text) => {
            statusEl.className = 'alert small mb-3 alert-' + type;
            statusEl.textContent = text;
        };

        const render = async () => {
            try {
                const s = await window.DlhPush.status();
                if (!s.enabled) {
                    const reason = {
                        'not-configured': 'OneSignal belum dikonfigurasi di .env.',
                        'insecure': 'Push notification butuh HTTPS (atau localhost).',
                        'unsupported': 'Browser/perangkat ini tidak mendukung push notification.',
                    }[s.reason] || 'Push notification tidak tersedia.';
                    setStatus('warning', reason);
                    enableBtn.disabled = true;
                    disableBtn.disabled = true;
                    return;
                }
                if (s.optedIn) {
                    setStatus('success', 'Notifikasi perangkat AKTIF di browser ini.');
                    enableBtn.disabled = true;
                    disableBtn.disabled = false;
                } else {
                    setStatus('secondary', 'Notifikasi perangkat belum aktif. Klik "Aktifkan Notifikasi" lalu izinkan.');
                    enableBtn.disabled = false;
                    disableBtn.disabled = true;
                }
            } catch (e) {
                setStatus('danger', 'Gagal memeriksa status push: ' + (e.message || e));
            }
        };

        enableBtn?.addEventListener('click', async () => {
            enableBtn.disabled = true;
            setStatus('secondary', 'Meminta izin notifikasi...');
            try {
                await window.DlhPush.subscribe();
            } catch (e) {
                setStatus('danger', 'Gagal mengaktifkan notifikasi: ' + (e.message || e));
            }
            await render();
        });

        disableBtn?.addEventListener('click', async () => {
            disableBtn.disabled = true;
            setStatus('secondary', 'Menonaktifkan notifikasi perangkat ini...');
            try {
                await window.DlhPush.unsubscribe();
            } catch (e) {
                setStatus('danger', 'Gagal menonaktifkan notifikasi: ' + (e.message || e));
            }
            await render();
        });

        render();
    })();
    </script>
    @include('Admin.partials.push-notification')
</body>
</html>
