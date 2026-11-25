<?php

namespace App\Http\Controllers;

class PelayananController extends Controller
{
    /**
     * Daftar semua layanan (dipakai halaman Pelayanan dan beranda).
     * Urutan di sini menentukan urutan kartu; beranda menampilkan beberapa kartu pertama.
     * 'img' opsional (path di folder public). Kosongkan untuk memakai ikon.
     */
    public static function daftar(): array
    {
        return [
            [
                'judul' => 'Pembinaan Sekolah Adiwiyata',
                'deskripsi' => 'Pendaftaran dan pembinaan sekolah menuju sekolah peduli dan berbudaya lingkungan.',
                'icon' => 'fa-school',
                'img' => 'assets/img/adiwiyata.jpg',
                'route' => 'pelayanan.adiwiyata',
            ],
            [
                'judul' => 'Edukasi dan Penyuluhan Lingkungan Hidup',
                'deskripsi' => 'Permohonan narasumber edukasi dan penyuluhan lingkungan hidup.',
                'icon' => 'fa-chalkboard-user',
                'img' => 'assets/img/penyuluhan.jpeg',
                'route' => 'pelayanan.edukasi.penyuluhan',
            ],
            [
                'judul' => 'Permohonan Pemangkasan/Penebangan Pohon',
                'deskripsi' => 'Ajukan pemangkasan atau penebangan pohon yang membahayakan.',
                'icon' => 'fa-tree',
                'img' => 'assets/img/penebangan.jpg',
                'route' => 'pelayanan.penebangan',
            ],
            [
                'judul' => 'Pengangkutan Sampah',
                'deskripsi' => 'Layanan pengangkutan sampah dari lingkungan ke tempat pemrosesan akhir.',
                'icon' => 'fa-truck',
                'img' => 'assets/img/pengangkutan-sampah.jpg',
                'route' => 'pelayanan.pengangkutan',
            ],
            [
                'judul' => 'Pengelolaan Sampah pada Bank Sampah dan TPS3R',
                'deskripsi' => 'Informasi pengelolaan sampah melalui bank sampah dan TPS3R.',
                'icon' => 'fa-recycle',
                'img' => 'assets/img/bank-sampah.jpeg',
                'route' => 'pelayanan.bank-sampah',
            ],
            [
                'judul' => 'Pembayaran Retribusi Kebersihan Lingkungan',
                'deskripsi' => 'Tata cara dan informasi pembayaran retribusi kebersihan.',
                'icon' => 'fa-money-bill-wave',
                'img' => 'assets/img/retribusi-sampah.jpeg',
                'route' => 'pelayanan.retribusi',
            ],
            [
                'judul' => 'Permintaan Dukungan Tenaga Kebersihan',
                'deskripsi' => 'Ajukan permintaan dukungan tenaga kebersihan untuk kegiatan Anda.',
                'icon' => 'fa-broom',
                'img' => 'assets/img/tenaga-kerja.jpg',
                'route' => 'pelayanan.tenaga-kebersihan',
            ],
            [
                'judul' => 'Pendampingan Pembangunan dan Pengelolaan TPS 3R',
                'deskripsi' => 'Pendampingan pembangunan serta pengelolaan TPS 3R.',
                'icon' => 'fa-people-roof',
                'img' => 'assets/img/pendampingan-tps3r.png',
                'route' => 'pelayanan.pengelolaan-tps',
            ],
            [
                'judul' => 'Permohonan Persetujuan Teknis Emisi',
                'deskripsi' => 'Ajukan permohonan persetujuan teknis emisi beserta kelengkapan dokumen persyaratan.',
                'icon' => 'fa-smog',
                'img' => 'assets/img/emisi-karbon.jpeg',
                'route' => 'pelayanan.emisi',
            ],
            [
                'judul' => 'Penerbitan Rekomendasi Teknis Penyimpanan Limbah B3',
                'deskripsi' => 'Penerbitan Rekomendasi Teknis Penyimpanan Limbah B3',
                'icon' => 'fa-smog',
                'img' => 'assets/img/limbah-b3.png',
                'route' => 'pelayanan.penyimpanan-limbahB3',
            ],
            [
                'judul' => 'Pemeriksaan Kerangka Acuan Amdal',
                'deskripsi' => 'Ajukan Pemeriksaan Kerangka Acuan Amdal',
                'icon' => 'fa-reguler fa-leaf',
                'img' => 'assets/img/pemeriksaan-kerangka-amdal.png',
                'route' => 'pelayanan.kerangka-andal',
            ],
            [
                'judul' => 'Pemeriksaan Penilaian Analisis Mengenai Dampak Lingkungan (AMDAL) melalui system Amdalnet.',
                'deskripsi' => 'Ajukan Pemeriksaan Penilaian Analisis Mengenai Dampak Lingkungan (AMDAL) melalui system Amdalnet.',
                'icon' => 'fa-reguler fa-leaf',
                'img' => 'assets/img/pemeriksaan-penilaian-amdal.png',
                'route' => 'pelayanan.pemeriksaan-amdal',
            ],
            [
                'judul' => 'Surat Pernyataan Kesanggupan Pengelolaan dan Pemantauan.',
                'deskripsi' => 'Ajukan Surat Pernyataan Kesanggupan Pengelolaan dan Pemantauan.',
                'icon' => 'fa-eye',
                'img' => 'assets/img/pernyataan-kesanggupan.jpg',
                'route' => 'pelayanan.pernyataan-kesanggupan',
            ],
            [
                'judul' => 'Surat Permohonan Persetujuan Dokumen Pengelolaan Lingkungan Hidup.',
                'deskripsi' => 'Ajukan Surat Permohonan Persetujuan Dokumen Pengelolaan Lingkungan Hidup melalui OSS.',
                'icon' => 'fa-newspaper',
                'img' => 'assets/img/dplh.jpg',
                'route' => 'pelayanan.permohonan-persetujuan-dplh',
            ],
            [
                'judul' => 'Permohonan Surat Kelayakan Operasional Pemenuhan Baku Mutu Emisi',
                'deskripsi' => 'Ajukan permohonan Surat Kelayakan Operasional.',
                'icon' => 'fa-reguler fa-file',
                'img' => 'assets/img/slo-baku-emisi.jpg',
                'route' => 'pelayanan.slo-emisi',
            ],
            [
                'judul' => 'Permohonan SLO Pemenuhan Baku Mutu Air',
                'deskripsi' => 'Ajukan Surat Kelayakan Operasional IPAL dan pantau proses verifikasinya.',
                'icon' => 'fa-droplet',
                'img' => 'assets/img/slo-mutu-air.jpg',
                'route' => 'pelayanan.slo-mutu-air',
            ],
            [
                'judul' => 'Permohonan Pemeriksaan Dokumen UKL-UPL.',
                'deskripsi' => 'Pemeriksaan Dokumen UKL-UPL untuk pelaku usaha.',
                'icon' => 'fa-',
                'img' => 'assets/img/pemeriksaan-ukl-upl.jpg',
                'route' => 'pelayanan.ukl-upl',
            ],
            [
                'judul' => 'Penerbitan Surat Kelayakan Operasional Pengumpulan/Penggunaan Limbah B3.',
                'deskripsi' => 'Penerbitan Surat Kelayakan Operasional Pengumpulan/Penggunaan Limbah B3.',
                'icon' => 'fa-',
                'img' => 'assets/img/pengumpulan-penggunaan-limbahb3.jpg',
                'route' => 'pelayanan.slo-limbah-b3',
            ],
            [
                'judul' => 'Persetujuan Teknis Pembuangan/Pemanfaatan Air Limbah.',
                'deskripsi' => 'rsetujuan Teknis Pembuangan/Pemanfaatan Air Limbah.untuk pelaku usaha.',
                'icon' => 'fa-',
                'img' => 'assets/img/pembuangan-pemanfaatan-limbahb3.jpg',
                'route' => 'pelayanan.air-limbah',
            ],
        ];
    }

    // Halaman daftar Pelayanan: tiap kartu mengarah ke halaman layanannya
    public function index()
    {
        $layanan = self::daftar();

        return view('Client.pelayanan', compact('layanan'));
    }
}
