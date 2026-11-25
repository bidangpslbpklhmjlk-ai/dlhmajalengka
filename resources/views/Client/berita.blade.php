@extends('Client.layouts.app')

@section('title')Berita - Dinas Lingkungan Hidup@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fasilitas.css') }}">
    <link rel="stylesheet" href="{{ asset('css/berita-list.css') }}">
@endpush

@section('content')
    <!-- BANNER / HERO -->
    <section class="page-banner" >
        <div class="banner-content">
            <nav class="breadcrumb">
                <span class="breadcrumb-line"></span>
                <a href="{{ url('/Dashboard') }}">Beranda</a>
                <span class="divider">/</span>
                <a href="#">Informasi</a>
                <span class="divider">/</span>
                <span class="active">Berita</span>
            </nav>
            <h1 class="page-title">Berita</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA -->
    <section class="nw-section">
        <div class="nw-container">

            {{-- Pencarian & jumlah data --}}
            <form method="GET" action="{{ route('client.berita') }}" class="nw-toolbar">
                <div class="nw-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari data di sini...">
                </div>
                <label class="nw-perpage">
                    Tampilkan:
                    <select name="per_page" onchange="this.form.submit()">
                        @foreach([6, 9, 12, 24] as $n)
                            <option value="{{ $n }}" {{ $perPage === $n ? 'selected' : '' }}>{{ $n }} data</option>
                        @endforeach
                    </select>
                </label>
                <button type="button" class="nw-btn-view" id="toggleView">Tampilkan List</button>
            </form>

            @if($beritas->count())
                <div class="nw-grid" id="newsGrid">
                    @foreach($beritas as $b)
                        <article class="nw-card">
                            <div class="nw-card-img {{ $b->foto ? '' : 'nw-noimg' }}">
                                <img src="{{ $b->foto_url }}" alt="{{ $b->judul }}" loading="lazy">
                            </div>
                            <div class="nw-card-body">
                                <div class="nw-card-meta">
                                    <span><i class="fa-regular fa-calendar"></i> {{ $b->tanggal?->locale('id')->translatedFormat('d F Y') }}</span>
                                </div>
                                <h3 class="nw-card-title">{{ $b->judul }}</h3>
                                <div class="nw-card-foot">
                                    <span class="nw-author">oleh {{ $b->penulis }}</span>
                                    <span class="nw-foot-right">
                                        <span class="nw-views"><i class="fa-regular fa-eye"></i> {{ $b->views ?? 0 }}</span>
                                        <a href="{{ route('client.berita.detail', $b->slug) }}" class="nw-more">Selengkapnya <i class="fa-solid fa-arrow-right"></i></a>
                                    </span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @include('Client.partials.pagination', ['paginator' => $beritas])
            @else
                <div class="nw-empty">
                    <i class="fa-regular fa-newspaper"></i>
                    <p>{{ $q !== '' ? 'Tidak ada berita yang cocok dengan pencarian "' . $q . '".' : 'Belum ada berita yang dipublikasikan.' }}</p>
                </div>
            @endif

        </div>
    </section>
@endsection

@push('scripts')
<script>
    // Tombol ganti tampilan kartu <-> list
    (function () {
        var btn = document.getElementById('toggleView');
        var grid = document.getElementById('newsGrid');
        if (!btn || !grid) return;
        btn.addEventListener('click', function () {
            var isList = grid.classList.toggle('is-list');
            btn.textContent = isList ? 'Tampilkan Kartu' : 'Tampilkan List';
        });
    })();
</script>
@endpush
