<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permohonan Penyuluhan - Dinas Lingkungan Hidup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/adiwiyata.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  
</head>
<body>

    <div class="container d-flex justify-content-center align-items-center">
        <div class="card form-card p-4 p-md-5">

            <!-- Logo & Header -->
            <div class="text-center mb-4">
                <div class="logo-icon">
                    <img src="{{ asset('assets/img/logo-dlh-1.png') }}">
                </div>
                <h4 class="fw-bold text-dark mb-1">Dinas Lingkungan Hidup</h4>
                <p class="text-muted small text-uppercase fw-semibold" style="letter-spacing: 1px;">Kabupaten Majalengka</p>
                <hr class="w-25 mx-auto text-success my-3" style="height: 2px;">
                <h5 class="fw-bold text-success mt-3">Formulir Permohonan Penyuluhan</h5>
                <p class="text-muted small">Edukasi dan Penyuluhan Lingkungan Hidup. Silakan lengkapi data di bawah ini.</p>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4" role="alert">
                    <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger rounded-3 mb-4">
                    <ul class="mb-0 small">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('client.penyuluhan.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <!-- 1. DATA PEMOHON & INSTANSI -->
                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3"><i class="fa-solid fa-user me-2 text-success"></i>1. Data Pemohon &amp; Instansi</h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">NAMA PEMOHON</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                        <input type="text" name="nama_pemohon" class="form-control" placeholder="Masukkan nama pemohon..." value="{{ old('nama_pemohon') }}" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">NAMA INSTANSI</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-building"></i></span>
                        <input type="text" name="nama_instansi" class="form-control" placeholder="Sekolah / kantor / komunitas..." value="{{ old('nama_instansi') }}" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">ALAMAT</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-location-dot"></i></span>
                        <textarea name="alamat" rows="2" class="form-control" placeholder="Alamat lengkap instansi..." required>{{ old('alamat') }}</textarea>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">NO. HP / WHATSAPP</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-brands fa-whatsapp"></i></span>
                        <input type="number" name="no_hp" class="form-control" placeholder="Contoh: 08123456789" value="{{ old('no_hp') }}" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">EMAIL</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-brands fa-email"></i></span>
                        <input type="email" name="email" class="form-control" placeholder="Contoh: example@gmail.com" value="{{ old('email') }}" required autocomplete="email">
                    </div>
                </div>

                <!-- 2. DETAIL KEGIATAN -->
                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3 mt-4"><i class="fa-solid fa-calendar-check me-2 text-success"></i>2. Detail Kegiatan</h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">TUJUAN &amp; TEMA</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-bullseye"></i></span>
                        <textarea name="tujuan_tema" rows="2" class="form-control" placeholder="Contoh: Pengelolaan sampah rumah tangga" required>{{ old('tujuan_tema') }}</textarea>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label class="form-label small fw-semibold text-secondary">LOKASI KEGIATAN</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-map-pin"></i></span>
                            <input type="text" name="lokasi_kegiatan" class="form-control" placeholder="Tempat pelaksanaan" value="{{ old('lokasi_kegiatan') }}" required>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label small fw-semibold text-secondary">JUMLAH PESERTA</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-users"></i></span>
                            <input type="number" name="jumlah_peserta" min="1" class="form-control" placeholder="Orang" value="{{ old('jumlah_peserta') }}" required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-7 mb-3">
                        <label class="form-label small fw-semibold text-secondary">USULAN TANGGAL</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-calendar-days"></i></span>
                            <input type="date" name="tanggal_usulan" class="form-control" min="{{ now()->format('Y-m-d') }}" value="{{ old('tanggal_usulan') }}" required>
                        </div>
                    </div>
                    <div class="col-md-5 mb-3">
                        <label class="form-label small fw-semibold text-secondary">JAM (WIB)</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-clock"></i></span>
                            <input type="time" name="jam_usulan" class="form-control" value="{{ old('jam_usulan') }}" required>
                        </div>
                    </div>
                </div>

                <!-- LAMPIRAN -->
                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3 mt-4"><i class="fa-solid fa-file-pdf me-2 text-success"></i>Lampiran</h6>

                <div class="mb-4">
                    <label class="form-label small fw-semibold text-secondary">SURAT PERMOHONAN RESMI</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-arrow-up"></i></span>
                        <input type="file" name="file_surat_permohonan" class="form-control" accept=".pdf" required>
                    </div>
                    <div class="form-text text-muted" style="font-size: 0.75rem;">Format PDF, ber-kop instansi &amp; ditandatangani pimpinan (Maks. 5MB).</div>
                </div>

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-success btn-success-custom text-white shadow-sm">
                        Kirim Permohonan Penyuluhan <i class="fa-solid fa-arrow-right ms-2"></i>
                    </button>
                </div>

                <div class="text-center mt-4">
                    <small class="text-muted" style="font-size: 0.75rem;">&copy; 2026 Dinas Lingkungan Hidup Kab. Majalengka</small>
                </div>
            </form>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
