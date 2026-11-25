@extends('Client.layouts.app')

@section('title'){{ $inovasi->judul }} - Dinas Lingkungan Hidup@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fasilitas.css') }}">
    <link rel="stylesheet" href="{{ asset('css/berita-list.css') }}">
@endpush

@section('content')
    <!-- BANNER / HERO -->
    <section class="nw-hero">
        <div class="nw-hero-bg" style="background-image: url('{{ $inovasi->foto_url }}');"></div>
        <div class="nw-hero-inner">
            <nav class="nw-crumb">
                <a href="{{ url('/Dashboard') }}">Beranda</a>
                <span>/</span>
                <a href="{{ route('client.inovasi') }}">Inovasi</a>
                <span>/</span>
                <span class="current">{{ \Illuminate\Support\Str::limit($inovasi->judul, 60) }}</span>
            </nav>

            <h1>{{ $inovasi->judul }}</h1>

            <div class="nw-hero-meta">
                <span><i class="fa-regular fa-calendar"></i> {{ $inovasi->tanggal?->locale('id')->translatedFormat('l, d F Y') }}</span>
                <span><i class="fa-regular fa-user"></i> {{ $inovasi->penulis }}</span>
                <span><i class="fa-regular fa-eye"></i> {{ $inovasi->views ?? 0 }}</span>

                <div class="nw-share">
                    <span>Bagikan ke</span>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="noopener" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="https://twitter.com/intent/tweet?url={{ urlencode(url()->current()) }}&text={{ urlencode($inovasi->judul) }}" target="_blank" rel="noopener" title="Twitter / X"><i class="fa-brands fa-twitter"></i></a>
                    <a href="https://wa.me/?text={{ urlencode($inovasi->judul . ' ' . url()->current()) }}" target="_blank" rel="noopener" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                    <button type="button" id="copyLink" title="Salin link"><i class="fa-solid fa-link"></i></button>
                </div>
            </div>
        </div>
    </section>

    <!-- KONTEN UTAMA -->
    <div class="nw-detail" style="max-width: 920px; grid-template-columns: minmax(0, 1fr);">

        {{-- ISI INOVASI --}}
        <article class="nw-article">
            <img class="nw-article-img" src="{{ $inovasi->foto_url }}" alt="{{ $inovasi->judul }}">

            <div class="nw-article-body">
                @foreach(preg_split('/\R{2,}/', trim($inovasi->isi)) as $paragraf)
                    <p>{!! nl2br(e($paragraf)) !!}</p>
                @endforeach
            </div>

            <a href="{{ route('client.inovasi') }}" class="nw-back"><i class="fa-solid fa-arrow-left"></i> Kembali ke daftar inovasi</a>
        </article>
    </div>
@endsection

@push('scripts')
<script>
    // Tombol salin link inovasi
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
