<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Artikel - Admin DLH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/sidebar-admin.css') }}">
    <link rel=\"stylesheet\" href=\"{{ asset('css/dashboard-admin.css') }}\">
</head>
<body>

    @include('Admin.partials.topbar')

    <div class="container-fluid">
        <div class="row">

            <!-- SIDEBAR ADMIN -->
            @include('Admin.partials.sidebar', ['active' => 'artikel'])

            <!-- KONTEN UTAMA ADMIN -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">

                <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
                    <div>
                        <h1 class="h4 fw-bold text-dark mb-1">Manajemen Artikel</h1>
                        <p class="text-muted small mb-0">Kelola judul, isi, foto, tanggal, dan penulis artikel.</p>
                    </div>
                    <!-- Tombol Pemicu Modal Tambah -->
                    <button class="btn btn-success btn-sm px-3 py-2 rounded-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                        <i class="bi bi-plus-lg me-1"></i> Tulis Artikel
                    </button>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Tabel Data Artikel -->
                <div class="card table-card p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Foto</th>
                                    <th>Judul</th>
                                    <th>Penulis</th>
                                    <th>Tanggal</th>
                                    <th class="text-center">Dilihat</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($artikels as $index => $item)
                                <tr>
                                    <td>{{ $artikels->firstItem() + $index }}</td>
                                    <td>
                                        @if($item->foto)
                                            <img src="{{ $item->foto_url }}" class="thumb" alt="Foto">
                                        @else
                                            <span class="badge bg-secondary">Tidak ada</span>
                                        @endif
                                    </td>
                                    <td class="judul-cell">
                                        <div class="fw-bold text-dark">{{ \Illuminate\Support\Str::limit($item->judul, 90) }}</div>
                                        <small class="text-muted">/{{ $item->slug }}</small>
                                    </td>
                                    <td>{{ $item->penulis }}</td>
                                    <td class="text-nowrap">{{ $item->tanggal?->locale('id')->translatedFormat('d M Y') }}</td>
                                    <td class="text-center">{{ $item->views ?? 0 }}</td>
                                    <td class="text-center text-nowrap">
                                        <!-- Tombol Lihat di website -->
                                        <a href="{{ route('client.artikel.detail', $item->slug) }}" target="_blank" class="btn btn-sm btn-outline-secondary me-1" title="Lihat di website">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <!-- Tombol Edit -->
                                        <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editModal{{ $item->_id }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <!-- Tombol Hapus -->
                                        <form action="{{ route('admin.artikel.destroy', $item->_id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus artikel ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Belum ada artikel. Klik "Tulis Artikel" untuk membuat yang pertama.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $artikels->links('pagination::bootstrap-5') }}
                    </div>
                </div>

            </main>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- SEMUA MODAL EDIT DILETAKKAN DI LUAR TABEL DAN LUAR MAIN  -->
    <!-- ========================================================= -->
    @foreach($artikels as $item)
    @php $isOld = old('_modal') === 'editModal' . $item->_id; @endphp
    <div class="modal fade" id="editModal{{ $item->_id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form action="{{ route('admin.artikel.update', $item->_id) }}" method="POST" enctype="multipart/form-data" class="modal-content bg-white shadow-lg">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="editModal{{ $item->_id }}">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Artikel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start">
                    @if($isOld && $errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Judul Artikel</label>
                        <input type="text" name="judul" value="{{ $isOld ? old('judul') : $item->judul }}" class="form-control" maxlength="255" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Penulis</label>
                            <input type="text" name="penulis" value="{{ $isOld ? old('penulis') : $item->penulis }}" class="form-control" maxlength="100" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Tanggal Dibuat</label>
                            <input type="date" name="tanggal" value="{{ $isOld ? old('tanggal') : $item->tanggal?->format('Y-m-d') }}" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Isi Artikel</label>
                        <textarea name="isi" rows="9" class="form-control" required>{{ $isOld ? old('isi') : $item->isi }}</textarea>
                        <small class="text-muted">Beri satu baris kosong di antara paragraf agar tampil sebagai paragraf terpisah.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ganti Foto (Opsional)</label>
                        <input type="file" name="foto" class="form-control" accept="image/png,image/jpeg,image/webp">
                        <small class="text-muted">Biarkan kosong jika tidak ingin mengubah foto. Maksimal 4 MB.</small>
                        @if($item->foto)
                            <div class="mt-2"><img src="{{ $item->foto_url }}" class="thumb" alt="Foto saat ini"></div>
                        @endif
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

    <!-- MODAL TULIS ARTIKEL -->
    @php $addOld = old('_modal') === 'addModal'; @endphp
    <div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form action="{{ route('admin.artikel.store') }}" method="POST" enctype="multipart/form-data" class="modal-content bg-white shadow-lg">
                @csrf
                <input type="hidden" name="_modal" value="addModal">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tulis Artikel Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start">
                    @if($addOld && $errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Judul Artikel</label>
                        <input type="text" name="judul" value="{{ $addOld ? old('judul') : '' }}" class="form-control" maxlength="255" required placeholder="Contoh: Cara Memilah Sampah Rumah Tangga dengan Benar">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Penulis</label>
                            <input type="text" name="penulis" value="{{ $addOld ? old('penulis') : '' }}" class="form-control" maxlength="100" required placeholder="Contoh: Chandra, Altaf">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Tanggal Dibuat</label>
                            <input type="date" name="tanggal" value="{{ $addOld ? old('tanggal') : now()->format('Y-m-d') }}" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Isi Artikel</label>
                        <textarea name="isi" rows="9" class="form-control" required placeholder="Tulis isi artikel di sini...">{{ $addOld ? old('isi') : '' }}</textarea>
                        <small class="text-muted">Beri satu baris kosong di antara paragraf agar tampil sebagai paragraf terpisah.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Foto Artikel</label>
                        <input type="file" name="foto" class="form-control" accept="image/png,image/jpeg,image/webp" required>
                        <small class="text-muted">JPG, PNG, atau WEBP, maksimal 4 MB. Gunakan foto landscape agar tampil rapi.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm">Publikasikan</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @if($errors->any() && old('_modal'))
    <script>
        // Buka kembali modal yang gagal disimpan, supaya isian dan pesan error terlihat
        document.addEventListener('DOMContentLoaded', function () {
            var el = document.getElementById(@json(old('_modal')));
            if (el) new bootstrap.Modal(el).show();
        });
    </script>
    @endif
    @include('Admin.partials.push-notification')
</body>
</html>
