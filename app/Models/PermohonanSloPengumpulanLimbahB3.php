<?php

namespace App\Models;

use App\Models\Concerns\NotifikasiLayanan;
use MongoDB\Laravel\Eloquent\Model;

class PermohonanSloPengumpulanLimbahB3 extends Model
{
    use NotifikasiLayanan;

    protected $connection = 'mongodb';
    protected $table = 'permohonan_slo_limbah_b3';

    protected $fillable = [
        // Data pemohon dan kegiatan
        'nama_penanggung_jawab', 'email', 'no_hp', 'nama_kegiatan', 'alamat_lokasi', 'nomor_nib', 'jenis_kegiatan',
        // Berkas tunggal
        'file_surat_permohonan', 'file_kajian_teknis', 'file_nib', 'file_persetujuan_lingkungan',
        'file_pertek_lb3', 'file_sop',
        // Berkas banyak (array berisi path + nama asli)
        'file_rancang_bangun', 'file_uji_coba', 'file_hasil_pengujian', 'file_manifest_lb3', 'file_sertifikat_petugas',
        // Pernyataan & status
        'pernyataan_benar', 'tanggal_kirim', 'draft_token', 'status', // status: Draf | Pending
    ];

    /** Pilihan jenis kegiatan (buku: "Pengumpulan/Penggunaan"; istilah peraturan: pemanfaatan). */
    public const JENIS_KEGIATAN = ['Pengumpulan', 'Pemanfaatan'];

    /** Nomor bagian form => judul. (Urutan mengikuti Buku Menu C.7, tanpa butir kontak person; butir cek lapangan dikerjakan DLH.) */
    public const SEKSI = [
        '1'  => 'Surat Permohonan dan Dokumen Kajian Teknis / Standar Rincian Teknis',
        '2'  => 'Nomor Induk Berusaha (NIB)',
        '3'  => 'Persetujuan Lingkungan',
        '4'  => 'Persetujuan Teknis Pengelolaan Limbah B3',
        '5'  => 'Dokumen Rancang Bangun Fasilitas',
        '6'  => 'SOP Operasional Pengelolaan Limbah B3',
        '7'  => 'Bukti Uji Coba Operasional Fasilitas',
        '8'  => 'Hasil Pengujian',
        '9'  => 'Dokumen Manifest Limbah B3',
        '10' => 'Sertifikat Kompetensi Petugas',
    ];

    /** Tahap yang dilakukan DLH, ditampilkan sebagai informasi, bukan unggahan. */
    public const TAHAP_DLH = [
        '11' => 'Uji administrasi dan substansi dokumen lingkungan hidup, serta cek lapangan',
        '12' => 'Pencatatan data hasil cek lapangan',
    ];

    /**
     * Kode => nomor bagian, kolom, label, label singkat (admin), subfolder, batas ukuran per berkas (KB), wajib?,
     * keterangan, tautan. Kolom bertanda 'multiple' menerima banyak berkas (maks_berkas); 'mimes' bawaan pdf.
     */
    public const BERKAS = [
        'surat'      => ['no' => '1',  'field' => 'file_surat_permohonan', 'label' => 'Surat Permohonan Penerbitan SLO Pengumpulan/Pemanfaatan Limbah B3', 'singkat' => 'Surat Permohonan', 'dir' => 'surat_permohonan', 'max' => 5120, 'wajib' => true, 'hint' => 'Ditujukan kepada Kepala DLH Kabupaten Majalengka dan ditandatangani penanggung jawab.'],
        'kajian'     => ['no' => '1',  'field' => 'file_kajian_teknis', 'label' => 'Dokumen Kajian Teknis atau Standar Rincian Teknis', 'singkat' => 'Kajian/Standar Teknis', 'dir' => 'kajian_teknis', 'max' => 20480, 'wajib' => true, 'hint' => 'Maksimal 20 MB.'],
        'nib'        => ['no' => '2',  'field' => 'file_nib', 'label' => 'Dokumen NIB', 'singkat' => 'NIB', 'dir' => 'nib', 'max' => 5120, 'wajib' => true, 'hint' => 'Unggah PDF asli hasil unduhan dari OSS.', 'link' => ['kunci' => 'oss', 'teks' => 'Buka OSS (oss.go.id)', 'catatan' => 'Belum punya NIB? Daftar dan terbitkan di OSS.']],
        'lingkungan' => ['no' => '3',  'field' => 'file_persetujuan_lingkungan', 'label' => 'Persetujuan Lingkungan', 'singkat' => 'Persetujuan Lingkungan', 'dir' => 'persetujuan_lingkungan', 'max' => 5120, 'wajib' => true, 'hint' => 'SK PKPLH (UKL-UPL) atau SKKL (AMDAL) yang memuat rincian teknis limbah B3.', 'link' => ['kunci' => 'amdal', 'teks' => 'Buka Amdalnet', 'catatan' => 'Belum memiliki Persetujuan Lingkungan?']],
        'pertek'     => ['no' => '4',  'field' => 'file_pertek_lb3', 'label' => 'Persetujuan Teknis Pengelolaan Limbah B3', 'singkat' => 'Pertek Limbah B3', 'dir' => 'pertek_lb3', 'max' => 5120, 'wajib' => true, 'hint' => null],
        'rancang'    => ['no' => '5',  'field' => 'file_rancang_bangun', 'label' => 'Dokumen Rancang Bangun Fasilitas', 'singkat' => 'Rancang Bangun', 'dir' => 'rancang_bangun', 'max' => 10240, 'wajib' => true, 'multiple' => true, 'maks_berkas' => 10, 'hint' => 'Gambar dan dokumen rancang bangun fasilitas. Pilih semua berkas sekaligus (maksimal 10 berkas, 10 MB per berkas).'],
        'sop'        => ['no' => '6',  'field' => 'file_sop', 'label' => 'SOP Operasional Pengelolaan Limbah B3', 'singkat' => 'SOP', 'dir' => 'sop', 'max' => 5120, 'wajib' => true, 'hint' => null],
        'ujicoba'    => ['no' => '7',  'field' => 'file_uji_coba', 'label' => 'Bukti Uji Coba Operasional Fasilitas', 'singkat' => 'Uji Coba', 'dir' => 'uji_coba', 'max' => 10240, 'wajib' => true, 'multiple' => true, 'maks_berkas' => 10, 'hint' => 'Laporan, foto, atau berita acara uji coba (maksimal 10 berkas, 10 MB per berkas).'],
        'pengujian'  => ['no' => '8',  'field' => 'file_hasil_pengujian', 'label' => 'Hasil Pengujian', 'singkat' => 'Hasil Pengujian', 'dir' => 'hasil_pengujian', 'max' => 10240, 'wajib' => false, 'multiple' => true, 'maks_berkas' => 10, 'hint' => 'Jika relevan, mis. hasil uji laboratorium (maksimal 10 berkas).'],
        'manifest'   => ['no' => '9', 'field' => 'file_manifest_lb3', 'label' => 'Dokumen Manifest Limbah B3', 'singkat' => 'Manifest', 'dir' => 'manifest_lb3', 'max' => 5120, 'wajib' => true, 'multiple' => true, 'maks_berkas' => 20, 'hint' => 'Pilih semua dokumen manifest sekaligus (maksimal 20 berkas, 5 MB per berkas).'],
        'sertifikat' => ['no' => '10', 'field' => 'file_sertifikat_petugas', 'label' => 'Sertifikat Kompetensi Petugas', 'singkat' => 'Sertifikat Petugas', 'dir' => 'sertifikat_petugas', 'max' => 5120, 'wajib' => false, 'multiple' => true, 'maks_berkas' => 10, 'hint' => 'Jika ada (maksimal 10 berkas).'],
    ];
}