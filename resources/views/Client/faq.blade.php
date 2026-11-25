@extends('Client.layouts.app')

@section('title')FAQ - Dinas Lingkungan Hidup@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fasilitas.css') }}">
    <link rel="stylesheet" href="{{ asset('css/faq.css') }}">
@endpush

@section('content')
    <!-- BANNER / HERO (class disamakan dengan halaman Dokumen) -->
    <section class="page-banner">
        <div class="banner-content">
            <nav class="breadcrumb">
                <span class="breadcrumb-line"></span>
                <a href="{{ url('/Dashboard') }}">Beranda</a>
                <span class="divider">/</span>
                <span class="active">FAQ</span>
            </nav>
            <h1 class="page-title">FAQ</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA -->
    <section class="faq-page-section">
        <div class="faq-wrapper">
            <div class="faq-card-container">
                <div class="faq-header">
                    <h2>Pertanyaan yang Sering Diajukan</h2>
                    <p class="faq-subtitle">Klik pada kartu pertanyaan untuk memunculkan kartu jawaban di bawahnya.</p>
                </div>

                <!-- PENCARIAN & FILTER KATEGORI -->
                <div class="faq-controls">
                    <input
                        type="text"
                        id="faqSearch"
                        class="faq-search-input"
                        value="{{ request('q') }}"
                        placeholder="Cari pertanyaan atau kata kunci (misal: AMDAL, sampah, pengaduan, PPID)..."
                    >

                    <div class="faq-categories">
                        <button type="button" class="cat-btn active" data-category="all">Semua</button>
                        <button type="button" class="cat-btn" data-category="Perizinan Lingkungan">Perizinan Lingkungan</button>
                        <button type="button" class="cat-btn" data-category="Pengaduan Lingkungan">Pengaduan Lingkungan</button>
                        <button type="button" class="cat-btn" data-category="Pengelolaan Sampah">Pengelolaan Sampah</button>
                        <button type="button" class="cat-btn" data-category="Informasi Publik">Informasi Publik</button>
                        <button type="button" class="cat-btn" data-category="Informasi Pelayanan">Informasi Pelayanan</button>
                    </div>
                </div>

                <!-- DAFTAR DUAL-CARD FAQ -->
                <div class="faq-list" id="faqList">
                    @foreach ($faqs as $index => $faq)
                        <div id="faq-{{ $index }}" class="faq-item {{ $index === 0 ? 'active' : '' }}" data-category="{{ $faq['category'] }}">
                            <!-- CARD 1: PERTANYAAN -->
                            <div class="sub-content-card" onclick="toggleFaq(this)">
                                <div class="question-wrapper">
                                    <span class="faq-badge">{{ $faq['category'] }}</span>
                                    <p class="question-text">{{ $faq['question'] }}</p>
                                </div>
                                <span class="faq-icon">&#9662;</span>
                            </div>

                            <!-- CARD 2: JAWABAN (Muncul terpisah di bawah Card 1) -->
                            <div class="down-card">
                                <div class="answer-wrapper">
                                    <span class="answer-label">Jawaban</span>
                                    <p>{{ $faq['answer'] }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <div id="faqEmpty" class="faq-empty" style="display: none;">
                        Pertanyaan tidak ditemukan. Silakan gunakan kata kunci atau kategori lain.
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/faq.js') }}"></script>
@endpush