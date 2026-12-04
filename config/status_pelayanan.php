<?php

use App\Models\Admin;

/*
|--------------------------------------------------------------------------
| Pemetaan Jenis Pelayanan untuk Status Selesai/Belum
|--------------------------------------------------------------------------
| Dipakai oleh StatusPelayananController dan partial status-pelayanan.
| `bidang` dipakai untuk membatasi admin agar hanya mengubah status
| pelayanan yang menjadi wewenangnya. Super admin tetap bisa semua.
*/

return [
    'adiwiyata' => [
        'model'  => \App\Models\PendaftaranAdiwiyata::class,
        'label'  => 'Pembinaan Sekolah Adiwiyata',
        'bidang' => Admin::BIDANG_PPKLH,
    ],
    'penyuluhan' => [
        'model'  => \App\Models\PermohonanPenyuluhan::class,
        'label'  => 'Edukasi dan Penyuluhan Lingkungan Hidup',
        'bidang' => Admin::BIDANG_PPKLH,
    ],
    'penebangan' => [
        'model'  => \App\Models\PermohonanPenebangan::class,
        'label'  => 'Penebangan/Pemangkasan Pohon',
        'bidang' => Admin::BIDANG_PPKLH,
    ],
    'slo-baku-emisi' => [
        'model'  => \App\Models\PermohonanSLO_BakuEmisi::class,
        'label'  => 'SLO Pemenuhan Baku Mutu Emisi',
        'bidang' => Admin::BIDANG_PPKLH,
    ],
    'permohonan-ukl-upl' => [
        'model'  => \App\Models\PermohonanUklUpl::class,
        'label'  => 'Pemeriksaan UKL-UPL',
        'bidang' => Admin::BIDANG_PPLH,
    ],
    'ka-andal' => [
        'model'  => \App\Models\PermohonanKaAndal::class,
        'label'  => 'Pemeriksaan KA Andal',
        'bidang' => Admin::BIDANG_PPLH,
    ],
    'pengangkutan' => [
        'model'  => \App\Models\PengangkutanSampah::class,
        'label'  => 'Pengangkutan Sampah',
        'bidang' => Admin::BIDANG_PSLB3PKLH,
    ],
    'tenaga-kebersihan' => [
        'model'  => \App\Models\TenagaKebersihan::class,
        'label'  => 'Dukungan Tenaga Kebersihan',
        'bidang' => Admin::BIDANG_PSLB3PKLH,
    ],
    'emisi' => [
        'model'  => \App\Models\PermohonanEmisi::class,
        'label'  => 'Persetujuan Teknis Emisi',
        'bidang' => Admin::BIDANG_PSLB3PKLH,
    ],
    'slo-mutu-air' => [
        'model'  => \App\Models\PenerbitanSLO_MutuAir::class,
        'label'  => 'SLO Pemenuhan Baku Mutu Air',
        'bidang' => Admin::BIDANG_PSLB3PKLH,
    ],
    'pendampingan-tps3r' => [
        'model'  => \App\Models\PendampinganTPS3R::class,
        'label'  => 'Pendampingan TPS3R',
        'bidang' => Admin::BIDANG_PSLB3PKLH,
    ],
    'pengelolaan-bank-sampah' => [
        'model'  => \App\Models\PengelolaanBankSampah::class,
        'label'  => 'Pengelolaan Bank Sampah dan TPS3R',
        'bidang' => Admin::BIDANG_PSLB3PKLH,
    ],
    'slo-limbah-b3' => [
        'model'  => \App\Models\PermohonanSloPengumpulanLimbahB3::class,
        'label'  => 'SLO Pengumpulan/Pemanfaatan Limbah B3',
        'bidang' => Admin::BIDANG_PSLB3PKLH,
    ],
];
