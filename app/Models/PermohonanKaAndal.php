<?php

namespace App\Models;

use App\Models\Concerns\NotifikasiLayanan;
use MongoDB\Laravel\Eloquent\Model;

class PermohonanKaAndal extends Model
{
    use NotifikasiLayanan;

    protected $connection = 'mongodb';
    protected $table = 'permohonan_pemeriksaan_ka_andal';

    protected $fillable = [
        // Data pemrakarsa & kegiatan
        'nama_penanggung_jawab', 'email', 'no_hp', 'nama_kegiatan', 'alamat_lokasi', 'nomor_nib', 'webgis_url',
        // Berkas tunggal
        'file_pkkpr', 'file_justifikasi_pippib', 'file_justifikasi_kawasan_lindung', 'file_justifikasi_persetujuan_awal',
        'file_lpjp', 'file_cv_penyusun', 'file_formulir_ka', 'file_penapisan_oss', 'file_sppl_oss', 'file_nib_oss',
        'file_pernyataan_perencanaan', 'file_surat_permohonan',
        // Berkas banyak (array berisi path + nama asli)
        'file_sertifikasi_penyusun', 'file_peta', 'file_pengumuman_konsultasi', 'file_lampiran',
        // Pernyataan & status
        'pernyataan_benar', 'tanggal_kirim', 'draft_token', 'status', // status: Draf | Pending
    ];

    /** Nomor persyaratan (sesuai Buku Menu A.4) => judul bagian. */
    public const SEKSI = [
        '1'  => 'PKKPR / PKKPRL / Analisis Status Fungsi Kawasan Hutan atau IPPKH',
        '2'  => 'Justifikasi / Bukti Kesesuaian Lokasi dengan PIPPIB',
        '3'  => 'Justifikasi / Bukti Kesesuaian Lokasi dengan Kawasan Lindung',
        '4'  => 'Justifikasi / Bukti Persetujuan Awal Rencana Usaha dan/atau Kegiatan',
        '5'  => 'Bukti Tanda Register LPJP / Surat Pembentukan Tim Penyusun Amdal',
        '6'  => 'Bukti Sertifikasi Kompetensi Penyusun KA',
        '7'  => 'Peta dan Webgis',
        '8'  => 'Bukti Pengumuman di Media Massa dan Konsultasi Publik',
        '9'  => 'CV Penyusun Amdal',
        '10' => 'Formulir Kerangka Acuan (KA) Andal',
        '11' => 'Lampiran Lainnya',
        '12' => 'Hasil Penapisan OSS',
        '13' => 'Dokumen SPPL dari OSS',
        '14' => 'Dokumen NIB dari OSS',
        '15' => 'Surat Pernyataan Tahap Perencanaan',
        '16' => 'Surat Permohonan Pemeriksaan Dokumen',
    ];

    /**
     * Kode => nomor bagian, kolom, label, label singkat (admin), subfolder, batas ukuran per berkas (KB), wajib?,
     * keterangan, tautan. Kolom bertanda 'multiple' menerima banyak berkas (maks_berkas); 'mimes' bawaan pdf.
     */
    public const BERKAS = [
        'pkkpr'       => ['no' => '1',  'field' => 'file_pkkpr', 'label' => 'PKKPR / PKKPRL / Analisis Status Fungsi Kawasan Hutan atau IPPKH', 'singkat' => 'PKKPR', 'dir' => 'pkkpr', 'max' => 5120, 'wajib' => true, 'hint' => 'Izin Pinjam Pakai Kawasan Hutan (IPPKH) bila kegiatan berada di kawasan hutan.', 'link' => ['teks' => 'Buka OSS (oss.go.id)', 'catatan' => 'Belum punya PKKPR? Ajukan melalui OSS.']],
        'pippib'      => ['no' => '2',  'field' => 'file_justifikasi_pippib', 'label' => 'Justifikasi / Bukti Kesesuaian Lokasi dengan PIPPIB', 'singkat' => 'PIPPIB', 'dir' => 'justifikasi_pippib', 'max' => 5120, 'wajib' => true, 'hint' => null],
        'lindung'     => ['no' => '3',  'field' => 'file_justifikasi_kawasan_lindung', 'label' => 'Justifikasi / Bukti Kesesuaian Lokasi dengan Kawasan Lindung', 'singkat' => 'Kawasan Lindung', 'dir' => 'justifikasi_kawasan_lindung', 'max' => 5120, 'wajib' => true, 'hint' => null],
        'awal'        => ['no' => '4',  'field' => 'file_justifikasi_persetujuan_awal', 'label' => 'Justifikasi / Bukti Persetujuan Awal Rencana Usaha dan/atau Kegiatan', 'singkat' => 'Persetujuan Awal', 'dir' => 'justifikasi_persetujuan_awal', 'max' => 5120, 'wajib' => true, 'hint' => null],
        'lpjp'        => ['no' => '5',  'field' => 'file_lpjp', 'label' => 'Bukti Register LPJP / Surat Pembentukan Tim Penyusun Amdal', 'singkat' => 'LPJP / Tim Penyusun', 'dir' => 'lpjp', 'max' => 5120, 'wajib' => true, 'hint' => 'Surat pembentukan tim dari pemrakarsa, atau bukti register LPJP.'],
        'sertifikasi' => ['no' => '6',  'field' => 'file_sertifikasi_penyusun', 'label' => 'Sertifikat Kompetensi Penyusun KA', 'singkat' => 'Sertifikasi Penyusun', 'dir' => 'sertifikasi_penyusun', 'max' => 5120, 'wajib' => true, 'multiple' => true, 'maks_berkas' => 5, 'hint' => 'Minimal 1 orang KTPA dan 2 orang ATPA. Pilih semua sertifikat sekaligus (maksimal 5 berkas).'],
        'peta'        => ['no' => '7',  'field' => 'file_peta', 'label' => 'Berkas Peta', 'singkat' => 'Peta', 'dir' => 'peta', 'max' => 20480, 'wajib' => true, 'multiple' => true, 'maks_berkas' => 20, 'mimes' => 'pdf,zip', 'hint' => 'Pilih semua berkas peta sekaligus (maksimal 20 berkas, 20 MB per berkas). Format PDF atau ZIP.'],
        'pengumuman'  => ['no' => '8',  'field' => 'file_pengumuman_konsultasi', 'label' => 'Bukti Pengumuman, Konsultasi Publik, dan Penugasan Wakil Masyarakat', 'singkat' => 'Pengumuman & Konsultasi Publik', 'dir' => 'pengumuman_konsultasi', 'max' => 10240, 'wajib' => true, 'multiple' => true, 'maks_berkas' => 10, 'hint' => 'Bukti pengumuman di media massa, konsultasi publik yang telah dilakukan, dan penugasan wakil masyarakat untuk rapat komisi (maksimal 10 berkas).'],
        'cv'          => ['no' => '9',  'field' => 'file_cv_penyusun', 'label' => 'CV Penyusun Amdal', 'singkat' => 'CV Penyusun', 'dir' => 'cv_penyusun', 'max' => 5120, 'wajib' => true, 'hint' => null],
        'formulir'    => ['no' => '10', 'field' => 'file_formulir_ka', 'label' => 'Dokumen Formulir Kerangka Acuan (KA) Andal', 'singkat' => 'Formulir KA', 'dir' => 'formulir_ka', 'max' => 20480, 'wajib' => true, 'hint' => 'Disusun dengan sistematika sesuai PP 22/2021 (maksimal 20 MB).'],
        'lampiran'    => ['no' => '11', 'field' => 'file_lampiran', 'label' => 'Lampiran Lainnya', 'singkat' => 'Lampiran', 'dir' => 'lampiran', 'max' => 10240, 'wajib' => false, 'multiple' => true, 'maks_berkas' => 10, 'mimes' => 'pdf,zip', 'hint' => 'Bila ada. PDF atau ZIP (maksimal 10 berkas).'],
        'penapisan'   => ['no' => '12', 'field' => 'file_penapisan_oss', 'label' => 'Hasil Penapisan OSS', 'singkat' => 'Penapisan OSS', 'dir' => 'penapisan_oss', 'max' => 5120, 'wajib' => true, 'hint' => 'Hasil penapisan rencana usaha dan/atau kegiatan di OSS.', 'link' => ['teks' => 'Buka OSS (oss.go.id)', 'catatan' => 'Belum melakukan penapisan?']],
        'sppl'        => ['no' => '13', 'field' => 'file_sppl_oss', 'label' => 'Dokumen SPPL dari OSS', 'singkat' => 'SPPL OSS', 'dir' => 'sppl_oss', 'max' => 5120, 'wajib' => true, 'hint' => null],
        'nib'         => ['no' => '14', 'field' => 'file_nib_oss', 'label' => 'Dokumen NIB dari OSS', 'singkat' => 'NIB', 'dir' => 'nib_oss', 'max' => 5120, 'wajib' => true, 'hint' => 'Unggah PDF asli hasil unduhan dari OSS.', 'link' => ['teks' => 'Buka OSS (oss.go.id)', 'catatan' => 'Belum punya NIB? Daftar dan terbitkan di OSS.']],
        'pernyataan'  => ['no' => '15', 'field' => 'file_pernyataan_perencanaan', 'label' => 'Surat Pernyataan Pemrakarsa (Masih Tahap Perencanaan)', 'singkat' => 'Pernyataan Perencanaan', 'dir' => 'pernyataan_perencanaan', 'max' => 5120, 'wajib' => true, 'hint' => 'Menyatakan Persetujuan Lingkungan yang diajukan masih dalam tahap perencanaan.'],
        'permohonan'  => ['no' => '16', 'field' => 'file_surat_permohonan', 'label' => 'Surat Permohonan Pemeriksaan Dokumen', 'singkat' => 'Surat Permohonan', 'dir' => 'surat_permohonan', 'max' => 5120, 'wajib' => true, 'hint' => 'Ditujukan kepada Kepala DLH Kabupaten Majalengka dan ditandatangani pemrakarsa.'],
    ];

    /** Daftar peta yang diunggah pada bagian 7 (selain Webgis yang berupa tautan). */
    public const DAFTAR_PETA = [
        'Peta Tapak Proyek (SHP)',
        'Peta Tapak Proyek (PDF)',
        'Peta Batas Sosial (SHP)',
        'Peta Batas Sosial (PDF)',
        'Peta Batas Ekologis (SHP)',
        'Peta Batas Ekologis (PDF)',
        'Peta Batas Wilayah Studi (SHP)',
        'Peta Batas Wilayah Studi (PDF)',
    ];
}