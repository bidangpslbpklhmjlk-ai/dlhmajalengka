@extends('Client.layouts.app')

@section('title')Artikel - Dinas Lingkungan Hidup@endsection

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
                <span class="active">Artikel</span>
            </nav>
            <h1 class="page-title">Artikel</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA -->
    <section class="nw-section">
        <div class="nw-container">

            {{-- Pencarian & jumlah data --}}
            <form method="GET" action="{{ route('client.artikel') }}" class="nw-toolbar">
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

            @if($artikels->count())
                <div class="nw-grid" id="newsGrid">
                    @foreach($artikels as $a)
                        <article class="nw-card">
                            <div class="nw-card-img {{ $a->foto ? '' : 'nw-noimg' }}">
                                <img src="{{ $a->foto_url }}" alt="{{ $a->judul }}" loading="lazy">
                            </div>
                            <div class="nw-card-body">
                                <div class="nw-card-meta">
                                    <span><i class="fa-regular fa-calendar"></i> {{ $a->tanggal?->locale('id')->translatedFormat('d F Y') }}</span>
                                </div>
                                <h3 class="nw-card-title">{{ $a->judul }}</h3>
                                <div class="nw-card-foot">
                                    <span class="nw-author">oleh {{ $a->penulis }}</span>
                                    <span class="nw-foot-right">
                                        <span class="nw-views"><i class="fa-regular fa-eye"></i> {{ $a->views ?? 0 }}</span>
                                        <a href="{{ route('client.artikel.detail', $a->slug) }}" class="nw-more">Selengkapnya <i class="fa-solid fa-arrow-right"></i></a>
                                    </span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @include('Client.partials.pagination', ['paginator' => $artikels])
            @else
                <div class="nw-empty">
                    <i class="fa-regular fa-file-lines"></i>
                    <p>{{ $q !== '' ? 'Tidak ada artikel yang cocok dengan pencarian "' . $q . '".' : 'Belum ada artikel yang dipublikasikan.' }}</p>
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
