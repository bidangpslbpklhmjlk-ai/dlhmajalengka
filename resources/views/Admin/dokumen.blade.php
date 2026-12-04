<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Dokumen - Admin DLH</title>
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
            @include('Admin.partials.sidebar', ['active' => 'dokumen'])

            <!-- KONTEN UTAMA ADMIN -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">

                <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
                    <div>
                        <h1 class="h4 fw-bold text-dark mb-1">Manajemen Dokumen</h1>
                        <p class="text-muted small mb-0">Kelola dokumen yang bisa dilihat dan diunduh publik (PDF, Word, Excel, PowerPoint, ZIP).</p>
                    </div>
                    <button class="btn btn-success btn-sm px-3 py-2 rounded-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Dokumen
                    </button>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="card table-card p-4">

                    <!-- Pencarian -->
                    <form method="GET" action="{{ route('admin.dokumen.index') }}" class="d-flex gap-2 mb-3">
                        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari judul atau nomor dokumen...">
                        <button type="submit" class="btn btn-outline-success px-3"><i class="bi bi-search"></i></button>
                        @if($q !== '')
                            <a href="{{ route('admin.dokumen.index') }}" class="btn btn-outline-secondary px-3" title="Hapus pencarian"><i class="bi bi-x-lg"></i></a>
                        @endif
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Dokumen</th>
                                    <th>Kategori</th>
                                    <th class="text-center">Tahun</th>
                                    <th>Ukuran</th>
                                    <th class="text-center">Diunduh</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($dokumens as $index => $item)
                                <tr>
                                    <td>{{ $dokumens->firstItem() + $index }}</td>
                                    <td class="judul-cell">
                                        <div class="d-flex align-items-center gap-3">
                                            <i class="bi {{ $item->bi_ikon }} file-ico"></i>
                                            <div>
                                                <div class="fw-bold text-dark">{{ \Illuminate\Support\Str::limit($item->judul, 90) }}</div>
                                                @if($item->nomor)<small class="text-muted">{{ $item->nomor }}</small>@endif
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-info-subtle text-info-emphasis">{{ $item->kategori }}</span></td>
                                    <td class="text-center">{{ $item->tahun }}</td>
                                    <td class="text-nowrap">{{ $item->ukuran_format }} <small class="text-muted">{{ strtoupper($item->ekstensi) }}</small></td>
                                    <td class="text-center">{{ $item->unduhan ?? 0 }}</td>
                                    <td class="text-center text-nowrap">
                                        <!-- Lihat / unduh (memakai halaman publik) -->
                                        @if($item->isPdf())
                                            <a href="{{ route('client.dokumen.lihat', $item->_id) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary me-1" title="Lihat">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('client.dokumen.unduh', $item->_id) }}" class="btn btn-sm btn-outline-success me-1" title="Unduh">
                                            <i class="bi bi-download"></i>
                                        </a>
                                        <!-- Edit -->
                                        <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editModal{{ $item->_id }}" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <!-- Hapus -->
                                        <form action="{{ route('admin.dokumen.destroy', $item->_id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus dokumen ini beserta filenya?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        {{ $q !== '' ? 'Tidak ada dokumen yang cocok dengan pencarian.' : 'Belum ada dokumen. Klik "Tambah Dokumen" untuk menambahkan yang pertama.' }}
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $dokumens->links('pagination::bootstrap-5') }}
                    </div>
                </div>

            </main>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL EDIT (di luar tabel dan main)                       -->
    <!-- ========================================================= -->
    @foreach($dokumens as $item)
    @php $isOld = old('_modal') === 'editModal' . $item->_id; @endphp
    <div class="modal fade" id="editModal{{ $item->_id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form action="{{ route('admin.dokumen.update', $item->_id) }}" method="POST" enctype="multipart/form-data" class="modal-content bg-white shadow-lg">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="editModal{{ $item->_id }}">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Dokumen</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start">
                    @if($isOld && $errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Judul Dokumen</label>
                        <input type="text" name="judul" value="{{ $isOld ? old('judul') : $item->judul }}" class="form-control" maxlength="255" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Nomor Dokumen <span class="text-muted fw-normal">(opsional)</span></label>
                            <input type="text" name="nomor" value="{{ $isOld ? old('nomor') : $item->nomor }}" class="form-control" maxlength="100">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Kategori</label>
                            <select name="kategori" class="form-select" required>
                                @foreach($kategoriList as $k)
                                    <option value="{{ $k }}" {{ ($isOld ? old('kategori') : $item->kategori) === $k ? 'selected' : '' }}>{{ $k }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="form-label fw-semibold">Tahun</label>
                            <input type="number" name="tahun" value="{{ $isOld ? old('tahun') : $item->tahun }}" class="form-control" min="1990" max="{{ now()->year + 1 }}" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Keterangan <span class="text-muted fw-normal">(opsional)</span></label>
                        <textarea name="keterangan" rows="2" class="form-control" maxlength="500">{{ $isOld ? old('keterangan') : $item->keterangan }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ganti File (Opsional)</label>
                        <input type="file" name="file" class="form-control" accept=".pdf">
                        <small class="text-muted">Biarkan kosong jika tidak ingin mengganti file. Maksimal 20 MB.</small>
                        <div class="mt-2 small">File saat ini: <strong>{{ strtoupper($item->ekstensi) }}</strong>, {{ $item->ukuran_format }}</div>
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

    <!-- MODAL TAMBAH DOKUMEN -->
    @php $addOld = old('_modal') === 'addModal'; @endphp
    <div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form action="{{ route('admin.dokumen.store') }}" method="POST" enctype="multipart/form-data" class="modal-content bg-white shadow-lg">
                @csrf
                <input type="hidden" name="_modal" value="addModal">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Dokumen</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start">
                    @if($addOld && $errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Judul Dokumen</label>
                        <input type="text" name="judul" value="{{ $addOld ? old('judul') : '' }}" class="form-control" maxlength="255" required placeholder="Contoh: Laporan Kinerja Instansi Pemerintah 2025">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Nomor Dokumen <span class="text-muted fw-normal">(opsional)</span></label>
                            <input type="text" name="nomor" value="{{ $addOld ? old('nomor') : '' }}" class="form-control" maxlength="100" placeholder="Contoh: 660/123/DLH/2025">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Kategori</label>
                            <select name="kategori" class="form-select" required>
                                @foreach($kategoriList as $k)
                                    <option value="{{ $k }}" {{ ($addOld ? old('kategori') : '') === $k ? 'selected' : '' }}>{{ $k }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="form-label fw-semibold">Tahun</label>
                            <input type="number" name="tahun" value="{{ $addOld ? old('tahun') : now()->year }}" class="form-control" min="1990" max="{{ now()->year + 1 }}" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Keterangan <span class="text-muted fw-normal">(opsional)</span></label>
                        <textarea name="keterangan" rows="2" class="form-control" maxlength="500" placeholder="Ringkasan singkat isi dokumen">{{ $addOld ? old('keterangan') : '' }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">File Dokumen</label>
                        <input type="file" name="file" class="form-control" accept=".pdf" required>
                        <small class="text-muted">File harus berformat PDF.</small>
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
