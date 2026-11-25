@extends('Client.layouts.app')

@section('title'){{ $artikel->judul }} - Dinas Lingkungan Hidup@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fasilitas.css') }}">
    <link rel="stylesheet" href="{{ asset('css/berita-list.css') }}">
@endpush

@section('content')
    <!-- BANNER / HERO -->
    <section class="nw-hero">
        <div class="nw-hero-bg" style="background-image: url('{{ $artikel->foto_url }}');"></div>
        <div class="nw-hero-inner">
            <nav class="nw-crumb">
                <a href="{{ url('/Dashboard') }}">Beranda</a>
                <span>/</span>
                <a href="{{ route('profil.artikel') }}">Artikel</a>
                <span>/</span>
                <span class="current">{{ \Illuminate\Support\Str::limit($artikel->judul, 60) }}</span>
            </nav>

            <h1>{{ $artikel->judul }}</h1>

            <div class="nw-hero-meta">
                <span><i class="fa-regular fa-calendar"></i> {{ $artikel->tanggal?->locale('id')->translatedFormat('l, d F Y') }}</span>
                <span><i class="fa-regular fa-user"></i> {{ $artikel->penulis }}</span>
                <span><i class="fa-regular fa-eye"></i> {{ $artikel->views ?? 0 }}</span>

                <div class="nw-share">
                    <span>Bagikan ke</span>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="noopener" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="https://twitter.com/intent/tweet?url={{ urlencode(url()->current()) }}&text={{ urlencode($artikel->judul) }}" target="_blank" rel="noopener" title="Twitter / X"><i class="fa-brands fa-twitter"></i></a>
                    <a href="https://wa.me/?text={{ urlencode($artikel->judul . ' ' . url()->current()) }}" target="_blank" rel="noopener" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                    <button type="button" id="copyLink" title="Salin link"><i class="fa-solid fa-link"></i></button>
                </div>
            </div>
        </div>
    </section>

    <!-- KONTEN UTAMA -->
    <div class="nw-detail">

        {{-- ISI ARTIKEL --}}
        <article class="nw-article">
            <img class="nw-article-img" src="{{ $artikel->foto_url }}" alt="{{ $artikel->judul }}">

            <div class="nw-article-body">
                @foreach(preg_split('/\R{2,}/', trim($artikel->isi)) as $paragraf)
                    <p>{!! nl2br(e($paragraf)) !!}</p>
                @endforeach
            </div>

            <a href="{{ route('profil.artikel') }}" class="nw-back"><i class="fa-solid fa-arrow-left"></i> Kembali ke daftar artikel</a>
        </article>

        {{-- SIDEBAR --}}
        <aside class="nw-side">
            <div class="nw-widget">
                <h3>Artikel Terbaru</h3>
                @forelse($terbaru as $t)
                    <a href="{{ route('client.artikel.detail', $t->slug) }}" class="nw-side-item">
                        <img src="{{ $t->foto_url }}" alt="" class="{{ $t->foto ? '' : 'nw-noimg' }}" loading="lazy">
                        <span>
                            <strong>{{ $t->judul }}</strong>
                            <small>{{ $t->tanggal?->locale('id')->translatedFormat('d F Y') }}</small>
                        </span>
                    </a>
                @empty
                    <p class="nw-side-empty">Belum ada artikel lain.</p>
                @endforelse
            </div>

            <div class="nw-widget">
                <h3>Terpopuler</h3>
                @foreach($populer as $i => $p)
                    <a href="{{ route('client.artikel.detail', $p->slug) }}" class="nw-side-item nw-rank-item">
                        <span class="nw-rank">{{ $i + 1 }}</span>
                        <span>
                            <strong>{{ $p->judul }}</strong>
                            <small><i class="fa-regular fa-eye"></i> {{ $p->views ?? 0 }} kali dilihat</small>
                        </span>
                    </a>
                @endforeach
            </div>
        </aside>

    </div>
@endsection

@push('scripts')
<script>
    // Tombol salin link artikel
    (function () {
        var btn = document.getElementById('copyLink');
        if (!btn || !navigator.clipboard) return;
        btn.addEventListener('click', function () {
            navigator.clipboard.writeText(window.location.href).then(function () {
                btn.innerHTML = '<i class="fa-solid fa-check"></i>';
                setTimeout(function () { btn.innerHTML = '<i class="fa-solid fa-link"></i>'; }, 1800);
            });
        });
    })();
</script>
@endpush
