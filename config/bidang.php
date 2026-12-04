<?php

/*
|--------------------------------------------------------------------------
| Pemetaan Bidang & Layanan
|--------------------------------------------------------------------------
| Dipakai untuk:
| - membatasi menu/akses admin sesuai bidang;
| - menentukan ke mana notifikasi permohonan baru dikirim.
|
| role super_admin melihat semua layanan; role lainnya hanya melihat
| layanan dengan nilai `bidang` yang sama.
*/

return [

    'roles' => [
        \App\Models\Admin::ROLE_SUPER_ADMIN => ['label' => 'Super Admin', 'bidang' => null],
        \App\Models\Admin::BIDANG_PPLH      => ['label' => 'PPLH', 'bidang' => 'PPLH'],
        \App\Models\Admin::BIDANG_PPKLH     => ['label' => 'PPKLH', 'bidang' => 'PPKLH'],
        \App\Models\Admin::BIDANG_PSLB3PKLH => ['label' => 'PSLB3PKLH', 'bidang' => 'PSLB3PKLH'],
    ],

    'layanan' => [
        // PPLH
        \App\Models\PermohonanKaAndal::class => [
            'bidang' => \App\Models\Admin::BIDANG_PPLH,
            'label'  => 'Pemeriksaan Kerangka Acuan AMDAL',
            'route'  => 'admin.ka-andal.index',
        ],
        \App\Models\PermohonanUklUpl::class => [
            'bidang' => \App\Models\Admin::BIDANG_PPLH,
            'label'  => 'Permohonan Pemerkasaan UKL-UPL',
            'route'  => 'admin.permohonan-ukl-upl.index',
        ],

        // PPKLH
        \App\Models\PendaftaranAdiwiyata::class => [
            'bidang' => \App\Models\Admin::BIDANG_PPKLH,
            'label'  => 'Pembinaan Sekolah Adiwiyata',
            'route'  => 'admin.adiwiyata.index',
        ],
        \App\Models\PermohonanPenyuluhan::class => [
            'bidang' => \App\Models\Admin::BIDANG_PPKLH,
            'label'  => 'Edukasi Penyuluhan Lingkungan Hidup',
            'route'  => 'admin.penyuluhan.index',
        ],
        \App\Models\PermohonanPenebangan::class => [
            'bidang' => \App\Models\Admin::BIDANG_PPKLH,
            'label'  => 'Penebangan/Pemangkasan Pohon',
            'route'  => 'admin.penebangan.index',
        ],
        \App\Models\PermohonanSLO_BakuEmisi::class => [
            'bidang' => \App\Models\Admin::BIDANG_PPKLH,
            'label'  => 'SLO Pemenuhan Baku Mutu Emisi',
            'route'  => 'admin.slo-baku-emisi.index',
        ],

        // PSLB3PKLH
        \App\Models\PengangkutanSampah::class => [
            'bidang' => \App\Models\Admin::BIDANG_PSLB3PKLH,
            'label'  => 'Pengangkutan Sampah',
            'route'  => 'admin.pengangkutan.index',
        ],
        \App\Models\TenagaKebersihan::class => [
            'bidang' => \App\Models\Admin::BIDANG_PSLB3PKLH,
            'label'  => 'Permohonan Dukungan Tenaga Kebersihan',
            'route'  => 'admin.tenaga-kebersihan.index',
        ],
        \App\Models\PermohonanEmisi::class => [
            'bidang' => \App\Models\Admin::BIDANG_PSLB3PKLH,
            'label'  => 'Persetujuan Teknis Emisi Udara',
            'route'  => 'admin.emisi.index',
        ],
        \App\Models\PenerbitanSLO_MutuAir::class => [
            'bidang' => \App\Models\Admin::BIDANG_PSLB3PKLH,
            'label'  => 'SLO Pemenuhan Baku Mutu Air Limbah',
            'route'  => 'admin.slo-mutu-air.index',
        ],
        \App\Models\PendampinganTPS3R::class => [
            'bidang' => \App\Models\Admin::BIDANG_PSLB3PKLH,
            'label'  => 'Pendampingan Pembangunan/Pengelolaan TPS3R',
            'route'  => 'admin.pendampingan-tps3r.index',
        ],
        \App\Models\PengelolaanBankSampah::class => [
            'bidang' => \App\Models\Admin::BIDANG_PSLB3PKLH,
            'label'  => 'Pengelolaan Bank Sampah dan TPS3R',
            'route'  => 'admin.pengelolaan-bank-sampah.index',
        ],
        \App\Models\PermohonanSloPengumpulanLimbahB3::class => [
            'bidang' => \App\Models\Admin::BIDANG_PSLB3PKLH,
            'label'  => 'SLO Pengumpulan/Pemanfaatan Limbah B3',
            'route'  => 'admin.slo-limbah-b3.index',
        ],
    ],
];
