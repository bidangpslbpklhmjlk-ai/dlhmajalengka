<?php

namespace App\Models;

use App\Models\Concerns\NotifikasiLayanan;
use MongoDB\Laravel\Eloquent\Model;

class PenerbitanSLO_MutuAir extends Model
{
    use NotifikasiLayanan;

    protected $connection = 'mongodb';
    protected $table = 'penerbitan_slo_mutu_air';

    protected $fillable = [
        'nama_pemohon',
        'nama_usaha_instansi',
        'email',
        'no_hp',
        'alamat',
        'file_nib',
        'file_persetujuan_lingkungan',
        'file_persetujuan_teknis',
        'file_uji_lab',
        'file_sop',
        'file_sertifikat_lab',
        'status',
    ];

    /** Kode berkas => kolom, label, subfolder penyimpanan (semua PDF, maks. 10 MB). */
    public const BERKAS = [
        'nib'        => ['field' => 'file_nib',                    'label' => 'NIB',                    'dir' => 'nib'],
        'lingkungan' => ['field' => 'file_persetujuan_lingkungan', 'label' => 'Persetujuan Lingkungan', 'dir' => 'persetujuan_lingkungan'],
        'teknis'     => ['field' => 'file_persetujuan_teknis',     'label' => 'Persetujuan Teknis',     'dir' => 'persetujuan_teknis'],
        'uji'        => ['field' => 'file_uji_lab',                'label' => 'Hasil Uji Lab',          'dir' => 'uji_lab'],
        'sop'        => ['field' => 'file_sop',                    'label' => 'SOP Air Limbah',         'dir' => 'sop'],
        'sertlab'    => ['field' => 'file_sertifikat_lab',         'label' => 'Sertifikat Lab',         'dir' => 'sertifikat_lab'],
    ];
}
