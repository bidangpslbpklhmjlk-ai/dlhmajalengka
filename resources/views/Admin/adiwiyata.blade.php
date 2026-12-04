<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengajuan Adiwiyata - Admin DLH</title>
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
            @include('Admin.partials.sidebar', ['active' => 'adiwiyata'])

            <!-- MAIN CONTENT -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                
                <!-- HEADER TITLE & EXPORT BUTTON -->
                <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
                    <div>
                        <h1 class="h4 fw-bold text-dark mb-1">Pengajuan Sekolah Adiwiyata</h1>
                        <p class="text-muted small mb-0">Daftar berkas permohonan sekolah calon Adiwiyata Kabupaten Majalengka.</p>
                    </div>
                    <a href="{{ route('admin.adiwiyata.export') }}" class="btn btn-success btn-sm px-3 py-2 rounded-3 shadow-sm">
                        <i class="bi bi-file-earmark-excel me-1"></i> Cetak / Export CSV (Excel)
                    </a>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Form Search Admin -->
                <div class="card table-card mb-4 p-3">
                    <form action="{{ route('admin.adiwiyata.index') }}" method="GET" class="input-group">
                        <input type="text" name="search" class="form-control border-0 bg-light" placeholder="Cari Sekolah, NPSN, Email, atau Kecamatan..." value="{{ request('search') }}">
                        <button class="btn btn-success px-4" type="submit"><i class="bi bi-search me-1"></i> Cari</button>
                        @if(request('search'))
                            <a href="{{ route('admin.adiwiyata.index') }}" class="btn btn-outline-secondary">Reset</a>
                        @endif
                    </form>
                </div>

                <!-- TABLE CARD -->
                <div class="card table-card p-4">
                    <div class="p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th width="5%">No</th>
                                        <th>Nama Sekolah & NPSN</th>
                                        <th>Jenjang</th>
                                        <th>Kecamatan</th>
                                        <th>Email PIC</th>
                                        <th>Tanggal Daftar</th>
                                        <th>WhatsApp PIC</th>
                                        <th class="text-center">Dokumen Persyaratan</th>
                                        <th class="text-center">Status</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($data as $index => $item)
                                    <tr>
                                        <td>{{ $data->firstItem() + $index }}</td>
                                        <td>
                                            <strong class="text-dark d-block fw-bold">{{ $item->nama_sekolah }}</strong>
                                            <small class="text-muted">NPSN: {{ $item->npsn }}</small>
                                        </td>
                                        <td><span class="badge bg-secondary">{{ $item->jenjang }}</span></td>
                                        <td>{{ $item->kecamatan }}</td>
                                        <td>
                                            @if ($item->email)
                                                <a href="mailto:{{ $item->email }}" class="text-decoration-none small">
                                                    <i class="bi bi-envelope me-1"></i>{{ $item->email }}
                                                </a>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">
                                            @php
                                                $tgl = $item->tanggal_daftar ?? $item->created_at;
                                                $tgl = $tgl ? \Illuminate\Support\Carbon::parse($tgl) : null;
                                            @endphp
                                            {{ $tgl ? $tgl->locale('id')->translatedFormat('d M Y') : '-' }}
                                        </td>
                                        <td>
                                            <a href="https://wa.me/{{ $item->kontak_pic }}" target="_blank" class="text-decoration-none text-success fw-bold">
                                                <i class="bi bi-whatsapp me-1"></i> {{ $item->kontak_pic }}
                                            </a>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center gap-2">
                                                <a href="{{ route('admin.adiwiyata.dokumen', [$item->_id, 'surat']) }}" target="_blank" class="btn btn-sm btn-outline-primary" title="Lihat Surat Usulan">
                                                    <i class="bi bi-file-earmark-pdf me-1"></i> Surat Usulan
                                                </a>
                                                <a href="{{ route('admin.adiwiyata.dokumen', [$item->_id, 'sk']) }}" target="_blank" class="btn btn-sm btn-outline-info" title="Lihat SK Tim">
                                                    <i class="bi bi-file-earmark-pdf me-1"></i> SK Tim
                                                </a>
                                            </div>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            @include('Admin.partials.status-pelayanan', ['item' => $item, 'jenis' => 'adiwiyata'])
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <form action="{{ route('admin.adiwiyata.destroy', $item->_id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus pengajuan {{ e($item->nama_sekolah) }}? File PDF juga akan dihapus.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="10" class="text-center py-5 text-muted">Belum ada data pengajuan Adiwiyata.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        
                        @if($data->hasPages())
                        <div class="mt-3">
                            <div class="d-flex justify-content-center">
                                {{ $data->links('pagination::bootstrap-5') }}
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @include('Admin.partials.push-notification')
</body>
</html>