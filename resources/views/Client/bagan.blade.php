@extends('Client.layouts.app')

@section('title')Bagan Struktural - Dinas Lingkungan Hidup@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bagan.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bagan-chart.css') }}">
@endpush

@section('content')
    <!-- BANNER SUB-MENU -->
    <section class="page-banner" >
        <div class="banner-content">
            <nav class="breadcrumb">
                <span class="breadcrumb-line"></span>
                <a href="{{ url('/Dashboard') }}">Beranda</a>
                <span class="divider">/</span>
                <a href="#">Profil</a>
                <span class="divider">/</span>
                <span class="active">Bagan Struktural</span>
            </nav>
            <h1 class="page-title">Bagan Struktural</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA: BAGAN STRUKTUR ORGANISASI -->
    <section class="page-content-section">
        <div class="content-card ob-wide">
            <div class="card-header-title mb-4 text-center">
                <h2>Bagan Struktur Organisasi <br> Dinas Lingkungan Hidup Kabupaten Majalengka</h2>
            </div>

            @php
                $hasData = $leader || $sekretaris || $fungsionalDinas->count() || $sekretariat->count() || $bidangs->count();
            @endphp

            @if($hasData)
            <p class="ob-hint">Geser ke samping untuk melihat bagan lengkap <i class="fa-solid fa-arrows-left-right"></i></p>
            <div class="ob-scroll">
                <div class="ob-stage">
                    <div class="ob-chart">

                        {{-- 1. KEPALA DINAS --}}
                        @if($leader)
                        <div class="ob-top">
                            @include('Client.partials.bagan-node', ['item' => $leader, 'variant' => 'ob-leader'])
                        </div>
                        @endif

                        {{-- 2. BARIS TENGAH: Kelompok Fungsional (kiri) & Sekretaris (kanan) --}}
                        @if($fungsionalDinas->count() || $sekretaris || $sekretariat->count())
                        <div class="ob-mid">
                            <div class="ob-mid-left">
                                @if($fungsionalDinas->count())
                                <div class="ob-hrow ob-to-right">
                                    <div class="ob-group">
                                        <div class="ob-node-head">Kelompok Jabatan Fungsional</div>
                                        <div class="ob-group-body">
                                            @foreach($fungsionalDinas as $f)
                                            <div class="ob-chip">
                                                <div class="ob-name">{{ $f->name }}</div>
                                                <div class="ob-nip">NIP: {{ $f->nip }}</div>
                                                <div class="ob-chip-pos">{{ $f->position }}</div>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                @endif
                            </div>

                            <div class="ob-mid-right">
                                @if($sekretaris)
                                <div class="ob-hrow ob-to-left">
                                    @include('Client.partials.bagan-node', ['item' => $sekretaris])
                                </div>
                                @endif

                                @if($sekretariat->count())
                                <div class="ob-stem"></div>
                                <div class="ob-subtree">
                                    @foreach($sekretariat as $s)
                                    <div class="ob-sub">
                                        <span class="ob-stub"></span>
                                        @include('Client.partials.bagan-node', ['item' => $s])
                                    </div>
                                    @endforeach
                                </div>
                                @endif
                            </div>
                        </div>
                        @endif

                        {{-- 3. BARIS BIDANG (+ fungsional di bawah tiap bidang) --}}
                        @if($bidangs->count())
                        <div class="ob-bidang-row">
                            @foreach($bidangs as $b)
                            <div class="ob-bidang-col">
                                <span class="ob-stub"></span>
                                @include('Client.partials.bagan-node', ['item' => $b])

                                @php $kids = $fungsionalBidang->get((string) $b->_id, collect()); @endphp
                                @if($kids->count())
                                <div class="ob-kids">
                                    @foreach($kids as $k)
                                        @include('Client.partials.bagan-node', ['item' => $k, 'variant' => 'ob-fungsional'])
                                    @endforeach
                                </div>
                                @endif
                            </div>
                            @endforeach
                        </div>
                        @endif

                    </div>
                </div>
            </div>
            @else
                <p class="text-center text-muted">Belum ada data bagan struktur yang diinput melalui panel admin.</p>
            @endif
        </div>
    </section>
@endsection
