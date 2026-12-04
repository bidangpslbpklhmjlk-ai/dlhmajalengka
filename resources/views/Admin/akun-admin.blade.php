<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Akun Admin - Admin DLH Majalengka</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/dashboard-admin.css') }}">
</head>
<body>

    @include('Admin.partials.topbar')

    <div class="container-fluid">
        <div class="row">
            @include('Admin.partials.sidebar', ['active' => 'kelola-akun'])

            <main class="col-md-9 ms-sm-auto col-lg-10 px-3 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-1 pb-3 mb-3 border-bottom gap-2">
                    <div>
                        <h1 class="h4 fw-bold text-dark mb-1">Kelola Akun Admin</h1>
                        <p class="text-muted small mb-0">Tambah, ubah, reset password, dan hapus akun administrator.</p>
                    </div>
                    <a href="{{ route('admin.kelola-akun.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Admin
                    </a>
                </div>

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="card border-0 shadow-sm rounded-4">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 55px;">No</th>
                                    <th>Nama & Email</th>
                                    <th style="width: 160px;">Username</th>
                                    <th style="width: 150px;">Role / Bidang</th>
                                    <th style="width: 210px;" class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($admins as $index => $item)
                                    @php $akunSaya = (string) $item->getKey() === (string) auth('admin')->id(); @endphp
                                    <tr class="{{ $akunSaya ? 'table-light' : '' }}">
                                        <td class="text-muted">{{ $index + 1 }}</td>
                                        <td>
                                            <div class="fw-semibold">
                                                {{ $item->name }}
                                                @if ($akunSaya)
                                                    <span class="badge text-bg-light border ms-1">Akun Anda</span>
                                                @endif
                                            </div>
                                            <div class="small text-muted">{{ $item->email ?: '-' }}</div>
                                        </td>
                                        <td><code>{{ $item->username }}</code></td>
                                        <td>
                                            <span class="badge text-bg-secondary">
                                                {{ config('bidang.roles.' . $item->role . '.label', $item->role) }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.kelola-akun.edit', $item) }}" class="btn btn-sm btn-outline-primary"
                                               title="Ubah data & reset password">
                                                <i class="bi bi-pencil-square me-1"></i> Ubah
                                            </a>
                                            @unless ($akunSaya)
                                                <form action="{{ route('admin.kelola-akun.destroy', $item) }}" method="POST" class="d-inline"
                                                      onsubmit="return confirm('Hapus akun {{ $item->username }}? Tindakan ini tidak bisa dibatalkan.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus akun">
                                                        <i class="bi bi-trash3"></i>
                                                    </button>
                                                </form>
                                            @endunless
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-5">
                                            <i class="bi bi-people fs-1 d-block mb-2"></i>
                                            Belum ada akun admin.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @include('Admin.partials.push-notification')
</body>
</html>
