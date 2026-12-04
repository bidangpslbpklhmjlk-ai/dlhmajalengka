<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Galeri Foto - Admin DLH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/sidebar-admin.css') }}">
    <link rel=\"stylesheet\" href=\"{{ asset('css/dashboard-admin.css') }}\">
</head>
<body>

    @include('Admin.partials.topbar')

    <div class="container-fluid">
        <div class="row">

            <!-- SIDEBAR ADMIN -->
            @include('Admin.partials.sidebar', ['active' => 'foto'])

            <!-- KONTEN UTAMA ADMIN -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">

                <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
                    <div>
                        <h1 class="h4 fw-bold text-dark mb-1">Galeri Foto</h1>
                        <p class="text-muted small mb-0">Kelola judul, tanggal, dan foto kegiatan yang tampil di halaman Galeri Foto.</p>
                    </div>
                    <button class="btn btn-success btn-sm px-3 py-2 rounded-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Foto
                    </button>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="card table-card p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Foto</th>
                                    <th>Judul</th>
                                    <th>Tanggal</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($fotos as $index => $item)
                                <tr>
                                    <td>{{ $fotos->firstItem() + $index }}</td>
                                    <td>
                                        <a href="{{ $item->foto_url }}" target="_blank" title="Lihat ukuran penuh">
                                            <img src="{{ $item->foto_url }}" class="thumb" alt="Foto">
                                        </a>
                                    </td>
                                    <td class="judul-cell"><div class="fw-bold text-dark">{{ \Illuminate\Support\Str::limit($item->judul, 90) }}</div></td>
                                    <td class="text-nowrap">{{ $item->tanggal?->locale('id')->translatedFormat('d M Y') }}</td>
                                    <td class="text-center text-nowrap">
                                        <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editModal{{ $item->_id }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form action="{{ route('admin.galeri.foto.destroy', $item->_id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus foto ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Belum ada foto. Klik "Tambah Foto" untuk menambahkan yang pertama.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $fotos->links('pagination::bootstrap-5') }}
                    </div>
                </div>

            </main>
        </div>
    </div>

    <!-- MODAL EDIT (di luar tabel dan main) -->
    @foreach($fotos as $item)
    @php $isOld = old('_modal') === 'editModal' . $item->_id; @endphp
    <div class="modal fade" id="editModal{{ $item->_id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <form action="{{ route('admin.galeri.foto.update', $item->_id) }}" method="POST" enctype="multipart/form-data" class="modal-content bg-white shadow-lg">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="editModal{{ $item->_id }}">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Foto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start">
                    @if($isOld && $errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Judul / Keterangan</label>
                        <input type="text" name="judul" value="{{ $isOld ? old('judul') : $item->judul }}" class="form-control" maxlength="255" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tanggal</label>
                        <input type="date" name="tanggal" value="{{ $isOld ? old('tanggal') : $item->tanggal?->format('Y-m-d') }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ganti Foto (Opsional)</label>
                        <input type="file" name="foto" class="form-control" accept="image/png,image/jpeg,image/webp">
                        <small class="text-muted">Biarkan kosong jika tidak ingin mengubah foto. Maksimal 5 MB.</small>
                        <div class="mt-2"><img src="{{ $item->foto_url }}" class="thumb" alt="Foto saat ini"></div>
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

    <!-- MODAL TAMBAH -->
    @php $addOld = old('_modal') === 'addModal'; @endphp
    <div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <form action="{{ route('admin.galeri.foto.store') }}" method="POST" enctype="multipart/form-data" class="modal-content bg-white shadow-lg">
                @csrf
                <input type="hidden" name="_modal" value="addModal">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Foto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start">
                    @if($addOld && $errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Judul / Keterangan</label>
                        <input type="text" name="judul" value="{{ $addOld ? old('judul') : '' }}" class="form-control" maxlength="255" required placeholder="Contoh: Kegiatan Bersih-Bersih Sungai Cigasong">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tanggal</label>
                        <input type="date" name="tanggal" value="{{ $addOld ? old('tanggal') : now()->format('Y-m-d') }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Foto</label>
                        <input type="file" name="foto" class="form-control" accept="image/png,image/jpeg,image/webp" required>
                        <small class="text-muted">JPG, PNG, atau WEBP, maksimal 5 MB.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm">Simpan</button>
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
