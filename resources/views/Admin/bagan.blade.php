<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Bagan Struktural - Admin DLH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/sidebar-admin.css') }}">
    <link rel=\"stylesheet\" href=\"{{ asset('css/dashboard-admin.css') }}\">
</head>
<body>

    @include('Admin.partials.topbar')

    <div class="container-fluid">
        <div class="row">
            
            <!-- SIDEBAR ADMIN 
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse p-3">
                <div class="text-center mb-4 pt-2">
                    <div class="d-inline-flex align-items-center justify-content-center bg-white text-success rounded-3 p-2 mb-1 shadow-sm" style="width: 40px; height: 40px;">
                        <i class="bi bi-tree-fill fs-5"></i>
                    </div>
                    <h6 class="fw-bold mb-0 text-white" style="font-size: 0.95rem;">CMS DLH Majalengka</h6>
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item"><a href="{{ route('admin.dashboard') }}" class="nav-link"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a></li>
                    <li class="nav-item"><a href="{{ route('admin.bagan.index') }}" class="nav-link active"><i class="bi bi-diagram-3 me-2"></i> Bagan Struktural</a></li>
                </ul>
            </nav>-->
             <!-- SIDEBAR ADMIN -->
            @include('Admin.partials.sidebar', ['active' => 'bagan'])


            <!-- KONTEN UTAMA ADMIN -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                
                <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
                    <div>
                        <h1 class="h4 fw-bold text-dark mb-1">Manajemen Bagan Struktural</h1>
                        <p class="text-muted small mb-0">Kelola data pejabat, NIP, jabatan, dan foto organisasi.</p>
                    </div>
                    <!-- Tombol Pemicu Modal Tambah -->
                    <button class="btn btn-success btn-sm px-3 py-2 rounded-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Pejabat
                    </button>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Tabel Data Pejabat -->
                <div class="card table-card p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Foto</th>
                                    <th>Nama & NIP</th>
                                    <th>Jabatan</th>
                                    <th>Kategori</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($bagans as $index => $item)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        @if($item->photo)
                                              <img src="{{ asset('assets/img/' . $item->photo) }}" class="avatar-preview" alt="Foto">
                                        @else
                                            <span class="badge bg-secondary">Tidak ada</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $item->name }}</div>
                                        <small class="text-muted">NIP. {{ $item->nip }}</small>
                                    </td>
                                    <td>{{ $item->position }}</td>
                                    <td>
                                        <span class="badge {{ $item->category == 'leader' ? 'bg-warning text-dark' : 'bg-info text-dark' }}">
                                            {{ \App\Models\BaganStruktur::CATEGORIES[$item->category] ?? ucfirst($item->category) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <!-- Tombol Edit -->
                                        <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editModal{{ $item->_id }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <!-- Tombol Hapus -->
                                        <form action="{{ route('admin.bagan.destroy', $item->_id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Belum ada data pejabat yang dimasukkan.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- SEMUA MODAL EDIT DILETAKKAN DI LUAR TABEL DAN LUAR MAIN  -->
    <!-- ========================================================= -->
    @foreach($bagans as $item)
    <div class="modal fade" id="editModal{{ $item->_id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('admin.bagan.update', $item->_id) }}" method="POST" enctype="multipart/form-data" class="modal-content bg-white shadow-lg">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Data Pejabat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap & Gelar</label>
                        <input type="text" name="name" value="{{ $item->name }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">NIP</label>
                        <input type="text" name="nip" value="{{ $item->nip }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Jabatan</label>
                        <input type="text" name="position" value="{{ $item->position }}" class="form-control" required>
                    </div>
                    @include('Admin.partials.bagan-kategori', ['item' => $item])
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ganti Foto (Opsional)</label>
                        <input type="file" name="photo" class="form-control" accept="image/*">
                        <small class="text-muted">Biarkan kosong jika tidak ingin mengubah foto.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    @endforeach

    <!-- MODAL TAMBAH PEJABAT -->
    <div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('admin.bagan.store') }}" method="POST" enctype="multipart/form-data" class="modal-content bg-white shadow-lg">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Pejabat Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap & Gelar</label>
                        <input type="text" name="name" class="form-control" required placeholder="Contoh: Irwan, ST., M.Si.">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">NIP</label>
                        <input type="text" name="nip" class="form-control" required placeholder="Nomor Induk Pegawai">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Jabatan</label>
                        <input type="text" name="position" class="form-control" required placeholder="Contoh: Kepala Dinas Lingkungan Hidup">
                    </div>
                    @include('Admin.partials.bagan-kategori', ['item' => null])
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Foto Pejabat</label>
                        <input type="file" name="photo" class="form-control" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
    
@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <strong>Terjadi Kesalahan!</strong> Mohon periksa kembali inputan Anda:
        <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Tampilkan pilihan "Berada di bawah Bidang" hanya untuk kategori fungsional_bidang
        document.addEventListener('change', function (e) {
            if (!e.target.classList.contains('js-category')) return;
            var wrap = e.target.closest('form').querySelector('.js-parent-wrap');
            if (wrap) wrap.style.display = e.target.value === 'fungsional_bidang' ? '' : 'none';
        });
    </script>
    @include('Admin.partials.push-notification')
</body>
</html>