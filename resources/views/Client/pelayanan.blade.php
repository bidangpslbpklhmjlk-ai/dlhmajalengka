@extends('Client.layouts.app')

@section('title')Pelayanan - Dinas Lingkungan Hidup@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fasilitas.css') }}">
    <link rel="stylesheet" href="{{ asset('css/berita-list.css') }}">
    <link rel="stylesheet" href="{{ asset('css/galeri.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pelayanan.css') }}">
@endpush

@section('content')
    <!-- BANNER / HERO -->
    <section class="page-banner" >
        <div class="banner-content">
            <nav class="breadcrumb">
                <span class="breadcrumb-line"></span>
                <a href="{{ url('/Dashboard') }}">Beranda</a>
                <span class="divider">/</span>
                <span class="active"><a href="{{ route('pelayanan.index') }}">Pelayanan</a></span>
            </nav>
            <h1 class="page-title">Pelayanan</h1>
            <p class="gl-sub">Pilih layanan Dinas Lingkungan Hidup Kabupaten Majalengka yang Anda butuhkan</p>
        </div>
    </section>

    <!-- KONTEN UTAMA -->
    <section class="gl-section">
        <div class="nw-container">

            {{-- Pencarian layanan --}}
            <div class="nw-toolbar pl-toolbar">
                <div class="nw-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="plSearch" value="{{ request('q') }}" placeholder="Cari layanan..." autocomplete="off">
                </div>
                <button type="button" class="nw-btn-view" id="toggleView">Tampilkan List</button>
            </div>

            <div class="pl-grid" id="plGrid">
                @foreach($layanan as $l)
                    <a href="{{ route($l['route']) }}" class="pl-card" data-title="{{ strtolower($l['judul']) }}">
                        <span class="pl-card-img {{ empty($l['img']) ? 'pl-no-photo' : '' }}">
                            @if(!empty($l['img']))
                                <img src="{{ asset($l['img']) }}" alt="{{ $l['judul'] }}" loading="lazy">
                            @else
                                <i class="fa-solid {{ $l['icon'] }}"></i>
                            @endif
                            <span class="pl-num">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        </span>
                        <span class="pl-card-info">
                            <strong>{{ $l['judul'] }}</strong>
                            <small>{{ $l['deskripsi'] }}</small>
                            <span class="pl-more">Lihat layanan <i class="fa-solid fa-arrow-right"></i></span>
                        </span>
                    </a>
                @endforeach
            </div>

            <div class="nw-empty" id="plEmpty" hidden>
                <i class="fa-regular fa-folder-open"></i>
                <p>Layanan yang Anda cari tidak ditemukan.</p>
            </div>

        </div>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        var grid = document.getElementById('plGrid');
        var btn = document.getElementById('toggleView');
        var input = document.getElementById('plSearch');
        var empty = document.getElementById('plEmpty');

        // Ganti tampilan kartu <-> list
        btn.addEventListener('click', function () {
            var isList = grid.classList.toggle('is-list');
            btn.textContent = isList ? 'Tampilkan Kartu' : 'Tampilkan List';
        });

        // Filter layanan saat mengetik
        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase(), shown = 0;
            grid.querySelectorAll('.pl-card').forEach(function (c) {
                var ok = c.dataset.title.indexOf(q) !== -1;
                c.style.display = ok ? '' : 'none';
                if (ok) shown++;
            });
            empty.hidden = shown !== 0;
        });

        // Terapkan kata kunci dari halaman hasil pencarian global (?q=...)
        input.dispatchEvent(new Event('input'));
    })();
    </script>
@endpush
