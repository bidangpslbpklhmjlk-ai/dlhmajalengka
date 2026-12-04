<?php

namespace App\Models;

use App\Models\Concerns\NotifikasiLayanan;
use MongoDB\Laravel\Eloquent\Model;

class PermohonanEmisi extends Model
{
    use NotifikasiLayanan;

    protected $connection = 'mongodb';
    protected $table = 'permohonan_persetujuan_teknis_emisi';

    protected $fillable = [
        // Identitas pemohon & legalitas
        'nama_penanggung_jawab', 'nik', 'email', 'no_hp', 'alamat_ktp',
        'nama_badan_usaha', 'nomor_nib',
        // Informasi lahan & lokasi
        'status_lahan', 'alamat_lokasi', 'latitude', 'longitude',
        // Penapisan / skala dampak
        'jenis_dokumen_lingkungan', 'jenis_dokumen_teknis',
        // Berkas (path di disk privat)
        'file_surat_permohonan', 'file_ktp', 'file_legalitas', 'file_nib',
        'file_bukti_lahan', 'file_dokumen_integrasi', 'file_dokumen_teknis',
        // Pernyataan & status
        'pernyataan_benar', 'tanggal_kirim', 'draft_token', 'status', // status: Draf | Pending
    ];

    /** Aturan: jenis dokumen lingkungan => jenis dokumen teknis emisi yang diizinkan. */
    public const TEKNIS_BY_LINGKUNGAN = [
        'AMDAL'   => 'Kajian Teknis',
        'UKL-UPL' => 'Standar Teknis',
    ];

    public const STATUS_LAHAN = ['Milik Sendiri', 'Sewa', 'Hak Pakai'];

    /** Kode berkas => kolom, label, subfolder, batas ukuran (KB). */
    public const BERKAS = [
        'surat'     => ['field' => 'file_surat_permohonan',  'label' => 'Surat Permohonan',          'dir' => 'surat_permohonan',   'max' => 5120],
        'identitas' => ['field' => 'file_ktp',               'label' => 'KTP Penanggung Jawab',      'dir' => 'ktp',                'max' => 5120],
        'legalitas' => ['field' => 'file_legalitas',         'label' => 'Legalitas Badan Usaha',     'dir' => 'legalitas',          'max' => 5120],
        'nib'       => ['field' => 'file_nib',               'label' => 'NIB',                       'dir' => 'nib',                'max' => 5120],
        'lahan'     => ['field' => 'file_bukti_lahan',       'label' => 'Bukti Penguasaan Lahan',    'dir' => 'bukti_lahan',        'max' => 5120],
        'integrasi' => ['field' => 'file_dokumen_integrasi', 'label' => 'Surat Pernyataan Integrasi','dir' => 'dokumen_integrasi',  'max' => 5120],
        'teknis'    => ['field' => 'file_dokumen_teknis',    'label' => 'Kajian/Standar Teknis',     'dir' => 'dokumen_teknis',     'max' => 10240],
    ];
}
