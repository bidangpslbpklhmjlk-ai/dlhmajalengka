@extends('Client.layouts.app')

@section('title')Galeri Video - Dinas Lingkungan Hidup@endsection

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
                <span class="active">Video</span>
            </nav>
            <h1 class="page-title">Galeri Video</h1>
            <p class="gl-sub">Dokumentasi video kegiatan Dinas Lingkungan Hidup Kabupaten Majalengka</p>
        </div>
    </section>

    <!-- KONTEN UTAMA -->
    <section class="gl-section">
        <div class="nw-container">

            {{-- Tab Foto / Video --}}
            <div class="gl-tabs">
                <a href="{{ route('client.galeri.foto') }}" class="gl-tab">Galeri Foto</a>
                <a href="{{ route('client.galeri.video') }}" class="gl-tab active">Galeri Video</a>
            </div>

            {{-- Pencarian & jumlah data --}}
            <form method="GET" action="{{ route('client.galeri.video') }}" class="nw-toolbar">
                <div class="nw-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari video...">
                </div>
                <label class="nw-perpage">
                    Tampilkan:
                    <select name="per_page" onchange="this.form.submit()">
                        @foreach([3, 6, 9, 12] as $n)
                            <option value="{{ $n }}" {{ $perPage === $n ? 'selected' : '' }}>{{ $n }} data</option>
                        @endforeach
                    </select>
                </label>
                <button type="button" class="nw-btn-view" id="toggleView">Tampilkan List</button>
            </form>

            @if($videos->count())
                <div class="gl-video-grid" id="galGrid">
                    @foreach($videos as $v)
                        <button type="button" class="gl-video"
                                data-sumber="{{ $v->sumber }}"
                                data-src="{{ $v->isYoutube() ? $v->youtube_id : $v->file_url }}"
                                data-poster="{{ $v->thumbnail_url }}"
                                data-title="{{ $v->judul }}"
                                data-date="Dipublikasikan pada {{ $v->tanggal?->locale('id')->translatedFormat('l, d F Y') }}">
                            <span class="gl-video-thumb">
                                <img src="{{ $v->thumbnail_url }}" alt="{{ $v->judul }}" loading="lazy">
                                <span class="gl-play"><i class="fa-solid fa-play"></i></span>
                                <span class="gl-badge">{{ $v->isYoutube() ? 'YOUTUBE' : 'LOKAL' }}</span>
                            </span>
                            <span class="gl-video-body">
                                <span class="gl-video-title">{{ $v->judul }}</span>
                                <span class="gl-video-date">Dipublikasikan pada {{ $v->tanggal?->locale('id')->translatedFormat('l, d F Y') }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>

                @include('Client.partials.pagination', ['paginator' => $videos])
            @else
                <div class="nw-empty">
                    <i class="fa-regular fa-circle-play"></i>
                    <p>{{ $q !== '' ? 'Tidak ada video yang cocok dengan pencarian "' . $q . '".' : 'Belum ada video yang dipublikasikan.' }}</p>
                </div>
            @endif

        </div>
    </section>

    <!-- PEMUTAR VIDEO -->
    <div class="gl-modal" id="glVideoModal" hidden role="dialog" aria-modal="true" aria-label="Pemutar video">
        <div class="gl-modal-box">
            <button type="button" class="gl-modal-close" data-close aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
            <div class="gl-player" id="glPlayer"></div>
            <div class="gl-modal-cap">
                <strong id="glVideoTitle"></strong>
                <small id="glVideoDate"></small>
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

    // Pemutar video: klik kartu untuk memutar, klik area gelap atau Esc untuk menutup (video otomatis berhenti)
    (function () {
        var cards = document.querySelectorAll('.gl-video');
        var modal = document.getElementById('glVideoModal');
        if (!modal || !cards.length) return;

        var player = document.getElementById('glPlayer');
        var title = document.getElementById('glVideoTitle');
        var date = document.getElementById('glVideoDate');

        function open(card) {
            var d = card.dataset, el;
            player.innerHTML = '';

            if (d.sumber === 'youtube') {
                el = document.createElement('iframe');
                el.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(d.src) + '?autoplay=1&rel=0';
                el.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
                el.setAttribute('allowfullscreen', '');
                el.title = d.title;
            } else {
                el = document.createElement('video');
                el.src = d.src;
                el.poster = d.poster;
                el.controls = true;
                el.autoplay = true;
                el.playsInline = true;
                el.preload = 'metadata';
            }

            player.appendChild(el);
            title.textContent = d.title;
            date.textContent = d.date;
            modal.hidden = false;
            document.body.style.overflow = 'hidden';
        }

        function close() {
            modal.hidden = true;
            player.innerHTML = '';
            document.body.style.overflow = '';
        }

        cards.forEach(function (c) { c.addEventListener('click', function () { open(c); }); });
        modal.querySelector('[data-close]').addEventListener('click', close);
        modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
        document.addEventListener('keydown', function (e) { if (!modal.hidden && e.key === 'Escape') close(); });
    })();
    </script>
@endpush
