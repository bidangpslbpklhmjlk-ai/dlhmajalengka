@extends('Client.layouts.app')

@section('title')Dokumen - Dinas Lingkungan Hidup@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fasilitas.css') }}">
    <link rel="stylesheet" href="{{ asset('css/berita-list.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dokumen.css') }}">
@endpush

@section('content')
    <!-- BANNER / HERO -->
    <section class="page-banner" >
        <div class="banner-content">
            <nav class="breadcrumb">
                <span class="breadcrumb-line"></span>
                <a href="{{ url('/Dashboard') }}">Beranda</a>
                <span class="divider">/</span>
                <span class="active">Dokumen</span>
            </nav>
            <h1 class="page-title">Dokumen</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA -->
    <section class="nw-section">
        <div class="nw-container">

            {{-- Pencarian, filter kategori & jumlah data --}}
            <form method="GET" action="{{ route('client.dokumen') }}" class="nw-toolbar">
                <div class="nw-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari judul atau nomor dokumen...">
                </div>
                <label class="nw-perpage">
                    Kategori:
                    <select name="kategori" onchange="this.form.submit()">
                        <option value="">Semua</option>
                        @foreach($kategoriList as $k)
                            <option value="{{ $k }}" {{ $kategori === $k ? 'selected' : '' }}>{{ $k }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="nw-perpage">
                    Tampilkan:
                    <select name="per_page" onchange="this.form.submit()">
                        @foreach([10, 20, 50] as $n)
                            <option value="{{ $n }}" {{ $perPage === $n ? 'selected' : '' }}>{{ $n }} data</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="nw-btn-view">Cari</button>
            </form>

            @if($dokumens->count())
                <p class="dk-info">Menampilkan <strong>{{ $dokumens->firstItem() }}-{{ $dokumens->lastItem() }}</strong> dari <strong>{{ $dokumens->total() }}</strong> dokumen</p>

                <div class="dk-card">
                    <table class="dk-table">
                        <thead>
                            <tr>
                                <th class="dk-no">No</th>
                                <th>Dokumen</th>
                                <th>Kategori</th>
                                <th class="dk-center">Tahun</th>
                                <th>Ukuran</th>
                                <th class="dk-center">Diunduh</th>
                                <th style="text-align:right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($dokumens as $i => $d)
                                <tr>
                                    <td class="dk-no" data-label="No">{{ $dokumens->firstItem() + $i }}</td>
                                    <td class="dk-td-doc" data-label="Dokumen">
                                        <div class="dk-doc">
                                            <span class="dk-icon {{ $d->ikon_warna }}"><i class="fa-solid {{ $d->ikon }}"></i></span>
                                            <div>
                                                <strong>{{ $d->judul }}</strong>
                                                @if($d->nomor || $d->keterangan)
                                                    <small>{{ $d->nomor }}{{ $d->nomor && $d->keterangan ? ' • ' : '' }}{{ $d->keterangan }}</small>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Kategori"><span class="dk-badge">{{ $d->kategori }}</span></td>
                                    <td class="dk-center" data-label="Tahun">{{ $d->tahun }}</td>
                                    <td class="dk-nowrap" data-label="Ukuran"><span>{{ $d->ukuran_format }} <small style="color:#8a97a8">{{ strtoupper($d->ekstensi) }}</small></span></td>
                                    <td class="dk-center" data-label="Diunduh">{{ $d->unduhan ?? 0 }}x</td>
                                    <td class="dk-td-actions" data-label="Aksi">
                                        <div class="dk-actions">
                                            @if($d->isPdf())
                                                <a href="{{ route('client.dokumen.lihat', $d->_id) }}" target="_blank" rel="noopener" class="dk-btn dk-btn-view"><i class="fa-regular fa-eye"></i> Lihat</a>
                                            @endif
                                            <a href="{{ route('client.dokumen.unduh', $d->_id) }}" class="dk-btn dk-btn-dl"><i class="fa-solid fa-download"></i> Unduh</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @include('Client.partials.pagination', ['paginator' => $dokumens])
            @else
                <div class="nw-empty">
                    <i class="fa-regular fa-folder-open"></i>
                    <p>{{ ($q !== '' || $kategori !== '') ? 'Tidak ada dokumen yang cocok dengan pencarian atau filter Anda.' : 'Belum ada dokumen yang dipublikasikan.' }}</p>
                </div>
            @endif

        </div>
    </section>
@endsection
