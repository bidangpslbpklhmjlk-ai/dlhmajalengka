<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Permohonan Penebangan Pohon - Admin DLH</title>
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
            @include('Admin.partials.sidebar', ['active' => 'penebangan'])

            <!-- MAIN CONTENT -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">

                <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
                    <div>
                        <h1 class="h4 fw-bold text-dark mb-1">Permohonan Penebangan Pohon</h1>
                        <p class="text-muted small mb-0">Daftar permohonan pemangkasan/penebangan pohon.</p>
                    </div>
                    <a href="{{ route('admin.penebangan.export') }}" class="btn btn-success btn-sm px-3 py-2 rounded-3 shadow-sm">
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
                    <form action="{{ route('admin.penebangan.index') }}" method="GET" class="input-group">
                        <input type="text" name="search" class="form-control border-0 bg-light" placeholder="Cari pemohon, email, jenis pohon, atau lokasi..." value="{{ request('search') }}">
                        <button class="btn btn-success px-4" type="submit"><i class="bi bi-search me-1"></i> Cari</button>
                        @if(request('search'))
                            <a href="{{ route('admin.penebangan.index') }}" class="btn btn-outline-secondary">Reset</a>
                        @endif
                    </form>
                </div>

                <!-- TABLE -->
                <div class="card table-card p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Pemohon &amp; Kontak</th>
                                    <th>Pohon &amp; Lokasi</th>
                                    <th>Alasan</th>
                                    <th>Usulan Waktu</th>
                                    <th>Tanggal Pengajuan</th>
                                    <th class="text-center">Berkas</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($data as $index => $item)
                                @php
                                    $wa = fn($n) => preg_replace('/^0/', '62', preg_replace('/\D/', '', (string) $n));
                                    $usul = $item->tanggal_usulan ? \Illuminate\Support\Carbon::parse($item->tanggal_usulan) : null;
                                    $diajukan = $item->created_at ? $item->created_at->timezone('Asia/Jakarta') : null;
                                @endphp
                                <tr>
                                    <td>{{ $data->firstItem() + $index }}</td>
                                    <td class="text-nowrap">
                                        <strong class="text-dark d-block">{{ $item->nama_pemohon }}</strong>
                                        <a href="https://wa.me/{{ $wa($item->no_hp) }}" target="_blank" class="text-decoration-none text-success fw-bold d-block">
                                            <i class="bi bi-whatsapp me-1"></i>{{ $item->no_hp }}
                                        </a>
                                        @if($item->email)
                                            <a href="mailto:{{ $item->email }}" class="text-decoration-none text-secondary small d-block">
                                                <i class="bi bi-envelope me-1"></i>{{ $item->email }}
                                            </a>
                                        @endif
                                    </td>
                                    <td class="tema-cell">
                                        <strong class="d-block">{{ $item->jenis_pohon }} <span class="badge bg-success-subtle text-success-emphasis">{{ $item->jumlah_pohon }} batang</span></strong>
                                        <small class="text-muted"><i class="bi bi-geo-alt me-1"></i>{{ \Illuminate\Support\Str::limit($item->lokasi_pohon, 70) }}</small>
                                    </td>
                                    <td class="tema-cell">
                                        <small>{{ \Illuminate\Support\Str::limit($item->alasan_penebangan, 80) }}</small>
                                    </td>
                                    <td class="text-nowrap">
                                        {{ $usul ? $usul->locale('id')->translatedFormat('d M Y') : '-' }}
                                        <small class="text-muted d-block">{{ $item->jam_usulan }} WIB</small>
                                    </td>
                                    <td class="text-nowrap">
                                        {{ $diajukan ? $diajukan->locale('id')->translatedFormat('d M Y') : '-' }}
                                        @if($diajukan)<small class="text-muted d-block">{{ $diajukan->format('H:i') }} WIB</small>@endif
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <a href="{{ route('admin.penebangan.berkas', [$item->_id, 'surat']) }}" target="_blank" class="btn btn-sm btn-outline-primary" title="Surat Permohonan"><i class="bi bi-file-earmark-pdf"></i> Surat</a>
                                        <a href="{{ route('admin.penebangan.berkas', [$item->_id, 'ktp']) }}" target="_blank" class="btn btn-sm btn-outline-success" title="Foto KTP"><i class="bi bi-person-fill"></i> Foto</a>
                                        <a href="{{ route('admin.penebangan.berkas', [$item->_id, 'foto']) }}" target="_blank" class="btn btn-sm btn-outline-success" title="Foto Kondisi Pohon"><i class="bi bi-tree-fill"></i> Foto</a>
                                        <a href="{{ route('admin.penebangan.berkas', [$item->_id, 'denah']) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Denah Lokasi"><i class="bi bi-map"></i> Denah</a>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        @include('Admin.partials.status-pelayanan', ['item' => $item, 'jenis' => 'penebangan'])
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <form action="{{ route('admin.penebangan.destroy', $item->_id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus permohonan dari {{ e($item->nama_pemohon) }}? Semua file lampiran juga akan dihapus.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">Belum ada permohonan penebangan pohon.</td>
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
