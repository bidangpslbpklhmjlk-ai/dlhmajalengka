<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi - Admin DLH Majalengka</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/dashboard-admin.css') }}">
</head>
<body>

    @include('Admin.partials.topbar')

    <div class="container-fluid">
        <div class="row">
            @include('Admin.partials.sidebar', ['active' => 'notifikasi'])

            <main class="col-md-9 ms-sm-auto col-lg-10 px-3 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-1 pb-3 mb-3 border-bottom gap-2">
                    <div>
                        <h1 class="h4 fw-bold text-dark mb-1">Notifikasi Permohonan Masuk</h1>
                        <p class="text-muted small mb-0">
                            Permohonan baru akan muncul di bidang terkait dan di akun super admin.
                        </p>
                    </div>

                    @if ($notifikasi->contains(fn ($item) => ! $item->dibacaOleh($admin)))
                        <form action="{{ route('admin.notifikasi.read-all') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-check2-all me-1"></i> Tandai semua dibaca
                            </button>
                        </form>
                    @endif
                </div>

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="card border-0 shadow-sm rounded-4">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 130px;">Bidang</th>
                                    <th>Permohonan</th>
                                    <th style="width: 180px;">Pemohon</th>
                                    <th style="width: 140px;">Waktu</th>
                                    <th style="width: 120px;">Status</th>
                                    <th style="width: 110px;" class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($notifikasi as $item)
                                    @php $sudahDibaca = $item->dibacaOleh($admin); @endphp
                                    <tr class="{{ $sudahDibaca ? '' : 'table-light fw-semibold' }}">
                                        <td>
                                            <span class="badge text-bg-primary">
                                                {{ config('bidang.roles.' . $item->bidang . '.label', $item->bidang) }}
                                            </span>
                                        </td>
                                        <td>
                                            <a href="{{ $item->link }}" class="text-decoration-none text-dark">
                                                {{ $item->judul }}
                                            </a>
                                            @if ($item->email_pemohon)
                                                <div class="small text-muted">
                                                    <i class="bi bi-envelope me-1"></i>{{ $item->email_pemohon }}
                                                </div>
                                            @endif
                                            @if ($item->ringkasan)
                                                <div class="small text-muted text-truncate" style="max-width: 420px;">
                                                    {{ $item->ringkasan }}
                                                </div>
                                            @endif
                                            @if (! empty($item->detail))
                                                <details class="small mt-1">
                                                    <summary class="text-primary">Lihat isi pengajuan ({{ count($item->detail) }} field)</summary>
                                                    <table class="table table-sm table-borderless mb-0 mt-2">
                                                        @foreach ($item->detail as $field)
                                                            <tr>
                                                                <th class="text-muted fw-normal ps-0" style="width: 180px;">{{ $field['label'] }}</th>
                                                                <td class="text-break">{{ $field['value'] }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </table>
                                                </details>
                                            @endif
                                        </td>
                                        <td>{{ $item->pemohon ?: '-' }}</td>
                                        <td class="small text-muted">
                                            {{ optional($item->created_at)->format('d/m/Y H:i') ?: '-' }}
                                        </td>
                                        <td>
                                            @if ($sudahDibaca)
                                                <span class="badge text-bg-secondary">Dibaca</span>
                                            @else
                                                <span class="badge text-bg-danger">Baru</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @unless ($sudahDibaca)
                                                <form action="{{ route('admin.notifikasi.read', $item->getKey()) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Tandai dibaca">
                                                        <i class="bi bi-check2"></i>
                                                    </button>
                                                </form>
                                            @endunless
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-5">
                                            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                            Belum ada notifikasi permohonan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @include('Admin.partials.push-notification')
</body>
</html>
