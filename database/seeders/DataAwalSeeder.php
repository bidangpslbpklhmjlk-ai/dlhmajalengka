<?php

namespace Database\Seeders;

use App\Models\Armada;
use App\Models\Cover;
use App\Models\Gangguan;
use App\Models\Kendaraan;
use App\Models\LokasiAngkut;
use App\Models\Publik;
use App\Models\Rute;
use App\Models\Supir;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Data contoh dipindah ke sini dari public/js/*.js.
 * Frontend tidak lagi menyimpan hard-code.
 */
class DataAwalSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $armada = [
            ['id' => 101, 'namaArmada' => 'DT-01 (Maung Majalengka)', 'noPolisi' => 'E 8102 V', 'jenisTruk' => 'Dump Truck', 'namaSopir' => 'Tatang Ruhiyat', 'kontakSopir' => '0812-2334-4551'],
            ['id' => 102, 'namaArmada' => 'AR-04 (Kontainer Pasar)', 'noPolisi' => 'E 8391 V', 'jenisTruk' => 'Armroll Truck', 'namaSopir' => 'Asep Sunandar', 'kontakSopir' => '0813-9887-7662'],
            ['id' => 103, 'namaArmada' => 'CP-02 (Press Jatiwangi)', 'noPolisi' => 'E 8901 V', 'jenisTruk' => 'Compactor Truck', 'namaSopir' => 'Hendra Gunawan', 'kontakSopir' => '0852-1122-8899'],
            ['id' => 104, 'namaArmada' => 'DT-07 (Unit Cigasong)', 'noPolisi' => 'E 8219 V', 'jenisTruk' => 'Dump Truck', 'namaSopir' => 'Ujang Kosasih', 'kontakSopir' => '0877-6655-4433'],
        ];

        $lokasi = [
            ['id' => 'TPS-POOL', 'nama' => 'Pool Armada DLH Majalengka', 'kec' => 'Majalengka', 'desa' => '', 'tipe' => 'POOL', 'coords' => [-6.8361, 108.2422], 'alamat' => ''],
            ['id' => 'TPA-HEULEUT', 'nama' => 'TPA Heuleut (Pembuangan Akhir)', 'kec' => 'Kadipaten', 'desa' => '', 'tipe' => 'TPA', 'coords' => [-6.7845, 108.1912], 'alamat' => ''],
            ['id' => 'TPS-01', 'nama' => 'TPS Pasar Cigasong', 'kec' => 'Cigasong', 'desa' => '', 'tipe' => 'TPS', 'coords' => [-6.8272, 108.2518], 'alamat' => ''],
            ['id' => 'TPS-02', 'nama' => 'TPS Alun-Alun & Protokol', 'kec' => 'Majalengka', 'desa' => '', 'tipe' => 'TPS', 'coords' => [-6.8364, 108.2274], 'alamat' => ''],
            ['id' => 'TPS-03', 'nama' => 'TPS RSUD & Munjul', 'kec' => 'Majalengka', 'desa' => '', 'tipe' => 'TPS', 'coords' => [-6.8321, 108.2065], 'alamat' => ''],
            ['id' => 'TPS-04', 'nama' => 'TPS Pasar Kadipaten', 'kec' => 'Kadipaten', 'desa' => '', 'tipe' => 'TPS', 'coords' => [-6.7695, 108.1691], 'alamat' => ''],
            ['id' => 'TPS-05', 'nama' => 'TPS Simpang Dawuan', 'kec' => 'Dawuan', 'desa' => '', 'tipe' => 'TPS', 'coords' => [-6.7628, 108.1905], 'alamat' => ''],
            ['id' => 'TPS-06', 'nama' => 'TPS Pasar Jatiwangi', 'kec' => 'Jatiwangi', 'desa' => '', 'tipe' => 'TPS', 'coords' => [-6.7318, 108.2615], 'alamat' => ''],
            ['id' => 'TPS-07', 'nama' => 'TPS Jalan Raya Kasokandel', 'kec' => 'Kasokandel', 'desa' => '', 'tipe' => 'TPS', 'coords' => [-6.7525, 108.2195], 'alamat' => ''],
            ['id' => 'TPS-08', 'nama' => 'TPS Terminal Rajagaluh', 'kec' => 'Rajagaluh', 'desa' => '', 'tipe' => 'TPS', 'coords' => [-6.7920, 108.3420], 'alamat' => ''],
            ['id' => 'TPS-09', 'nama' => 'TPS Pasar Maja', 'kec' => 'Maja', 'desa' => '', 'tipe' => 'TPS', 'coords' => [-6.8880, 108.3040], 'alamat' => ''],
        ];

        $publik = [
            'total_truk' => 24,
            'total_kecamatan' => 18,
            'total_desa' => 86,
            'jadwal_rute' => [
                ['kode_rute' => 'RT-01', 'nama_rute' => 'Koridor Kota Majalengka - TPA Heuleut', 'kecamatan' => 'Majalengka', 'cakupan_ringkas' => 'Majalengka Kulon, Majalengka Wetan, Munjul', 'hari_operasi' => ['Senin', 'Rabu', 'Jumat', 'Minggu'], 'rentang_waktu' => '06.00 - 11.30 WIB', 'ritasi' => '2 Ritasi / Hari', 'jumlah_truk' => 5],
                ['kode_rute' => 'RT-02', 'nama_rute' => 'Koridor Jatiwangi - Titik Angkut Utama', 'kecamatan' => 'Jatiwangi', 'cakupan_ringkas' => 'Sutawangi, Jatisura, Loji', 'hari_operasi' => ['Selasa', 'Kamis', 'Sabtu'], 'rentang_waktu' => '06.30 - 12.00 WIB', 'ritasi' => '2 Ritasi / Hari', 'jumlah_truk' => 4],
                ['kode_rute' => 'RT-03', 'nama_rute' => 'Koridor Kadipaten - Jalur Utara', 'kecamatan' => 'Kadipaten', 'cakupan_ringkas' => 'Kadipaten, Heuleut, Karangsambung', 'hari_operasi' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'], 'rentang_waktu' => '06.00 - 11.00 WIB', 'ritasi' => '1-2 Ritasi / Hari', 'jumlah_truk' => 3],
                ['kode_rute' => 'RT-04', 'nama_rute' => 'Koridor Cigasong - Kawasan Permukiman', 'kecamatan' => 'Cigasong', 'cakupan_ringkas' => 'Cigasong, Kawunghilir, Tajur', 'hari_operasi' => ['Rabu', 'Jumat', 'Minggu'], 'rentang_waktu' => '07.00 - 12.00 WIB', 'ritasi' => '1 Ritasi / Hari', 'jumlah_truk' => 3],
            ],
            'cakupan_per_kecamatan' => [
                ['kecamatan' => 'Majalengka', 'jumlah_truk' => 5, 'jumlah_desa' => 13, 'desa_tercover' => ['Majalengka Kulon', 'Majalengka Wetan', 'Cigasong', 'Karanganyar', 'Munjul'], 'status_layanan' => 'Aktif Rutin'],
                ['kecamatan' => 'Jatiwangi', 'jumlah_truk' => 4, 'jumlah_desa' => 12, 'desa_tercover' => ['Sutawangi', 'Jatisura', 'Loji', 'Burujul Kulon', 'Burujul Wetan'], 'status_layanan' => 'Aktif Rutin'],
                ['kecamatan' => 'Kadipaten', 'jumlah_truk' => 3, 'jumlah_desa' => 9, 'desa_tercover' => ['Kadipaten', 'Heuleut', 'Karangsambung', 'Liangjulang'], 'status_layanan' => 'Aktif Rutin'],
                ['kecamatan' => 'Cigasong', 'jumlah_truk' => 3, 'jumlah_desa' => 10, 'desa_tercover' => ['Cigasong', 'Kawunghilir', 'Kutamanggu', 'Tajur'], 'status_layanan' => 'Aktif Rutin'],
            ],
        ];

        $supir = [
            ['id' => 1, 'namaLengkap' => 'Tatang Ruhiyat', 'umur' => 42, 'alamat' => 'Majalengka, Kabupaten Majalengka', 'noHp' => '081223344551', 'email' => '', 'foto' => ''],
            ['id' => 2, 'namaLengkap' => 'Asep Sunandar', 'umur' => 38, 'alamat' => 'Cigasong, Kabupaten Majalengka', 'noHp' => '081398877662', 'email' => '', 'foto' => ''],
            ['id' => 3, 'namaLengkap' => 'Hendra Gunawan', 'umur' => 45, 'alamat' => 'Jatiwangi, Kabupaten Majalengka', 'noHp' => '085211228899', 'email' => '', 'foto' => ''],
            ['id' => 4, 'namaLengkap' => 'Ujang Kosasih', 'umur' => 40, 'alamat' => 'Cigasong, Kabupaten Majalengka', 'noHp' => '087766554433', 'email' => '', 'foto' => ''],
        ];

        $kendaraan = [
            ['id' => 101, 'kodeKendaraan' => 'E 8102 V', 'jenisKendaraan' => 'Dump Truck', 'merkKendaraan' => 'Hino'],
            ['id' => 102, 'kodeKendaraan' => 'E 8391 V', 'jenisKendaraan' => 'Armroll Truck', 'merkKendaraan' => 'Mitsubishi'],
            ['id' => 103, 'kodeKendaraan' => 'E 8901 V', 'jenisKendaraan' => 'Compactor Truck', 'merkKendaraan' => 'Isuzu'],
            ['id' => 104, 'kodeKendaraan' => 'E 8219 V', 'jenisKendaraan' => 'Dump Truck', 'merkKendaraan' => 'Hino'],
        ];

        foreach ([
            [Armada::class, $armada],
            [Supir::class, $supir],
            [Kendaraan::class, $kendaraan],
            [LokasiAngkut::class, $lokasi],
            [Rute::class, []],
            [Gangguan::class, []],
            [Cover::class, []],
        ] as [$model, $baris]) {
            $model::query()->delete();
            if ($baris !== []) {
                $model::query()->insert($baris);
            }
        }

        Publik::query()->delete();
        Publik::query()->insert([
            ['key' => 'ringkasan', 'data' => $publik],
        ]);
    }
}
