@extends('Client.layouts.app')

@section('title')Galeri Foto - Dinas Lingkungan Hidup@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fasilitas.css') }}">
    <link rel="stylesheet" href="{{ asset('css/berita-list.css') }}">
    <link rel="stylesheet" href="{{ asset('css/galeri.css') }}">
@endpush

@section('content')
    <!-- BANNER / HERO -->
    <section class="page-banner">
        <div class="banner-content">
            <nav class="breadcrumb">
                <span class="breadcrumb-line"></span>
                <a href="{{ url('/Dashboard') }}">Beranda</a>
                <span class="divider">/</span>
                <a href="{{ route('client.galeri.foto') }}">Galeri</a>
                <span class="divider">/</span>
                <span class="active">Foto</span>
            </nav>
            <h1 class="page-title">Galeri Foto</h1>
            <p class="gl-sub">Dokumentasi foto kegiatan Dinas Lingkungan Hidup Kabupaten Majalengka</p>
        </div>
    </section>

    <!-- KONTEN UTAMA -->
    <section class="gl-section">
        <div class="nw-container">

            {{-- Tab Foto / Video --}}
            <div class="gl-tabs">
                <a href="{{ route('client.galeri.foto') }}" class="gl-tab active">Galeri Foto</a>
                <a href="{{ route('client.galeri.video') }}" class="gl-tab">Galeri Video</a>
            </div>

            {{-- Pencarian & jumlah data --}}
            <form method="GET" action="{{ route('client.galeri.foto') }}" class="nw-toolbar">
                <div class="nw-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari foto...">
                </div>
                <label class="nw-perpage">
                    Tampilkan:
                    <select name="per_page" onchange="this.form.submit()">
                        @foreach([8, 12, 16, 24] as $n)
                            <option value="{{ $n }}" {{ $perPage === $n ? 'selected' : '' }}>{{ $n }} data</option>
                        @endforeach
                    </select>
                </label>
                <button type="button" class="nw-btn-view" id="toggleView">Tampilkan List</button>
            </form>

            @if($fotos->count())
                <div class="gl-photo-grid" id="galGrid">
                    @foreach($fotos as $f)
                        <button type="button" class="gl-photo"
                                data-src="{{ $f->foto_url }}"
                                data-title="{{ $f->judul }}"
                                data-date="{{ $f->tanggal?->locale('id')->translatedFormat('l, d F Y') }}">
                            <span class="gl-photo-img"><img src="{{ $f->foto_url }}" alt="{{ $f->judul }}" loading="lazy"></span>
                            <span class="gl-photo-info">
                                <strong>{{ $f->judul }}</strong>
                                <small><i class="fa-regular fa-calendar"></i> {{ $f->tanggal?->locale('id')->translatedFormat('d F Y') }}</small>
                            </span>
                            <span class="gl-zoom"><i class="fa-solid fa-magnifying-glass-plus"></i></span>
                        </button>
                    @endforeach
                </div>

                @include('Client.partials.pagination', ['paginator' => $fotos])
            @else
                <div class="nw-empty">
                    <i class="fa-regular fa-images"></i>
                    <p>{{ $q !== '' ? 'Tidak ada foto yang cocok dengan pencarian "' . $q . '".' : 'Belum ada foto yang dipublikasikan.' }}</p>
                </div>
            @endif

        </div>
    </section>

    <!-- LIGHTBOX FOTO -->
    <div class="gl-lightbox" id="glLightbox" hidden role="dialog" aria-modal="true" aria-label="Pratinjau foto">
        <button type="button" class="gl-lb-btn gl-lb-close" data-close aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
        <button type="button" class="gl-lb-btn gl-lb-prev" data-prev aria-label="Foto sebelumnya"><i class="fa-solid fa-chevron-left"></i></button>
        <button type="button" class="gl-lb-btn gl-lb-next" data-next aria-label="Foto berikutnya"><i class="fa-solid fa-chevron-right"></i></button>
        <div class="gl-lb-stage">
            <img id="glLbImg" src="" alt="">
            <div class="gl-lb-cap">
                <strong id="glLbTitle"></strong>
                <small id="glLbDate"></small>
                <div class="gl-lb-count" id="glLbCount"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Tombol ganti tampilan kartu <-> list
    (function () {
        var btn = document.getElementById('toggleView');
        var grid = document.getElementById('galGrid');
        if (!btn || !grid) return;
        btn.addEventListener('click', function () {
            var isList = grid.classList.toggle('is-list');
            btn.textContent = isList ? 'Tampilkan Kartu' : 'Tampilkan List';
        });
    })();

    // Lightbox foto: klik foto untuk memperbesar, panah kiri/kanan untuk berpindah, Esc untuk menutup
    (function () {
        var items = Array.prototype.slice.call(document.querySelectorAll('.gl-photo'));
        var box = document.getElementById('glLightbox');
        if (!box || !items.length) return;

        var img = document.getElementById('glLbImg');
        var title = document.getElementById('glLbTitle');
        var date = document.getElementById('glLbDate');
        var count = document.getElementById('glLbCount');
        var prev = box.querySelector('[data-prev]');
        var next = box.querySelector('[data-next]');
        var cur = 0;

        if (items.length < 2) { prev.style.display = 'none'; next.style.display = 'none'; }

        function show(i) {
            cur = (i + items.length) % items.length;
            var d = items[cur].dataset;
            img.src = d.src;
            img.alt = d.title;
            title.textContent = d.title;
            date.textContent = d.date;
            count.textContent = (cur + 1) + ' / ' + items.length;
        }
        function open(i) { show(i); box.hidden = false; document.body.style.overflow = 'hidden'; }
        function close() { box.hidden = true; img.removeAttribute('src'); document.body.style.overflow = ''; }

        items.forEach(function (it, i) { it.addEventListener('click', function () { open(i); }); });
        box.querySelector('[data-close]').addEventListener('click', close);
        prev.addEventListener('click', function (e) { e.stopPropagation(); show(cur - 1); });
        next.addEventListener('click', function (e) { e.stopPropagation(); show(cur + 1); });
        box.addEventListener('click', function (e) {
            if (e.target === box || e.target.classList.contains('gl-lb-stage')) close();
        });
        document.addEventListener('keydown', function (e) {
            if (box.hidden) return;
            if (e.key === 'Escape') close();
            else if (e.key === 'ArrowLeft') show(cur - 1);
            else if (e.key === 'ArrowRight') show(cur + 1);
        });
    })();
    </script>
@endpush
