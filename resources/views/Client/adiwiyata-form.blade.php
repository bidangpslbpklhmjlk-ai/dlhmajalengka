<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Adiwiyata - Dinas Lingkungan Hidup</title>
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
                <p class="text-muted small text-uppercase tracking-wider fw-semibold" style="letter-spacing: 1px;">Kabupaten Majalengka</p>
                <hr class="w-25 mx-auto text-success my-3" style="height: 2px;">
                <h5 class="fw-bold text-success mt-3">Formulir Pendaftaran Adiwiyata</h5>
                <p class="text-muted small">Silakan lengkapi data sekolah dan unggah dokumen persyaratan di bawah ini.</p>
            </div>

            <!-- Notifikasi Sukses -->
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4" role="alert">
                    <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <!-- Notifikasi Error -->
            @if ($errors->any())
                <div class="alert alert-danger rounded-3 mb-4">
                    <ul class="mb-0 small">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif 

            <form action="{{ route('client.adiwiyata.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <!-- 1. DATA SEKOLAH -->
                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3"><i class="fa-solid fa-school me-2 text-success"></i>1. Data Sekolah</h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">NAMA SEKOLAH</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-school-flag"></i></span>
                        <input type="text" name="nama_sekolah" class="form-control" placeholder="Masukkan nama sekolah..." value="{{ old('nama_sekolah') }}" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold text-secondary">NPSN</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-id-card"></i></span>
                            <input type="number" name="npsn" class="form-control" placeholder="8 Digit NPSN" value="{{ old('npsn') }}" required>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold text-secondary">JENJANG SEKOLAH</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-layer-group"></i></span>
                            <select name="jenjang" class="form-select" required>
                                <option value="SD/MI" {{ old('jenjang') == 'SD/MI' ? 'selected' : '' }}>SD / MI</option>
                                <option value="SMP/MTs" {{ old('jenjang') == 'SMP/MTs' ? 'selected' : '' }}>SMP / MTs</option>
                                <option value="SMA/SMK/MA" {{ old('jenjang') == 'SMA/SMK/MA' ? 'selected' : '' }}>SMA / SMK / MA</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label small fw-semibold text-secondary">KECAMATAN</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-location-dot"></i></span>
                            <input type="text" name="kecamatan" class="form-control" placeholder="Nama kecamatan" value="{{ old('kecamatan') }}" required>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label small fw-semibold text-secondary">EMAIL PIC</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                            <input type="email" name="email" class="form-control" placeholder="example@email.com" value="{{ old('email') }}" required autocomplete="email">
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label small fw-semibold text-secondary">WHATSAPP PIC</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-brands fa-whatsapp"></i></span>
                            <input type="number" name="kontak_pic" class="form-control" placeholder="Contoh: 08123456789" value="{{ old('kontak_pic') }}" required>
                        </div>
                    </div>
                </div>

                <!-- 2. UPLOAD DOKUMEN -->
                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3 mt-4"><i class="fa-solid fa-file-pdf me-2 text-success"></i>2. Upload Dokumen Persyaratan (PDF)</h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">SURAT USULAN / KESEDIAAN SEKOLAH</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-arrow-up"></i></span>
                        <input type="file" name="file_surat_usulan" class="form-control" accept=".pdf" required>
                    </div>
                    <div class="form-text text-muted" style="font-size: 0.75rem;">Format PDF, ber-kop sekolah & ditandatangani Kepala Sekolah (Maks. 5MB).</div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold text-secondary">SK TIM ADIWIYATA SEKOLAH</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-arrow-up"></i></span>
                        <input type="file" name="file_sk_tim" class="form-control" accept=".pdf" required>
                    </div>
                    <div class="form-text text-muted" style="font-size: 0.75rem;">Format PDF, surat keputusan pembentukan tim internal (Maks. 5MB).</div>
                </div>

                <!-- TOMBOL KIRIM -->
                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-success btn-success-custom text-white shadow-sm">
                        Kirim Permohonan Adiwiyata <i class="fa-solid fa-arrow-right ms-2"></i>
                    </button>
                </div>

                <!-- Footer copyright kecil di dalam kartu -->
                <div class="text-center mt-4">
                    <small class="text-muted" style="font-size: 0.75rem;">&copy; 2026 Dinas Lingkungan Hidup Kab. Majalengka</small>
                </div>
            </form>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>