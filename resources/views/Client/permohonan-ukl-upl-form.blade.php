<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permohonan Pemeriksaan UKL-UPL - Dinas Lingkungan Hidup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/adiwiyata.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
                <h5 class="fw-bold text-success mt-3">Formulir Permohonan Pemeriksaan UKL-UPL</h5>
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

            <form action="{{ route('client.permohonan-ukl-upl.store') }}" method="POST" enctype="multipart/form-data" id="formUklUpl">
                @csrf
                @if($d)
                    <input type="hidden" name="draft_token" value="{{ $d->draft_token }}">
                @endif

                <!-- DATA PEMOHON -->
                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3"><i class="fa-solid fa-user me-2 text-success"></i>Data Pemohon dan Kegiatan</h6>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">NAMA PEMOHON/PELAKU USAHA</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                        <input type="text" name="nama_penanggung_jawab" class="form-control" placeholder="Nama penanggung jawab usaha/kegiatan" value="{{ $v('nama_penanggung_jawab') }}" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold text-secondary">NO. HP / WHATSAPP</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-brands fa-whatsapp"></i></span>
                            <input type="text" name="no_hp" inputmode="numeric" pattern="[0-9]{8,15}" maxlength="15" class="form-control" placeholder="Contoh: 08123456789" value="{{ $v('no_hp') }}" required>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold text-secondary">EMAIL</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                            <input type="email" name="email" class="form-control" placeholder="example@email.com" value="{{ $v('email') }}" required>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">NAMA RENCANA USAHA / KEGIATAN</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-building"></i></span>
                        <input type="text" name="nama_kegiatan" class="form-control" placeholder="Nama rencana usaha dan/atau kegiatan" value="{{ $v('nama_kegiatan') }}" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">LOKASI RENCANA USAHA / KEGIATAN</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-location-dot"></i></span>
                        <textarea name="alamat_lokasi" rows="2" class="form-control" placeholder="Alamat lengkap lokasi (jalan, desa/kelurahan, kecamatan)" required>{{ $v('alamat_lokasi') }}</textarea>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold text-secondary">NOMOR INDUK BERUSAHA (NIB, 13 DIGIT)</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-hashtag"></i></span>
                        <input type="text" name="nomor_nib" inputmode="numeric" pattern="[0-9]{13}" maxlength="13" class="form-control" placeholder="13 digit angka" value="{{ $v('nomor_nib') }}" required>
                    </div>
                </div>

                <div class="alert alert-light border small py-2">
                    <i class="fa-solid fa-circle-info me-1 text-success"></i>
                    Semua berkas berformat <strong>PDF</strong>, maksimal 5 MB per berkas (Siteplan, Peta, dan Draft UKL-UPL maksimal 10 MB). Pada <strong>Data dan Informasi Lain</strong> (bagian 7), Anda dapat memilih <strong>beberapa PDF sekaligus</strong> dalam satu kolom (maksimal 20 berkas).
                    Berkas bertanda <span class="badge text-bg-secondary badge-opsional">OPSIONAL</span> hanya diunggah bila berlaku bagi kegiatan Anda.
                </div>

                <!-- PERSYARATAN 1 - 8 -->
                @foreach(\App\Models\PermohonanUklUpl::SEKSI as $no => $judul)
                    <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3 mt-4">
                        <i class="fa-solid fa-file-pdf me-2 text-success"></i>{{ $no }}. {{ $judul }}
                    </h6>

                    @if((string) $no === '8')
                        <div class="alert alert-light border small py-2">
                            Pastikan draft dokumen memuat bagian berikut (sesuai pedoman pengisian formulir):
                            <ol type="a" class="mb-0 mt-1">
                                <li>Identitas penanggung jawab</li>
                                <li>Deskripsi rencana usaha dan/atau kegiatan (nama, lokasi, skala/besaran, kesesuaian lokasi, penjelasan persetujuan teknis, komponen kegiatan yang dapat menimbulkan dampak)</li>
                                <li>Dampak lingkungan hidup yang ditimbulkan dan upaya pengelolaan (tabel/matriks: dampak, standar pengelolaan, standar pemantauan, institusi pengelola dan pemantau)</li>
                                <li>Surat pernyataan</li>
                                <li>Daftar pustaka</li>
                                <li>Lampiran</li>
                            </ol>
                        </div>
                    @endif

                    @foreach(\App\Models\PermohonanUklUpl::BERKAS as $kode => $b)
                        @continue($b['no'] !== (string) $no)

                        @if(! empty($b['multiple']))
                            <div class="alert alert-light border small py-2">
                                <strong>Unggah dokumen berikut pada kolom di bawah</strong>. Yang bertanda <span class="badge text-bg-danger badge-opsional">WAJIB</span> harus ada, lainnya sertakan bila berlaku bagi kegiatan Anda:
                                <ul class="mb-1 mt-1">
                                    @foreach(\App\Models\PermohonanUklUpl::DAFTAR_PENDUKUNG as $item)
                                        <li>{{ $item['label'] }} @if(! empty($item['wajib']))<span class="badge text-bg-danger badge-opsional">WAJIB</span>@endif @if($item['kondisi'])<span class="text-muted">({{ $item['kondisi'] }})</span>@endif</li>
                                    @endforeach
                                </ul>
                                <span class="text-muted">Cara: klik <em>Pilih berkas</em>, lalu pilih beberapa PDF sekaligus (tahan <kbd>Ctrl</kbd> di komputer, atau sentuh beberapa berkas di HP). Beri nama yang jelas, contoh: <code>KTP.pdf</code>, <code>NIB.pdf</code>, <code>Sertifikat-Tanah.pdf</code>.</span>
                            </div>
                        @endif

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary text-uppercase">
                                {{ $b['label'] }}
                                @unless($b['wajib'])
                                    <span class="badge text-bg-secondary badge-opsional ms-1">OPSIONAL</span>
                                @endunless
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-file-arrow-up"></i></span>
                                <input type="file" name="{{ $b['field'] }}{{ ! empty($b['multiple']) ? '[]' : '' }}" class="form-control" accept=".pdf,application/pdf" @if(! empty($b['multiple'])) multiple @endif @if($b['wajib'] && ! $ada($b['field'])) required @endif>
                            </div>
                            @if($ada($b['field']))
                                @if(! empty($b['multiple']))
                                    <div class="form-text text-success" style="font-size:0.75rem;">
                                        <i class="fa-solid fa-circle-check me-1"></i>{{ count($d->{$b['field']}) }} berkas sudah tersimpan di draf:
                                        {{ collect($d->{$b['field']})->pluck('nama')->implode(', ') }}.
                                        Memilih berkas lagi akan <strong>mengganti seluruh</strong> berkas yang tersimpan.
                                    </div>
                                @else
                                    <div class="form-text text-success" style="font-size:0.75rem;"><i class="fa-solid fa-circle-check me-1"></i>Berkas sudah tersimpan di draf. Unggah lagi hanya bila ingin menggantinya.</div>
                                @endif
                            @endif
                            @if($b['hint'])
                                <div class="form-text text-muted" style="font-size:0.75rem;">{{ $b['hint'] }}</div>
                            @endif
                        </div>
                    @endforeach
                @endforeach

                <!-- PERNYATAAN KEABSAHAN DATA -->
                <h6 class="text-uppercase text-secondary fw-bold fs-7 mb-3 mt-4"><i class="fa-solid fa-scale-balanced me-2 text-success"></i>Pernyataan Keabsahan Data</h6>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="setuju" id="setuju" value="1" required>
                    <label class="form-check-label small" for="setuju">
                        Saya menyatakan bahwa semua data yang diinput dan dokumen yang diunggah adalah benar, sah, dan dapat dipertanggungjawabkan secara hukum.
                    </label>
                </div>

                <!-- TOMBOL AKSI -->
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
    <script>
    (function () {
        // Tombol Kirim aktif hanya setelah pernyataan dicentang
        var cek = document.getElementById('setuju');
        var kirim = document.getElementById('btnKirim');
        function syncKirim() { kirim.disabled = !cek.checked; }
        cek.addEventListener('change', syncKirim);
        syncKirim();

        // Salin tautan draf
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
