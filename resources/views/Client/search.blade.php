@extends('Client.layouts.app')

@section('title') {{ $q === '' ? 'Pencarian' : 'Hasil Pencarian: ' . $q }} - Dinas Lingkungan Hidup @endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fasilitas.css') }}">
    <link rel="stylesheet" href="{{ asset('css/berita-list.css') }}">
    <link rel="stylesheet" href="{{ asset('css/search.css') }}">
@endpush

@section('content')
    <!-- BANNER / HERO -->
    <section class="page-banner" >
        <div class="banner-content">
            <nav class="breadcrumb">
                <span class="breadcrumb-line"></span>
                <a href="{{ url('/Dashboard') }}">Beranda</a>
                <span class="divider">/</span>
                <span class="active">Pencarian</span>
            </nav>
            <h1 class="page-title">Pencarian</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA -->
    <section class="nw-section">
        <div class="nw-container">

            <form method="GET" action="{{ route('client.search') }}" class="nw-toolbar" role="search">
                <div class="nw-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Cari berita, artikel, layanan, dokumen, atau FAQ..." aria-label="Kata kunci pencarian" autofocus>
                </div>
                <button type="submit" class="nw-btn-view">Cari</button>
            </form>

            @if($q === '')
                <div class="nw-empty">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <p>Masukkan kata kunci untuk mencari informasi di website DLH.</p>
                </div>
            @elseif($total === 0)
                <div class="nw-empty">
                    <i class="fa-regular fa-folder-open"></i>
                    <p>Tidak ditemukan hasil untuk kata kunci <strong>"{{ $q }}"</strong>.</p>
                    <p class="sr-hint">Coba kata kunci lain, misalnya: sampah, AMDAL, dokumen, atau layanan.</p>
                </div>
            @else
                <p class="sr-summary">
                    Ditemukan <strong>{{ $total }}</strong> hasil untuk <strong>"{{ $q }}"</strong>
                </p>

                @foreach($results as $label => $group)
                    <section class="sr-group">
                        <div class="sr-group-head">
                            <h2>
                                <i class="fa-solid {{ $group['icon'] }}"></i>
                                {{ $label }}
                                <span class="sr-count">{{ count($group['items']) }}</span>
                            </h2>
                            @if(!empty($group['more_url']))
                                <a href="{{ $group['more_url'] }}" class="sr-more">
                                    Lihat semua di {{ $label }} <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            @endif
                        </div>

                        <div class="sr-list">
                            @foreach($group['items'] as $item)
                                <a href="{{ $item['url'] }}" class="sr-item">
                                    <span class="sr-item-icon"><i class="fa-solid {{ $item['icon'] }}"></i></span>
                                    <span class="sr-item-body">
                                        <strong>{{ $item['title'] }}</strong>
                                        @if($item['excerpt'] !== '')
                                            <span class="sr-excerpt">{{ $item['excerpt'] }}</span>
                                        @endif
                                        @if($item['meta'] !== '')
                                            <small>{{ $item['meta'] }}</small>
                                        @endif
                                    </span>
                                    <i class="fa-solid fa-arrow-right sr-arrow"></i>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            @endif

        </div>
    </section>
@endsection
