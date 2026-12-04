<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - DLH Majalengka</title>
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- CSS Terpisah --> 
    <link rel="stylesheet" href="{{ asset('css/dashboard-admin.css') }}">
</head>
<body>

    @include('Admin.partials.topbar')

    <div class="container-fluid">
        <div class="row">

            @include('Admin.partials.sidebar', ['active' => 'dashboard'])

            <!-- KONTEN UTAMA DASHBOARD -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-3 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-1 pb-3 mb-4 border-bottom">
                    <div>
                        <h1 class="h4 fw-bold text-dark mb-1">Dashboard Utama Admin DLH</h1>
                        <p class="text-muted small mb-0">Selamat datang kembali, <b>{{ Auth::guard('admin')->user()->name ?? 'Admin' }}</b>!</p>
                    </div>
                </div>

                {{-- Ringkasan: dihitung otomatis dari database --}}
                <div class="row g-3 mb-4">
                    @php
                        $ringkasan = [
                            ['judul' => 'Total Berita',        'nilai' => $grup['informasi']['total'] ?? 0, 'satuan' => 'Berita & Artikel', 'icon' => 'bi-newspaper'],
                            ['judul' => 'Permohonan Layanan',  'nilai' => $totalPermohonan,                 'satuan' => 'Permohonan',       'icon' => 'bi-file-earmark-person-fill'],
                            ['judul' => 'Galeri',              'nilai' => $grup['galeri']['total'] ?? 0,    'satuan' => 'Foto & Video',     'icon' => 'bi-images'],
                            ['judul' => 'Dokumen',             'nilai' => $grup['dokumen']['total'] ?? 0,   'satuan' => 'Dokumen',          'icon' => 'bi-folder-plus'],
                        ];
                    @endphp
                    @foreach ($ringkasan as $r)
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="card stat-card border-0 shadow-sm rounded-4 p-3 bg-white border-start border-4 border-dlh h-100">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="stat-icon"><i class="bi {{ $r['icon'] }}"></i></div>
                                    <div>
                                        <small class="text-muted d-block">{{ $r['judul'] }}</small>
                                        <div class="fw-bold text-dark stat-number">{{ number_format($r['nilai']) }}</div>
                                        <small class="text-muted">{{ $r['satuan'] }}</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @include('Admin.partials.notifikasi-ringkas')

                {{-- Rincian tiap menu: otomatis ikut menu di config/admin_menu.php --}}
                @foreach ($grup as $g)
                    <div class="d-flex align-items-center gap-2 mb-2 mt-4">
                        <i class="bi {{ $g['icon'] }} text-muted"></i>
                        <span class="section-title">{{ $g['label'] }}</span>
                        <span class="badge text-bg-light border">{{ number_format($g['total']) }}</span>
                    </div>

                    <div class="row g-3">
                        @foreach ($g['items'] as $item)
                            <div class="col-12 col-sm-6 col-xl-3">
                                <a href="{{ route($item['route']) }}" class="text-decoration-none">
                                    <div class="card stat-card border-0 shadow-sm rounded-4 p-3 bg-white h-100 {{ $item['jumlah'] === 0 ? 'is-empty' : '' }}">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="stat-icon"><i class="bi {{ $item['icon'] }}"></i></div>
                                            <div class="min-w-0">
                                                <small class="text-muted d-block text-truncate">{{ $item['title'] ?? $item['label'] }}</small>
                                                <div class="fw-bold text-dark stat-number">{{ number_format($item['jumlah']) }}</div>
                                                <small class="text-muted">{{ $item['satuan'] ?? 'Data' }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endforeach

            </main>
        </div>
    </div>

    <!-- Bootstrap 5 JS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @include('Admin.partials.push-notification')
</body>
</html>
