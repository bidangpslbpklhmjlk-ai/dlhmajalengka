<?php

namespace App\Models;

use App\Models\Concerns\NotifikasiLayanan;
use MongoDB\Laravel\Eloquent\Model;

class PermohonanUklUpl extends Model
{
    use NotifikasiLayanan;

    protected $connection = 'mongodb';
    protected $table = 'permohonan_pemeriksaan_ukl_upl';

    protected $fillable = [
        // Data pemohon & kegiatan
        'nama_penanggung_jawab', 'email', 'no_hp', 'nama_kegiatan', 'alamat_lokasi', 'nomor_nib',
        // 1-4, 6, 8
        'file_surat_permohonan', 'file_kkpr', 'file_pernyataan_perencanaan', 'file_siteplan', 'file_peta', 'file_draft_ukl_upl',
        // 5. Persetujuan teknis
        'file_pertek_air_limbah', 'file_pertek_emisi', 'file_pertek_lb3',
        // 7. Data dan informasi lain: banyak PDF dalam satu kolom (array berisi path + nama asli)
        'file_pendukung',
        // Pernyataan & status
        'pernyataan_benar', 'tanggal_kirim', 'draft_token', 'status', // status: Draf | Pending
    ];

    /** Nomor persyaratan (sesuai Buku Menu A.1) => judul bagian. */
    public const SEKSI = [
        '1' => 'Surat Permohonan Pemeriksaan UKL-UPL',
        '2' => 'Bukti Formal KKPR (Kesesuaian Kegiatan Pemanfaatan Ruang)',
        '3' => 'Surat Pernyataan Tahap Perencanaan',
        '4' => 'Siteplan',
        '5' => 'Persetujuan Teknis',
        '6' => 'Peta Lokasi',
        '7' => 'Data dan Informasi Lain',
        '8' => 'Draft Dokumen UKL-UPL',
    ];

    /**
     * Kode => nomor bagian, kolom, label, subfolder, batas ukuran (KB), wajib?, keterangan, tautan.
     * Yang 'wajib' => false hanya dikirim bila berlaku bagi kegiatan pemohon.
     */
    public const BERKAS = [
        'surat'        => ['no' => '1', 'field' => 'file_surat_permohonan',        'label' => 'Surat Permohonan Pemeriksaan UKL-UPL', 'dir' => 'surat_permohonan', 'max' => 5120,  'wajib' => true,  'hint' => 'Ditujukan kepada Kepala DLH Kabupaten Majalengka dan ditandatangani pemrakarsa.'],
        'kkpr'         => ['no' => '2', 'field' => 'file_kkpr',                    'label' => 'Konfirmasi/Persetujuan/Rekomendasi KKPR', 'dir' => 'kkpr', 'max' => 5120, 'wajib' => true, 'hint' => 'Dokumen kesesuaian kegiatan pemanfaatan ruang.', 'link' => ['kunci' => 'oss', 'teks' => 'Buka OSS (oss.go.id)', 'catatan' => 'Belum punya KKPR? Ajukan melalui OSS.']],
        'perencanaan'  => ['no' => '3', 'field' => 'file_pernyataan_perencanaan',  'label' => 'Surat Pernyataan Kegiatan Masih Tahap Perencanaan', 'dir' => 'pernyataan_perencanaan', 'max' => 5120, 'wajib' => true, 'hint' => 'Menyatakan kegiatan yang diajukan masih dalam tahap perencanaan.'],
        'siteplan'     => ['no' => '4', 'field' => 'file_siteplan',                'label' => 'Siteplan', 'dir' => 'siteplan', 'max' => 10240, 'wajib' => true, 'hint' => null],

        'pertek_air'   => ['no' => '5', 'field' => 'file_pertek_air_limbah',       'label' => 'Pertek Pemenuhan Baku Mutu Air Limbah', 'dir' => 'pertek_air_limbah', 'max' => 5120, 'wajib' => false, 'hint' => 'Unggah bila kegiatan menghasilkan air limbah.'],
        'pertek_emisi' => ['no' => '5', 'field' => 'file_pertek_emisi',            'label' => 'Pemenuhan Baku Mutu Emisi', 'dir' => 'pertek_emisi', 'max' => 5120, 'wajib' => false, 'hint' => 'Unggah bila kegiatan memiliki sumber emisi.'],
        'pertek_lb3'   => ['no' => '5', 'field' => 'file_pertek_lb3',              'label' => 'Pemenuhan Pengelolaan Limbah B3', 'dir' => 'pertek_lb3', 'max' => 5120, 'wajib' => false, 'hint' => 'Unggah bila kegiatan menghasilkan limbah B3.'],

        'peta'         => ['no' => '6', 'field' => 'file_peta',                    'label' => 'Peta Lokasi Pengelolaan dan Pemantauan Lingkungan', 'dir' => 'peta', 'max' => 10240, 'wajib' => true, 'hint' => 'Peta sesuai kaidah kartografi dan/atau ilustrasi lokasi berskala memadai, memuat lokasi pengelolaan dan pemantauan lingkungan hidup.'],


        'pendukung'    => ['no' => '7', 'field' => 'file_pendukung', 'label' => 'Data dan Informasi Lain yang Dianggap Perlu', 'dir' => 'pendukung', 'max' => 5120, 'wajib' => true, 'multiple' => true, 'maks_berkas' => 20, 'hint' => 'Pilih beberapa PDF sekaligus: KTP, NIB, dan dokumen pendukung sesuai daftar di atas (maksimal 20 berkas, 5 MB per berkas).', 'link' => ['kunci' => 'oss', 'teks' => 'Buka OSS (oss.go.id)', 'catatan' => 'Belum punya NIB? Daftar dan terbitkan di OSS.']],

        'draft'        => ['no' => '8', 'field' => 'file_draft_ukl_upl',           'label' => 'Draft Dokumen UKL-UPL', 'dir' => 'draft_ukl_upl', 'max' => 10240, 'wajib' => true, 'hint' => null],
    ];

    /** Isi kolom "Data dan Informasi Lain". 'wajib' = harus ada; lainnya sertakan bila berlaku/ada. */
    public const DAFTAR_PENDUKUNG = [
        ['label' => 'KTP Pelaku Usaha',                                         'kondisi' => null, 'wajib' => true],
        ['label' => 'Nomor Induk Berusaha (NIB), PDF asli dari OSS',            'kondisi' => null, 'wajib' => true],
        ['label' => 'Akta/Sertifikat Tanah',                                   'kondisi' => 'Bila tanah milik sendiri'],
        ['label' => 'Perjanjian Sewa Tanah / Surat Tidak Keberatan Pemilik Tanah', 'kondisi' => 'Bila tanah sewa atau milik pihak lain'],
        ['label' => 'Bukti Sosialisasi kepada Warga Sekitar Lokasi',            'kondisi' => null],
        ['label' => 'Surat Kuasa',                                              'kondisi' => 'Bila rapat dihadiri wakil pelaku usaha'],
        ['label' => 'Persetujuan Bangunan Gedung (PBG) / IMB',                  'kondisi' => 'PBG, atau IMB lama bila ada'],
        ['label' => 'Persetujuan Andalalin',                                    'kondisi' => null],
        ['label' => 'Izin Operasional Kegiatan',                                'kondisi' => null],
        ['label' => 'Pertimbangan Teknis Pertanahan',                           'kondisi' => null],
        ['label' => 'Keterangan Rencana Kota (KRK)',                            'kondisi' => null],
        ['label' => 'Akta Notaris',                                             'kondisi' => 'Bila berbadan hukum'],
        ['label' => 'Hasil Penapisan Amdalnet',                                 'kondisi' => null],
        ['label' => 'Rekomendasi Teknis Kebencanaan dari BPBD',                 'kondisi' => 'Khusus kegiatan perumahan'],
        ['label' => 'Rekomendasi Peil Banjir dari instansi berwenang',          'kondisi' => null],
    ];
}
