<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permohonan Pemangkasan/Penebangan Pohon - Dinas Lingkungan Hidup</title>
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
                <h5 class="fw-bold text-success mt-3">Formulir Permohonan Pemangkasan/Penebangan Pohon</h5>
                <p class="text-muted small">Silakan lengkapi data pohon dan unggah dokumen pendukung di bawah ini.</p>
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

            <form action="{{ route('client.penebangan.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <!-- 1. DATA PEMOHON -->
                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3"><i class="fa-solid fa-user me-2 text-success"></i>1. Data Pemohon</h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">NAMA PEMOHON</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                        <input type="text" name="nama_pemohon" class="form-control" placeholder="Masukkan nama pemohon..." value="{{ old('nama_pemohon') }}" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold text-secondary">NO. HP / WHATSAPP</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-brands fa-whatsapp"></i></span>
                            <input type="number" name="no_hp" class="form-control" placeholder="Contoh: 08123456789" value="{{ old('no_hp') }}" required>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold text-secondary">EMAIL</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                            <input type="email" name="email" class="form-control" placeholder="example@email.com" value="{{ old('email') }}" required>
                        </div>
                    </div>
                </div>

                <!-- 2. DETAIL POHON -->
                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3 mt-4"><i class="fa-solid fa-tree me-2 text-success"></i>2. Detail Pohon</h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">LOKASI POHON</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-location-dot"></i></span>
                        <textarea name="lokasi_pohon" rows="2" class="form-control" placeholder="Alamat lengkap / patokan lokasi pohon..." required>{{ old('lokasi_pohon') }}</textarea>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label class="form-label small fw-semibold text-secondary">JENIS POHON</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-leaf"></i></span>
                            <input type="text" name="jenis_pohon" class="form-control" placeholder="Contoh: Trembesi, Mahoni, Randu" value="{{ old('jenis_pohon') }}" required>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label small fw-semibold text-secondary">JUMLAH POHON</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-hashtag"></i></span>
                            <input type="number" name="jumlah_pohon" min="1" class="form-control" placeholder="Batang" value="{{ old('jumlah_pohon') }}" required>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">ALASAN PENEBANGAN / PEMANGKASAN</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-circle-question"></i></span>
                        <textarea name="alasan_penebangan" rows="2" maxlength="255" class="form-control" placeholder="Contoh: Pohon lapuk dan membahayakan rumah warga" required>{{ old('alasan_penebangan') }}</textarea>
                    </div>
                </div>

                <!-- 3. USULAN WAKTU -->
                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3 mt-4"><i class="fa-solid fa-calendar-check me-2 text-success"></i>3. Usulan Waktu Pelaksanaan</h6>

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

                <!-- 4. LAMPIRAN -->
                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3 mt-4"><i class="fa-solid fa-paperclip me-2 text-success"></i>4. Lampiran</h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">FOTO KTP</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-person"></i></span>
                        <input type="file" name="foto_ktp" class="form-control" accept=".jpg,.jpeg,.png" required>
                    </div>
                    <div class="form-text text-muted" style="font-size: 0.75rem;">Format JPG/PNG, tampak jelas kondisi pohon (Maks. 2MB).</div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">FOTO KONDISI POHON</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-image"></i></span>
                        <input type="file" name="foto_kondisi_pohon" class="form-control" accept=".jpg,.jpeg,.png" required>
                    </div>
                    <div class="form-text text-muted" style="font-size: 0.75rem;">Format JPG/PNG, tampak jelas kondisi pohon (Maks. 2MB).</div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">DENAH LOKASI POHON</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-map-location-dot"></i></span>
                        <input type="file" name="denah_lokasi_pohon" class="form-control" accept=".jpg,.jpeg,.png" required>
                    </div>
                    <div class="form-text text-muted" style="font-size: 0.75rem;">Format JPG/PNG, berupa sketsa atau tangkapan layar peta (Maks. 2MB).</div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold text-secondary">SURAT PERMOHONAN RESMI</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-arrow-up"></i></span>
                        <input type="file" name="file_surat_permohonan" class="form-control" accept=".pdf" required>
                    </div>
                    <div class="form-text text-muted" style="font-size: 0.75rem;">Format PDF, ditandatangani pemohon (Maks. 5MB).</div>
                </div>

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-success btn-success-custom text-white shadow-sm">
                        Kirim Permohonan <i class="fa-solid fa-arrow-right ms-2"></i>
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
