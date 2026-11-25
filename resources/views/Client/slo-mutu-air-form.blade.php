<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permohonan SLO IPAL - Dinas Lingkungan Hidup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/adiwiyata.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container d-flex justify-content-center align-items-center">
        <div class="card form-card p-4 p-md-5">

            <div class="text-center mb-4">
                <div class="logo-icon">
                    <img src="{{ asset('assets/img/logo-dlh-1.png') }}">
                </div>
                <h4 class="fw-bold text-dark mb-1">Dinas Lingkungan Hidup</h4>
                <p class="text-muted small text-uppercase fw-semibold" style="letter-spacing: 1px;">Kabupaten Majalengka</p>
                <hr class="w-25 mx-auto text-success my-3" style="height: 2px;">
                <h5 class="fw-bold text-success mt-3">Formulir Permohonan Surat Kelayakan Operasional (SLO) Pemenuhan Baku Mutu Air</h5>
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

            <form action="{{ route('client.slo-mutu-air.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3"><i class="fa-solid fa-user me-2 text-success"></i>Data Pemohon</h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">NAMA PEMOHON</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                        <input type="text" name="nama_pemohon" class="form-control" placeholder="Nama lengkap pemohon" value="{{ old('nama_pemohon') }}" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">NAMA INSTANSI/USAHA</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                        <input type="text" name="nama_usaha_instansi" class="form-control" placeholder="Nama Usaha/Instansi" value="{{ old('nama_pemohon') }}" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold text-secondary">EMAIL</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                            <input type="email" name="email" class="form-control" placeholder="example@email.com" value="{{ old('email') }}" required>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold text-secondary">NO. HP / WHATSAPP</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-phone"></i></span>
                            <input type="text" name="no_hp" class="form-control" placeholder="Contoh: 08123456789" value="{{ old('no_hp') }}" inputmode="numeric" pattern="[0-9]{8,15}" title="8-15 digit angka" required>
                        </div>
                    </div>
                </div>
                 <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">ALAMAT</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-location-dot"></i></span>
                        <textarea name="alamat" rows="2" class="form-control" placeholder="Alamat lengkap Usaha/instansi..." required>{{ old('alamat') }}</textarea>
                    </div>
                </div>

                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3 mt-4"><i class="fa-solid fa-paperclip me-2 text-success"></i>Unggah Berkas Persyaratan <span class="text-muted fw-normal text-lowercase">(PDF, maks. 10 MB per berkas)</span></h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">PERIZINAN BERUSAHA (NIB)</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-pdf"></i></span>
                        <input type="file" name="file_nib" class="form-control" accept=".pdf,application/pdf" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">PERSETUJUAN LINGKUNGAN</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-pdf"></i></span>
                        <input type="file" name="file_persetujuan_lingkungan" class="form-control" accept=".pdf,application/pdf" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">PERSETUJUAN TEKNIS IPAL</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-pdf"></i></span>
                        <input type="file" name="file_persetujuan_teknis" class="form-control" accept=".pdf,application/pdf" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">HASIL UJI KUALITAS AIR LIMBAH</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-pdf"></i></span>
                        <input type="file" name="file_uji_lab" class="form-control" accept=".pdf,application/pdf" required>
                    </div>
                    <div class="form-text text-muted" style="font-size:0.75rem;">Minimal 2 kali uji laboratorium sebelum penerbitan SLO IPAL. Laboratorium harus terakreditasi. Gabungkan seluruh hasil uji dalam satu file PDF.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">SOP PENGELOLAAN AIR LIMBAH</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-pdf"></i></span>
                        <input type="file" name="file_sop" class="form-control" accept=".pdf,application/pdf" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">SERTIFIKAT REGISTRASI LABORATORIUM LINGKUNGAN</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-pdf"></i></span>
                        <input type="file" name="file_sertifikat_lab" class="form-control" accept=".pdf,application/pdf" required>
                    </div>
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
