<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Penerbitan Surat Kelayakan Operasional (SLO) Pemenuhan Baku mutu Emisi- Dinas Lingkungan Hidup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/adiwiyata.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
</head>
<body>
@php
    $d = $draft ?? null;
    $v = fn ($k) => old($k, $d?->$k);
    $ada = fn ($f) => (bool) ($d?->$f);
@endphp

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
                <h5 class="fw-bold text-success mt-3">Formulir Penerbitan Surat Kelayakan Operasional (SLO) Pemenuhan Baku mutu Emisi</h5>
                <p class="text-muted small">Lengkapi data dan unggah berkas persyaratan. Bila belum lengkap, Anda dapat menyimpan draf dan melanjutkannya nanti.</p>
            </div>

            @if($d)
                <div class="alert alert-info rounded-3 small"><i class="fa-solid fa-pen-to-square me-1"></i> Anda sedang melanjutkan <strong>draf</strong> permohonan. Simpan tautan halaman ini untuk kembali lagi.</div>
            @endif

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4" role="alert">
                    <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                    @if(session('draft_link'))
                        <div class="input-group input-group-sm mt-2">
                            <input type="text" id="draftLink" class="form-control" value="{{ session('draft_link') }}" readonly>
                            <button type="button" class="btn btn-success" id="btnSalin">Salin tautan</button>
                        </div>
                        <div class="small mt-1">Siapa pun yang memiliki tautan ini dapat membuka draf Anda. Jangan dibagikan.</div>
                    @endif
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

            <form action="{{ route('client.slo-baku-emisi.store') }}" method="POST" enctype="multipart/form-data" id="formEmisi">
                @csrf
                @if($d)
                    <input type="hidden" name="draft_token" value="{{ $d->draft_token }}">
                @endif

                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3 mt-4"><i class="fa-solid fa-user me-2 text-success"></i>1. Identitas Pemohon &amp; Legalitas</h6>

                <div class="mb-3 ">
                    <label class="form-label small fw-semibold text-secondary">NAMA LENGKAP PENANGGUNG JAWAB (SESUAI KTP)</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                        <input type="text" name="nama_penanggung_jawab" class="form-control" placeholder="Nama sesuai KTP" value="{{ $v('nama_penanggung_jawab') }}" required>
                    </div>
                </div>
                <div class="mb-3 ">
                    <label class="form-label small fw-semibold text-secondary">NOMOR KTP</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-id-card"></i></span>
                        <input type="text" name="nik" class="form-control" placeholder="16 digit" value="{{ $v('nik') }}" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" title="16 digit angka" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6"><div class="mb-3 ">
                    <label class="form-label small fw-semibold text-secondary">EMAIL</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                        <input type="email" name="email" class="form-control" placeholder="example@email.com" value="{{ $v('email') }}" required>
                    </div>
                </div></div>
                    <div class="col-md-6"><div class="mb-3 ">
                    <label class="form-label small fw-semibold text-secondary">NO. HP / WHATSAPP</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-phone"></i></span>
                        <input type="text" name="no_hp" class="form-control" placeholder="Contoh: 08123456789" value="{{ $v('no_hp') }}" inputmode="numeric" pattern="[0-9]{8,15}" title="8-15 digit angka" required>
                    </div>
                </div></div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">ALAMAT SESUAI KTP</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-house"></i></span>
                        <textarea name="alamat_ktp" rows="2" class="form-control" placeholder="Alamat lengkap sesuai KTP..." required>{{ $v('alamat_ktp') }}</textarea>
                    </div>
                </div>
                <div class="mb-3 ">
                    <label class="form-label small fw-semibold text-secondary">NAMA BADAN USAHA / PERUSAHAAN (SESUAI AKTA)</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-building"></i></span>
                        <input type="text" name="nama_badan_usaha" class="form-control" placeholder="Nama badan usaha sesuai akta" value="{{ $v('nama_badan_usaha') }}" required>
                    </div>
                </div>
                <div class="mb-3 ">
                    <label class="form-label small fw-semibold text-secondary">NOMOR INDUK BERUSAHA (NIB)</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-barcode"></i></span>
                        <input type="text" name="nomor_nib" class="form-control" placeholder="13 digit" value="{{ $v('nomor_nib') }}" inputmode="numeric" pattern="[0-9]{13}" maxlength="13" title="13 digit angka" required>
                    </div>
                </div>

                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3 mt-4"><i class="fa-solid fa-map-location-dot me-2 text-success"></i>2. Informasi Lahan &amp; Lokasi</h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">STATUS PENGUASAAN LAHAN</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-signature"></i></span>
                        <select name="status_lahan" class="form-select" required>
                            <option value="">-- Pilih --</option>
                            <option value="Milik Sendiri" {{ $v('status_lahan') === 'Milik Sendiri' ? 'selected' : '' }}>Milik Sendiri</option>
                            <option value="Sewa" {{ $v('status_lahan') === 'Sewa' ? 'selected' : '' }}>Sewa</option>
                            <option value="Hak Pakai" {{ $v('status_lahan') === 'Hak Pakai' ? 'selected' : '' }}>Hak Pakai</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">ALAMAT LENGKAP TEMPAT USAHA</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-location-dot"></i></span>
                        <textarea name="alamat_lokasi" rows="2" class="form-control" placeholder="Alamat lengkap (jalan, desa/kelurahan, kecamatan)..." required>{{ $v('alamat_lokasi') }}</textarea>
                    </div>
                </div>

                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3 mt-4"><i class="fa-solid fa-layer-group me-2 text-success"></i>3. Penapisan / Skala Dampak</h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">JENIS DOKUMEN LINGKUNGAN UTAMA</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-shield"></i></span>
                        <select name="jenis_dokumen_lingkungan" id="jenisLingkungan" class="form-select" required>
                            <option value="">-- Pilih --</option>
                            <option value="AMDAL" {{ $v('jenis_dokumen_lingkungan') === 'AMDAL' ? 'selected' : '' }}>AMDAL</option>
                            <option value="UKL-UPL" {{ $v('jenis_dokumen_lingkungan') === 'UKL-UPL' ? 'selected' : '' }}>UKL-UPL</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">JENIS DOKUMEN TEKNIS slo</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-clipboard-list"></i></span>
                        <select name="jenis_dokumen_teknis" id="jenisTeknis" class="form-select" data-selected="{{ $v('jenis_dokumen_teknis') }}" required>
                            <option value="">-- Pilih jenis dokumen lingkungan dahulu --</option>
                        </select>
                    </div>
                    <div class="form-text text-muted" style="font-size:0.75rem;">AMDAL otomatis <strong>Kajian Teknis</strong>; UKL-UPL otomatis <strong>Standar Teknis</strong>.</div>
                </div>

                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3 mt-4"><i class="fa-solid fa-paperclip me-2 text-success"></i>4. Unggah Berkas</h6>

                <div class="alert alert-light border small py-2"><i class="fa-solid fa-circle-info me-1 text-success"></i> Semua berkas berformat <strong>PDF</strong>, maksimal 5 MB per berkas (Kajian/Standar Teknis maksimal 10 MB).</div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">SURAT PERMOHONAN RESMI</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-envelope-open-text"></i></span>
                        <input type="file" name="file_surat_permohonan" class="form-control" accept=".pdf,application/pdf" @if(! $ada('file_surat_permohonan')) required @endif>
                    </div>
                    @if($ada('file_surat_permohonan'))
                        <div class="form-text text-success" style="font-size:0.75rem;"><i class="fa-solid fa-circle-check me-1"></i>Berkas sudah tersimpan di draf. Unggah lagi hanya bila ingin menggantinya.</div>
                    @endif
                    <div class="form-text text-muted" style="font-size:0.75rem;">PDF yang sudah ditandatangani dan dicap basah / e-meterai.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">IDENTITAS PEMOHON (KTP PENANGGUNG JAWAB)</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-id-card"></i></span>
                        <input type="file" name="file_ktp" class="form-control" accept=".pdf,application/pdf" @if(! $ada('file_ktp')) required @endif>
                    </div>
                    @if($ada('file_ktp'))
                        <div class="form-text text-success" style="font-size:0.75rem;"><i class="fa-solid fa-circle-check me-1"></i>Berkas sudah tersimpan di draf. Unggah lagi hanya bila ingin menggantinya.</div>
                    @endif
                    <div class="form-text text-muted" style="font-size:0.75rem;">Scan KTP penanggung jawab dalam format PDF.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">LEGALITAS BADAN USAHA</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-contract"></i></span>
                        <input type="file" name="file_legalitas" class="form-control" accept=".pdf,application/pdf" @if(! $ada('file_legalitas')) required @endif>
                    </div>
                    @if($ada('file_legalitas'))
                        <div class="form-text text-success" style="font-size:0.75rem;"><i class="fa-solid fa-circle-check me-1"></i>Berkas sudah tersimpan di draf. Unggah lagi hanya bila ingin menggantinya.</div>
                    @endif
                    <div class="form-text text-muted" style="font-size:0.75rem;">Satu bundel PDF: Akta Pendirian, Akta Perubahan, dan SK Kemenkumham.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">NIB (NOMOR INDUK BERUSAHA)</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-lines"></i></span>
                        <input type="file" name="file_nib" class="form-control" accept=".pdf,application/pdf" @if(! $ada('file_nib')) required @endif>
                    </div>
                    @if($ada('file_nib'))
                        <div class="form-text text-success" style="font-size:0.75rem;"><i class="fa-solid fa-circle-check me-1"></i>Berkas sudah tersimpan di draf. Unggah lagi hanya bila ingin menggantinya.</div>
                    @endif
                    <div class="form-text text-muted" style="font-size:0.75rem;">File PDF asli hasil unduhan dari OSS.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">BUKTI PENGUASAAN LAHAN</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-map"></i></span>
                        <input type="file" name="file_bukti_lahan" class="form-control" accept=".pdf,application/pdf" @if(! $ada('file_bukti_lahan')) required @endif>
                    </div>
                    @if($ada('file_bukti_lahan'))
                        <div class="form-text text-success" style="font-size:0.75rem;"><i class="fa-solid fa-circle-check me-1"></i>Berkas sudah tersimpan di draf. Unggah lagi hanya bila ingin menggantinya.</div>
                    @endif
                    <div class="form-text text-muted" style="font-size:0.75rem;">Scan sertifikat tanah atau surat perjanjian sewa.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">DOKUMEN / SURAT PERNYATAAN INTEGRASI</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-circle-check"></i></span>
                        <input type="file" name="file_dokumen_integrasi" class="form-control" accept=".pdf,application/pdf" @if(! $ada('file_dokumen_integrasi')) required @endif>
                    </div>
                    @if($ada('file_dokumen_integrasi'))
                        <div class="form-text text-success" style="font-size:0.75rem;"><i class="fa-solid fa-circle-check me-1"></i>Berkas sudah tersimpan di draf. Unggah lagi hanya bila ingin menggantinya.</div>
                    @endif
                    <div class="form-text text-muted" style="font-size:0.75rem;">PDF komitmen integrasi ke dalam Persetujuan Lingkungan.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">DOKUMEN KAJIAN / STANDAR TEKNIS slo</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-file-pdf"></i></span>
                        <input type="file" name="file_dokumen_teknis" class="form-control" accept=".pdf,application/pdf" @if(! $ada('file_dokumen_teknis')) required @endif>
                    </div>
                    @if($ada('file_dokumen_teknis'))
                        <div class="form-text text-success" style="font-size:0.75rem;"><i class="fa-solid fa-circle-check me-1"></i>Berkas sudah tersimpan di draf. Unggah lagi hanya bila ingin menggantinya.</div>
                    @endif
                    <div class="form-text text-muted" style="font-size:0.75rem;">PDF draf teknis lengkap beserta gambar teknis desain cerobong (maks. 10 MB).</div>
                </div>

                <!-- 5. PERNYATAAN KEABSAHAN DATA -->
                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3 mt-4"><i class="fa-solid fa-scale-balanced me-2 text-success"></i>5. Pernyataan Keabsahan Data</h6>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="setuju" id="setuju" value="1" required>
                    <label class="form-check-label small" for="setuju">
                        Saya menyatakan bahwa semua data yang diinput dan dokumen yang diunggah adalah benar, sah, dan dapat dipertanggungjawabkan secara hukum.
                    </label>
                </div>

                <!-- 6. TOMBOL AKSI -->
                <div class="row g-2">
                    <div class="col-md-5 d-grid">
                        <button type="submit" name="aksi" value="draf" formnovalidate class="btn btn-outline-success py-2" style="border-radius:0.75rem;">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Draf
                        </button>
                    </div>
                    <div class="col-md-7 d-grid">
                        <button type="submit" name="aksi" value="kirim" id="btnKirim" class="btn btn-success btn-success-custom text-white shadow-sm">
                            Kirim Permohonan <i class="fa-solid fa-arrow-right ms-2"></i>
                        </button>
                    </div>
                </div>
                <div class="form-text text-center mt-2" style="font-size:0.75rem;">Setelah dikirim, formulir terkunci dan berkas diperiksa verifikator DLH.</div>

                <div class="text-center mt-4">
                    <small class="text-muted" style="font-size: 0.75rem;">&copy; 2026 Dinas Lingkungan Hidup Kab. Majalengka</small>
                </div>
            </form>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    <script>
    (function () {
        // ---- Dokumen teknis slo terkunci mengikuti dokumen lingkungan ----
        var aturan = { 'AMDAL': 'Kajian Teknis', 'UKL-UPL': 'Standar Teknis' };
        var jl = document.getElementById('jenisLingkungan');
        var jt = document.getElementById('jenisTeknis');

        function syncTeknis() {
            var boleh = aturan[jl.value];
            jt.innerHTML = '';
            if (boleh) {
                jt.add(new Option(boleh, boleh, true, true));
            } else {
                jt.add(new Option('-- Pilih jenis dokumen lingkungan dahulu --', ''));
            }
        }
        jl.addEventListener('change', syncTeknis);
        syncTeknis();

        // ---- Peta koordinat ----
        var lat = document.getElementById('lat');
        var lng = document.getElementById('lng');
        var pusat = [-6.836, 108.227]; // Majalengka
        var awal = parseFloat(lat.value) && parseFloat(lng.value) ? [parseFloat(lat.value), parseFloat(lng.value)] : null;

        L.Icon.Default.imagePath = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/';
        var peta = L.map('peta').setView(awal || pusat, awal ? 15 : 11);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(peta);

        var penanda = null;
        function taruh(la, lo, geser) {
            var p = [la, lo];
            if (!penanda) {
                penanda = L.marker(p, { draggable: true }).addTo(peta);
                penanda.on('dragend', function () {
                    var q = penanda.getLatLng();
                    isi(q.lat, q.lng);
                });
            } else {
                penanda.setLatLng(p);
            }
            if (geser) { peta.setView(p, Math.max(peta.getZoom(), 15)); }
        }
        function isi(la, lo) {
            lat.value = la.toFixed(6);
            lng.value = lo.toFixed(6);
        }
        function dariInput() {
            var la = parseFloat(lat.value.replace(',', '.'));
            var lo = parseFloat(lng.value.replace(',', '.'));
            if (!isNaN(la) && !isNaN(lo) && Math.abs(la) <= 90 && Math.abs(lo) <= 180) { taruh(la, lo, true); }
        }

        if (awal) { taruh(awal[0], awal[1], false); }
        peta.on('click', function (e) { isi(e.latlng.lat, e.latlng.lng); taruh(e.latlng.lat, e.latlng.lng, false); });
        lat.addEventListener('change', dariInput);
        lng.addEventListener('change', dariInput);

        document.getElementById('btnLokasi').addEventListener('click', function () {
            if (!navigator.geolocation) { alert('Peramban Anda tidak mendukung geolokasi.'); return; }
            navigator.geolocation.getCurrentPosition(function (pos) {
                isi(pos.coords.latitude, pos.coords.longitude);
                taruh(pos.coords.latitude, pos.coords.longitude, true);
            }, function () { alert('Lokasi tidak dapat diambil. Klik pada peta atau isi koordinat manual.'); });
        });

        // ---- Tombol Kirim aktif hanya setelah pernyataan dicentang ----
        var cek = document.getElementById('setuju');
        var kirim = document.getElementById('btnKirim');
        function syncKirim() { kirim.disabled = !cek.checked; }
        cek.addEventListener('change', syncKirim);
        syncKirim();

        // ---- Salin tautan draf ----
        var salin = document.getElementById('btnSalin');
        if (salin) {
            salin.addEventListener('click', function () {
                var el = document.getElementById('draftLink');
                el.select();
                (navigator.clipboard ? navigator.clipboard.writeText(el.value) : Promise.resolve(document.execCommand('copy')))
                    .then(function () { salin.textContent = 'Tersalin'; });
            });
        }
    })();
    </script>
</body>
</html>
