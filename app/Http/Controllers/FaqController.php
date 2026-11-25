<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class FaqController extends Controller
{
    /**
     * Daftar FAQ dipakai halaman FAQ dan pencarian global.
     */
    public static function daftar(): array
    {
        return [
            [
                'category' => 'Perizinan Lingkungan',
                'question' => '1. Bagaimana cara mengurus atau membuat dokumen lingkungan (AMDAL, UKL-UPL, atau SPPL) untuk usaha saya?',
                'answer'   => 'Pengurusan persetujuan lingkungan kini dilakukan secara terintegrasi melalui sistem OSS-RBA (oss.go.id) dan Amdalnet (amdalnet.menlhk.go.id). Pelaku usaha wajib memiliki Nomor Induk Berusaha (NIB) terlebih dahulu agar sistem dapat melakukan penapisan otomatis terhadap jenis dokumen yang dibutuhkan. Untuk kategori SPPL, surat pernyataan dapat langsung terbit secara mandiri melalui OSS, sedangkan dokumen UKL-UPL dan AMDAL wajib diunggah ke Amdalnet untuk diperiksa oleh tim teknis DLH. Setelah dinyatakan memenuhi standar atau layak lingkungan, Persetujuan Lingkungan akan diterbitkan secara elektronik.',
            ],
            [
                'category' => 'Perizinan Lingkungan',
                'question' => '2. Apakah usaha atau kegiatan saya wajib memiliki AMDAL, UKL-UPL, atau SPPL?',
                'answer'   => 'Setiap usaha atau kegiatan yang berpotensi menimbulkan dampak terhadap lingkungan hidup wajib memiliki dokumen lingkungan sesuai tingkat risikonya. AMDAL diwajibkan bagi usaha berskala besar atau berdampak penting, sedangkan UKL-UPL berlaku untuk usaha skala menengah yang tidak berdampak penting namun butuh pengelolaan standar. Sementara itu, usaha skala mikro dan kecil yang dampaknya tidak signifikan cukup memiliki SPPL. Jenis kewajiban ini ditentukan otomatis berdasarkan KBLI, lokasi, dan skala besaran usaha saat mendaftar di sistem OSS.',
            ],
            [
                'category' => 'Perizinan Lingkungan',
                'question' => '3. Bagaimana cara mengecek status atau progres dokumen perizinan lingkungan yang sudah diajukan?',
                'answer'   => 'Pemrakarsa dapat memantau perkembangan proses perizinan secara langsung melalui menu Pelacakan/Tracking Permohonan pada akun Amdalnet atau OSS. Melalui fitur tersebut, Anda dapat melihat tahapan terkini mulai dari verifikasi administrasi, jadwal rapat pembahasan teknis, catatan perbaikan, hingga penerbitan persetujuan. Jika membutuhkan penjelasan lebih lanjut terkait catatan teknis, pemrakarsa juga dapat berkonsultasi langsung di loket pelayanan Bidang Tata Lingkungan DLH dengan membawa nomor registrasi permohonan.',
            ],
            [
                'category' => 'Pengaduan Lingkungan',
                'question' => '4. Bagaimana cara melaporkan pencemaran lingkungan, seperti limbah cair, pencemaran udara, bau tidak sedap, atau tumpukan sampah liar?',
                'answer'   => 'Masyarakat dapat melaporkan dugaan pencemaran (limbah cair, asap, bau menyengat, atau sampah liar) dengan menyertakan identitas pelapor yang jelas serta nomor kontak aktif. Pastikan laporan dilengkapi informasi spesifik mengenai waktu kejadian, lokasi akurat (alamat lengkap atau titik koordinat), dan dugaan sumber pencemar. Lampirkan pula bukti pendukung berupa foto atau video kondisi lapangan untuk mempercepat proses verifikasi petugas. Identitas pelapor akan dijamin kerahasiaannya oleh pihak DLH sesuai ketentuan yang berlaku.',
            ],
            [
                'category' => 'Pengaduan Lingkungan',
                'question' => '5. Melalui kanal atau saluran resmi apa masyarakat dapat menyampaikan pengaduan lingkungan?',
                'answer'   => 'Pengaduan lingkungan dapat disampaikan secara daring melalui portal nasional SP4N-LAPOR! (lapor.go.id) maupun menu Pengaduan Online di website resmi DLH. Masyarakat juga dapat memanfaatkan layanan WhatsApp Hotline Pengaduan resmi DLH yang tertera pada halaman kontak untuk respons cepat. Selain kanal digital, laporan dapat disampaikan secara langsung dengan mendatangi loket Pelayanan Pengaduan di Kantor DLH pada hari dan jam kerja.',
            ],
            [
                'category' => 'Pengaduan Lingkungan',
                'question' => '6. Bagaimana tindak lanjut DLH terhadap laporan atau pengaduan pencemaran lingkungan yang disampaikan masyarakat?',
                'answer'   => 'Setiap laporan yang masuk akan melalui tahap verifikasi administrasi dalam waktu 1–3 hari kerja untuk memastikan kelengkapan data. Selanjutnya, Tim Pengawas Lingkungan Hidup akan melakukan inspeksi lapangan guna mengambil sampel, dokumentasi, dan meminta keterangan pihak terkait. Berdasarkan hasil analisis teknis dan uji laboratorium, DLH akan menjatuhkan sanksi administratif atau perintah perbaikan kepada pihak penanggung jawab usaha. Perkembangan serta hasil akhir penanganan akan diinformasikan kembali kepada pelapor melalui kanal pengaduan yang digunakan.',
            ],
            [
                'category' => 'Pengelolaan Sampah',
                'question' => '7. Bagaimana jadwal dan mekanisme pengangkutan sampah di wilayah tempat tinggal saya?',
                'answer'   => 'Mekanisme pengangkutan dimulai dari pengumpulan sampah rumah tangga oleh petugas kebersihan tingkat RT/RW menuju Tempat Penampungan Sementara (TPS) terdekat. Armada truk DLH kemudian mengangkut sampah dari TPS ke Tempat Pemrosesan Akhir (TPA) setiap hari pada pagi hari (pukul 05.00 – 09.00 WIB) atau sore hari sesuai zona rute wilayah. Untuk jadwal pengambilan sampah langsung dari depan rumah, warga dapat berkoordinasi dengan pengurus RT/RW atau pengelola kebersihan lingkungan setempat.',
            ],
            [
                'category' => 'Pengelolaan Sampah',
                'question' => '8. Bagaimana cara mengajukan pengelolaan sampah secara mandiri untuk kawasan perumahan, perkantoran, atau usaha?',
                'answer'   => 'Pengelola kawasan perumahan, perkantoran, atau area komersial wajib melakukan pemilahan dan pengelolaan sampah dari sumbernya. Pengajuan pendampingan dapat dilakukan dengan mengirimkan surat permohonan resmi kepada Kepala DLH yang dilampiri profil kawasan, estimasi timbulan sampah, serta rencana fasilitas pengelolaan (seperti Bank Sampah atau komposter). Tim DLH akan melakukan survei lapangan dan memberikan pendampingan teknis pemilahan sampah. Kawasan yang telah mandiri selanjutnya akan dicatat dalam sistem pelaporan pengurangan sampah daerah.',
            ],
            [
                'category' => 'Informasi Publik',
                'question' => '9. Bagaimana cara mengajukan permohonan informasi publik terkait data lingkungan hidup melalui PPID?',
                'answer'   => 'Permohonan data dan informasi lingkungan hidup dapat diajukan melalui PPID Pembantu DLH dengan mengisi formulir di portal e-PPID atau datang langsung ke meja layanan informasi kantor. Pemohon wajib melampirkan fotokopi/scan KTP (untuk perorangan) atau surat tugas resmi (untuk lembaga/peneliti), serta merinci data yang diminta beserta tujuan penggunaannya. PPID akan memproses dan memberikan jawaban tertulis paling lambat 10 hari kerja sejak berkas dinyatakan lengkap, dengan kemungkinan perpanjangan maksimal 7 hari kerja jika diperlukan.',
            ],
            [
                'category' => 'Informasi Pelayanan',
                'question' => '10. Di mana alamat kantor DLH dan bagaimana jam operasional pelayanan publiknya?',
                'answer'   => 'Kantor pelayanan publik DLH beralamat di Jl. Emen Slamet No. 12, Majalengka Wetan, Kecamatan Majalengka, Kabupaten Majalengka dan beroperasi setiap hari Senin hingga Jumat. Jam pelayanan dibuka pada pukul 08.00 – 15.30 WIB (Senin–Kamis) dan pukul 08.00 – 16.00 WIB (Jumat), dengan waktu istirahat pada pukul 12.00 – 13.00 WIB. Pada hari Sabtu, Minggu, dan libur nasional loket tatap muka tutup, namun layanan pengaduan darurat tetap dapat diakses melalui kanal online dan WhatsApp resmi instansi.',
            ],
        ];
    }

    public function index(): View
    {
        return view('Client.faq', ['faqs' => self::daftar()]);
    }
}