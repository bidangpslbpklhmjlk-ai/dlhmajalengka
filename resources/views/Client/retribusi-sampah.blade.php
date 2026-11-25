@extends('Client.layouts.app')

@section('title')Pembayaran Retribusi Sampah Kebersihan Lingkungan - Dinas Lingkungan Hidup@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/visi-misi.css') }}">
@endpush

@section('content')
    <!-- BANNER SUB-MENU (BACKGROUND GAMBAR HANYA DI BANNER) -->
   <section class="page-banner" >
        <div class="banner-content">
            <!-- Path / Breadcrumb (Diperbarui: Beranda / Profil / Sejarah) -->
            <nav class="breadcrumb">
                <span class="breadcrumb-line"></span>
                <a hhref="{{ url('/Dashboard') }}">Beranda</a>
                <span class="divider">/</span>
                <a href="{{ route('pelayanan.index') }}">Pelayanan</a>
                <span class="divider">/</span>
                <span class="active">Pembayaran Retribusi Sampah Kebersihan Lingkungan</span>
            </nav>
            <h1 class="page-title">Pembayaran Retribusi Sampah Kebersihan Lingkungan</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Pembayaran Retribusi Sampah Kebersihan Lingkungan</h2>
                
            </div>
            
    
            <div class="card-body-content">
                <p>Pembayaran Retribusi Kebersihan Lingkungan adalah pembayaran atas jasa pelayanan kebersihan yang disediakan pemerintah daerah. Pembayaran ini berupa pungutan daerah yang dikenakan kepada orang pribadi atau badan yang menerima manfaat layanan tersebut atau yang telah melakukan MOU dengan pihak Dinas Lingkungan Hidup </p>
                <h2>Persyaratan</h2>
                    <ol class="custom-numbered-list">
                        <li><p>Penerima layanan memiliki MOU dengan Dinas Lingkungan Hidup terkait dengan Pelayanan Pengangkutan Sampah.</p></li>
                        <li><p>Pelayanan pengangkutan sampah dilaksanakan sesuai aturan yang disepakati.</p></li>
                    </ol>
               
                <h2>Prosedur Pelaksanaan</h2>
                   <ol class="custom-numbered-list">
                        <li><p>Petugas pengadministrasi penerimaan mengambil karcis ke Bapenda untuk 1 (satu) tahun.</p></li>
                        <li><p>Karcis diserahkan kepada petugas retribusi masing-masing wilayah sesuai dengan jumlahnya dan dicatat oleh Petugas karcis.</p></li>
                        <li><p>Pemungut retribusi memungut jasa pelayanan kesetiap obyek Retribusi sesuai dengan bersaran tarif Retribusi.</p></li>
                        <li><p> Selanjutnya setelah uang retribusi terkumpul, dicatat oleh pemungut dan langsung diserahkan ke Kas Daerah melalui Bank yang ditunjuk</p></li>
                        <li><p>Pemungut Retribusi melaporkan ke Pengadministrasi penerimaan dan menyetorkan bukti setoran dari Bank.</p></li>
                        <li><p> Pengadministrasi penerimaan mencatat, membukukan dan melaporkan ke Bendahara pengeluaran Sub Bagian Keuangan dan PEP Dinas Lingkungan Hidup.</p></li>
                        <li><p>Bendahara Pengeluaran menyampaiakan laporan ke BAPENDA setiap bulan.</p></li>
                    </ol>
                              
    </section>
@endsection
