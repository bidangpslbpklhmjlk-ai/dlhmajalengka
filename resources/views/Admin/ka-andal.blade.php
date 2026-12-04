<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Permohonan Pemeriksaan KA Andal - Admin DLH</title>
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
            @include('Admin.partials.sidebar', ['active' => 'ka-andal'])

            <!-- MAIN CONTENT -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">

                <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
                    <div>
                        <h1 class="h4 fw-bold text-dark mb-1">Permohonan Pemeriksaan KA Andal</h1>
                        <p class="text-muted small mb-0">Daftar permohonan pemeriksaan Kerangka Acuan (KA) Andal beserta kelengkapan berkasnya.</p>
                    </div>
                    <a href="{{ route('admin.ka-andal.export') }}" class="btn btn-success btn-sm px-3 py-2 rounded-3 shadow-sm">
                        <i class="bi bi-file-earmark-excel me-1"></i> Cetak / Export CSV (Excel)
                    </a>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Search -->
                <div class="card table-card mb-4 p-3">
                    <form action="{{ route('admin.ka-andal.index') }}" method="GET" class="input-group">
                        <input type="text" name="search" class="form-control border-0 bg-light" placeholder="Cari penanggung jawab, nama kegiatan, NIB, lokasi, atau email..." value="{{ request('search') }}">
                        <button class="btn btn-success px-4" type="submit"><i class="bi bi-search me-1"></i> Cari</button>
                        @if(request('search'))
                            <a href="{{ route('admin.ka-andal.index') }}" class="btn btn-outline-secondary">Reset</a>
                        @endif
                    </form>
                </div>

                <!-- TABLE -->
                <div class="card table-card p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col" style="width: 5%;">No</th>
                                    <th scope="col" style="width: 18%;">Penanggung Jawab &amp; Kontak</th>
                                    <th scope="col" style="width: 22%;">Kegiatan &amp; Lokasi</th>
                                    <th scope="col" style="width: 10%;">Tanggal Kirim</th>
                                    <th scope="col" style="width: 33%;">Berkas</th>
                                    <th scope="col" class="text-center" style="width: 5%;">Status</th>
                                    <th scope="col" class="text-center" style="width: 7%;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($data as $index => $item)
                                    @php
                                        $wa = fn($n) => preg_replace('/^0/', '62', preg_replace('/\D/', '', (string) $n));
                                        $diajukan = $item->tanggal_kirim ? \Illuminate\Support\Carbon::parse($item->tanggal_kirim)->timezone('Asia/Jakarta') : null;
                                    @endphp
                                    <tr>
                                        <td>{{ $data->firstItem() + $index }}</td>
                                        <td class="text-nowrap">
                                            <strong class="text-dark d-block">{{ $item->nama_penanggung_jawab }}</strong>
                                            <a href="https://wa.me/{{ $wa($item->no_hp) }}" target="_blank" rel="noopener" class="text-decoration-none text-success fw-bold d-block">
                                                <i class="bi bi-whatsapp me-1"></i>{{ $item->no_hp }}
                                            </a>
                                            <a href="mailto:{{ $item->email }}" class="text-decoration-none text-secondary small d-block">
                                                <i class="bi bi-envelope me-1"></i>{{ $item->email }}
                                            </a>
                                        </td>
                                        <td class="tema-cell">
                                            <strong class="d-block">{{ $item->nama_kegiatan }}</strong>
                                            <small class="text-muted d-block">NIB: {{ $item->nomor_nib }}</small>
                                            @if($item->webgis_url)
                                                <a href="{{ $item->webgis_url }}" target="_blank" rel="noopener noreferrer" class="small text-decoration-none d-block"><i class="bi bi-globe2 me-1"></i>Webgis</a>
                                            @endif
                                            <small class="d-block">{{ \Illuminate\Support\Str::limit($item->alamat_lokasi, 80) }}</small>
                                        </td>
                                        <td class="text-nowrap">
                                            {{ $diajukan ? $diajukan->locale('id')->translatedFormat('d M Y') : '-' }}
                                            @if($diajukan)<small class="text-muted d-block">{{ $diajukan->format('H:i') }} WIB</small>@endif
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                            @foreach(\App\Models\PermohonanKaAndal::BERKAS as $kode => $b)
                                                @continue(empty($item->{$b['field']}))

                                                @if(! empty($b['multiple']))
                                                    {{-- Banyak berkas: menu berisi nama-nama berkas --}}
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                            <i class="bi bi-folder2-open"></i> {{ $b['singkat'] }} ({{ count($item->{$b['field']}) }})
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end" style="max-width: 320px;">
                                                            @foreach($item->{$b['field']} as $urut => $berkas)
                                                                <li>
                                                                    <a class="dropdown-item" href="{{ route('admin.ka-andal.berkas', [$item->id, $kode, $urut]) }}" target="_blank">
                                                                        <i class="bi bi-file-earmark-pdf me-1"></i>{{ $berkas['nama'] ?? ('Berkas ' . ($urut + 1)) }}
                                                                    </a>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    </div>
                                                @else
                                                    <a href="{{ route('admin.ka-andal.berkas', [$item->id, $kode]) }}" target="_blank" class="btn btn-sm btn-outline-success" title="{{ $b['label'] }}">
                                                        <i class="bi bi-file-earmark-pdf"></i> {{ $b['singkat'] }}
                                                    </a>
                                                @endif
                                            @endforeach
                                            </div>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            @include('Admin.partials.status-pelayanan', ['item' => $item, 'jenis' => 'ka-andal'])
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <form action="{{ route('admin.ka-andal.destroy', $item->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus permohonan dari {{ e($item->nama_penanggung_jawab) }}? Semua file lampiran juga akan dihapus.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">Belum ada permohonan pemeriksaan KA Andal.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($data->hasPages())
                        <div class="mt-3">
                            {{ $data->links('pagination::bootstrap-5') }}
                        </div>
                    @endif
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @include('Admin.partials.push-notification')
</body>
</html>