<?php

/*
|--------------------------------------------------------------------------
| Daftar Menu Admin (satu sumber untuk Sidebar & Dashboard)
|--------------------------------------------------------------------------
| Untuk menambah menu/modul baru cukup tambahkan satu baris di grup yang sesuai.
|
| key      : kode unik, dipakai untuk menandai menu aktif -> @include('Admin.partials.sidebar', ['active' => 'key'])
| label    : nama menu di sidebar
| title    : nama singkat di kartu dashboard (default: label)
| icon     : kelas Bootstrap Icons
| route    : nama route halaman admin
| model    : class Model; jumlah datanya otomatis dihitung dari database
| exclude_draft : true jika data berstatus "Draf" tidak boleh dihitung
| satuan   : kata satuan di kartu dashboard (Berita, Foto, Permohonan, dst.)
*/

return [

    'profil' => [
        'label' => 'Profil',
        'icon'  => 'bi-journal-text',
        'items' => [
            ['key' => 'bagan',   'label' => 'Struktur Organisasi', 'icon' => 'bi-diagram-3',      'route' => 'admin.bagan.index',   'model' => \App\Models\BaganStruktur::class, 'satuan' => 'Data'],
            ['key' => 'inovasi', 'label' => 'Inovasi',             'icon' => 'bi-lightbulb-fill', 'route' => 'admin.inovasi.index', 'model' => \App\Models\Inovasi::class,       'satuan' => 'Inovasi'],
        ],
    ],

    'informasi' => [
        'label' => 'Informasi',
        'icon'  => 'bi-newspaper',
        'items' => [
            ['key' => 'berita',  'label' => 'Berita',  'icon' => 'bi-newspaper',       'route' => 'admin.berita',        'model' => \App\Models\Berita::class,  'satuan' => 'Berita'],
            ['key' => 'artikel', 'label' => 'Artikel', 'icon' => 'bi-file-text-fill',  'route' => 'admin.artikel.index', 'model' => \App\Models\Artikel::class, 'satuan' => 'Artikel'],
        ],
    ],

    'galeri' => [
        'label' => 'Galeri',
        'icon'  => 'bi-images',
        'items' => [
            ['key' => 'foto',  'label' => 'Foto Kegiatan',  'icon' => 'bi-camera-fill',       'route' => 'admin.galeri.foto.index',  'model' => \App\Models\GaleriFoto::class,  'satuan' => 'Foto'],
            ['key' => 'video', 'label' => 'Video Kegiatan', 'icon' => 'bi-camera-video-fill', 'route' => 'admin.galeri.video.index', 'model' => \App\Models\GaleriVideo::class, 'satuan' => 'Video'],
        ],
    ],

    'dokumen' => [
        'label' => 'Dokumen',
        'icon'  => 'bi-folder-plus',
        'items' => [
            ['key' => 'dokumen', 'label' => 'Dokumen', 'icon' => 'bi-folder-plus', 'route' => 'admin.dokumen.index', 'model' => \App\Models\Dokumen::class, 'satuan' => 'Dokumen'],
        ],
    ],

    'pelayanan' => [
        'label' => 'Pelayanan',
        'icon'  => 'bi-headset',
        'items' => [
            ['key' => 'adiwiyata',               'label' => 'Pembinaan Sekolah Adiwiyata',                  'title' => 'Adiwiyata',            'icon' => 'bi-mortarboard-fill',   'route' => 'admin.adiwiyata.index',               'model' => \App\Models\PendaftaranAdiwiyata::class,              'satuan' => 'Permohonan', 'bidang' => \App\Models\Admin::BIDANG_PPKLH],
            ['key' => 'penyuluhan',              'label' => 'Edukasi dan Penyuluhan Lingkungan Hidup',      'title' => 'Penyuluhan',           'icon' => 'bi-megaphone-fill',     'route' => 'admin.penyuluhan.index',              'model' => \App\Models\PermohonanPenyuluhan::class,              'satuan' => 'Permohonan', 'bidang' => \App\Models\Admin::BIDANG_PPKLH],
            ['key' => 'penebangan',              'label' => 'Permohonan Penebangan/Pemangkasan Pohon',      'title' => 'Penebangan Pohon',     'icon' => 'bi-tree-fill',          'route' => 'admin.penebangan.index',              'model' => \App\Models\PermohonanPenebangan::class,              'satuan' => 'Permohonan', 'bidang' => \App\Models\Admin::BIDANG_PPKLH],
            ['key' => 'pengangkutan',            'label' => 'Permohonan Pengangkutan Sampah',               'title' => 'Pengangkutan Sampah',  'icon' => 'bi-truck',              'route' => 'admin.pengangkutan.index',            'model' => \App\Models\PengangkutanSampah::class,                'satuan' => 'Permohonan', 'bidang' => \App\Models\Admin::BIDANG_PSLB3PKLH],
            ['key' => 'tenaga-kebersihan',       'label' => 'Permohonan Dukungan Tenaga Kebersihan',        'title' => 'Tenaga Kebersihan',    'icon' => 'bi-people-fill',        'route' => 'admin.tenaga-kebersihan.index',       'model' => \App\Models\TenagaKebersihan::class,                  'satuan' => 'Permohonan', 'bidang' => \App\Models\Admin::BIDANG_PSLB3PKLH],
            ['key' => 'emisi',                   'label' => 'Persetujuan Teknis Emisi',                     'title' => 'Persetujuan Emisi',    'icon' => 'bi-cloud-haze2-fill',   'route' => 'admin.emisi.index',                   'model' => \App\Models\PermohonanEmisi::class,                   'satuan' => 'Permohonan', 'exclude_draft' => true, 'bidang' => \App\Models\Admin::BIDANG_PSLB3PKLH],
            ['key' => 'slo-mutu-air',            'label' => 'SLO Pemenuhan Baku Mutu Air',                  'title' => 'SLO Mutu Air',         'icon' => 'bi-droplet-fill',       'route' => 'admin.slo-mutu-air.index',            'model' => \App\Models\PenerbitanSLO_MutuAir::class,             'satuan' => 'Permohonan', 'bidang' => \App\Models\Admin::BIDANG_PSLB3PKLH],
            ['key' => 'slo-baku-emisi',          'label' => 'SLO Pemenuhan Baku Mutu Emisi',                'title' => 'SLO Baku Emisi',       'icon' => 'bi-wind',               'route' => 'admin.slo-baku-emisi.index',          'model' => \App\Models\PermohonanSLO_BakuEmisi::class,           'satuan' => 'Permohonan', 'exclude_draft' => true, 'bidang' => \App\Models\Admin::BIDANG_PPKLH],
            ['key' => 'pendampingan-tps3r',      'label' => 'Pendampingan Pembangunan/Pengelolaan TPS3R',   'title' => 'Pendampingan TPS3R',   'icon' => 'bi-recycle',            'route' => 'admin.pendampingan-tps3r.index',      'model' => \App\Models\PendampinganTPS3R::class,                 'satuan' => 'Permohonan', 'bidang' => \App\Models\Admin::BIDANG_PSLB3PKLH],
            ['key' => 'pengelolaan-bank-sampah', 'label' => 'Pengelolaan Bank Sampah dan TPS3R',            'title' => 'Bank Sampah & TPS3R',  'icon' => 'bi-bag-check-fill',     'route' => 'admin.pengelolaan-bank-sampah.index', 'model' => \App\Models\PengelolaanBankSampah::class,             'satuan' => 'Permohonan', 'bidang' => \App\Models\Admin::BIDANG_PSLB3PKLH],
            ['key' => 'permohonan-ukl-upl',      'label' => 'Permohonan Pemeriksaan UKL-UPL',               'title' => 'UKL-UPL',              'icon' => 'bi-file-earmark-check', 'route' => 'admin.permohonan-ukl-upl.index',      'model' => \App\Models\PermohonanUklUpl::class,                  'satuan' => 'Permohonan', 'exclude_draft' => true, 'bidang' => \App\Models\Admin::BIDANG_PPLH],
            ['key' => 'ka-andal',                'label' => 'Permohonan Pemeriksaan KA Andal',              'title' => 'KA Andal',             'icon' => 'bi-file-earmark-text',  'route' => 'admin.ka-andal.index',                'model' => \App\Models\PermohonanKaAndal::class,                 'satuan' => 'Permohonan', 'exclude_draft' => true, 'bidang' => \App\Models\Admin::BIDANG_PPLH],
            ['key' => 'slo-limbah-b3',           'label' => 'SLO Pengumpulan/Pemanfaatan Limbah B3',        'title' => 'SLO Limbah B3',        'icon' => 'bi-radioactive',        'route' => 'admin.slo-limbah-b3.index',           'model' => \App\Models\PermohonanSloPengumpulanLimbahB3::class,  'satuan' => 'Permohonan', 'exclude_draft' => true, 'bidang' => \App\Models\Admin::BIDANG_PSLB3PKLH],
        ],
    ],

];
