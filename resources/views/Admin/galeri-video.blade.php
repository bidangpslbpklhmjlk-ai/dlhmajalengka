<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Galeri Video - Admin DLH</title>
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
            @include('Admin.partials.sidebar', ['active' => 'video'])

            <!-- KONTEN UTAMA ADMIN -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">

                <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
                    <div>
                        <h1 class="h4 fw-bold text-dark mb-1">Galeri Video</h1>
                        <p class="text-muted small mb-0">Tambahkan video dengan mengunggah file atau memakai link YouTube.</p>
                    </div>
                    <button class="btn btn-success btn-sm px-3 py-2 rounded-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Video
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
                                    <th>Sampul</th>
                                    <th>Judul</th>
                                    <th>Sumber</th>
                                    <th>Tanggal</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($videos as $index => $item)
                                <tr>
                                    <td>{{ $videos->firstItem() + $index }}</td>
                                    <td><img src="{{ $item->thumbnail_url }}" class="thumb" alt="Sampul"></td>
                                    <td class="judul-cell"><div class="fw-bold text-dark">{{ \Illuminate\Support\Str::limit($item->judul, 90) }}</div></td>
                                    <td>
                                        @if($item->isYoutube())
                                            <span class="badge bg-danger">YouTube</span>
                                        @else
                                            <span class="badge bg-secondary">Lokal</span>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">{{ $item->tanggal?->locale('id')->translatedFormat('d M Y') }}</td>
                                    <td class="text-center text-nowrap">
                                        <a href="{{ $item->isYoutube() ? 'https://www.youtube.com/watch?v=' . $item->youtube_id : $item->file_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary me-1" title="Putar video">
                                            <i class="bi bi-play-circle"></i>
                                        </a>
                                        <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editModal{{ $item->_id }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form action="{{ route('admin.galeri.video.destroy', $item->_id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus video ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Belum ada video. Klik "Tambah Video" untuk menambahkan yang pertama.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $videos->links('pagination::bootstrap-5') }}
                    </div>
                </div>

            </main>
        </div>
    </div>

    <!-- MODAL EDIT (di luar tabel dan main). Jenis sumber tidak bisa diubah. -->
    @foreach($videos as $item)
    @php $isOld = old('_modal') === 'editModal' . $item->_id; @endphp
    <div class="modal fade" id="editModal{{ $item->_id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <form action="{{ route('admin.galeri.video.update', $item->_id) }}" method="POST" enctype="multipart/form-data" class="modal-content bg-white shadow-lg">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="editModal{{ $item->_id }}">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Video <span class="badge {{ $item->isYoutube() ? 'bg-danger' : 'bg-secondary' }} ms-1">{{ $item->isYoutube() ? 'YouTube' : 'Lokal' }}</span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start">
                    @if($isOld && $errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Judul Video</label>
                        <input type="text" name="judul" value="{{ $isOld ? old('judul') : $item->judul }}" class="form-control" maxlength="255" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tanggal</label>
                        <input type="date" name="tanggal" value="{{ $isOld ? old('tanggal') : $item->tanggal?->format('Y-m-d') }}" class="form-control" required>
                    </div>

                    @if($item->isYoutube())
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Link YouTube</label>
                            <input type="text" name="youtube_url" value="{{ $isOld ? old('youtube_url') : 'https://www.youtube.com/watch?v=' . $item->youtube_id }}" class="form-control" maxlength="255" required>
                        </div>
                    @else
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Ganti File Video (Opsional)</label>
                            <input type="file" name="file" class="form-control" accept="video/mp4,video/webm,video/ogg">
                            <small class="text-muted">Biarkan kosong jika tidak ingin mengganti video. MP4, WEBM, atau OGG, maksimal 50 MB.</small>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ganti Sampul (Opsional)</label>
                        <input type="file" name="thumbnail" class="form-control" accept="image/png,image/jpeg,image/webp">
                        <small class="text-muted">Biarkan kosong jika tidak ingin mengubah sampul. Maksimal 4 MB.</small>
                        <div class="mt-2"><img src="{{ $item->thumbnail_url }}" class="thumb" alt="Sampul saat ini"></div>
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
    @php
        $addOld = old('_modal') === 'addModal';
        $addSumber = $addOld ? old('sumber', 'lokal') : 'lokal';
    @endphp
    <div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <form action="{{ route('admin.galeri.video.store') }}" method="POST" enctype="multipart/form-data" class="modal-content bg-white shadow-lg" id="addVideoForm">
                @csrf
                <input type="hidden" name="_modal" value="addModal">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Video</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start">
                    @if($addOld && $errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Judul Video</label>
                        <input type="text" name="judul" value="{{ $addOld ? old('judul') : '' }}" class="form-control" maxlength="255" required placeholder="Contoh: Geber Jumat Bersih Lingkungan">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Tanggal</label>
                            <input type="date" name="tanggal" value="{{ $addOld ? old('tanggal') : now()->format('Y-m-d') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Sumber Video</label>
                            <select name="sumber" id="sumberSelect" class="form-select">
                                <option value="lokal" {{ $addSumber === 'lokal' ? 'selected' : '' }}>Unggah file video</option>
                                <option value="youtube" {{ $addSumber === 'youtube' ? 'selected' : '' }}>Link YouTube</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3" id="grpLokal">
                        <label class="form-label fw-semibold">File Video</label>
                        <input type="file" name="file" id="inpFile" class="form-control" accept="video/mp4,video/webm,video/ogg">
                        <small class="text-muted">MP4, WEBM, atau OGG, maksimal 50 MB. Format MP4 (H.264) paling aman diputar di semua browser.</small>
                    </div>

                    <div class="mb-3" id="grpYoutube">
                        <label class="form-label fw-semibold">Link YouTube</label>
                        <input type="text" name="youtube_url" id="inpYoutube" value="{{ $addOld ? old('youtube_url') : '' }}" class="form-control" maxlength="255" placeholder="https://www.youtube.com/watch?v=...">
                        <small class="text-muted">Bisa link biasa, youtu.be, atau shorts.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Sampul <span id="thumbHint" class="text-muted fw-normal"></span></label>
                        <input type="file" name="thumbnail" id="inpThumb" class="form-control" accept="image/png,image/jpeg,image/webp">
                        <small class="text-muted">JPG, PNG, atau WEBP, maksimal 4 MB. Gunakan gambar landscape (16:9).</small>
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
    <script>
        // Tampilkan isian sesuai sumber video, dan atur kolom mana yang wajib diisi
        (function () {
            var sel = document.getElementById('sumberSelect');
            if (!sel) return;
            var grpLokal = document.getElementById('grpLokal');
            var grpYoutube = document.getElementById('grpYoutube');
            var inpFile = document.getElementById('inpFile');
            var inpYoutube = document.getElementById('inpYoutube');
            var inpThumb = document.getElementById('inpThumb');
            var hint = document.getElementById('thumbHint');

            function apply() {
                var lokal = sel.value === 'lokal';
                grpLokal.classList.toggle('d-none', !lokal);
                grpYoutube.classList.toggle('d-none', lokal);
                inpFile.required = lokal;
                inpThumb.required = lokal;
                inpYoutube.required = !lokal;
                hint.textContent = lokal ? '(wajib)' : '(opsional, otomatis dari YouTube)';
            }
            sel.addEventListener('change', apply);
            apply();
        })();
    </script>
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
