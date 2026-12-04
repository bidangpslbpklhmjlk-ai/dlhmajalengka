<?php

namespace App\Services;

use App\Exceptions\PeriodOwnershipException;
use App\Models\CategoryTruck;
use App\Models\Period;
use App\Models\RitasiSource;
use App\Models\RitasiTransaction;
use App\Models\Truck;
use Illuminate\Support\Facades\DB;

/**
 * Menyinkronkan data periode dari frontend ke MySQL.
 *
 * Logika penyimpanan/sinkronisasi data ritasi ke MySQL — mirror 1:1
 * api/save_periode_data.php: upsert header periode, replace-all transaksi
 * & sumber sampah, upsert truck berdasarkan nopol (semuanya dalam 1 transaksi DB).
 */
class PeriodSyncService
{
    /**
     * Menyinkronkan data periode milik pengguna.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws \RuntimeException
     * @throws PeriodOwnershipException
     */
    public function sync(array $data, int $userId, bool $preserveTruckMaster = false): array
    {
        if (empty($data)) {
            throw new \RuntimeException('Payload JSON tidak valid atau kosong.');
        }

        // Lindungi replace-all: tanpa kategori, payload tidak boleh menghapus transaksi lama.
        if (! isset($data['categories']) || ! is_array($data['categories']) || $data['categories'] === []) {
            throw new \RuntimeException('Data kategori periode wajib diisi.');
        }

        // Bagian ini mengekstrak ID periode dari berbagai bentuk payload frontend.
        // Mendukung period_id, db_id, angka langsung, atau format "period_N".
        $periodId = 0;
        if (! empty($data['period_id'])) {
            $periodId = (int) $data['period_id'];
        } elseif (! empty($data['db_id'])) {
            $periodId = (int) $data['db_id'];
        } elseif (! empty($data['id'])) {
            if (is_numeric($data['id'])) {
                $periodId = (int) $data['id'];
            } elseif (is_string($data['id']) && str_starts_with($data['id'], 'period_')) {
                $sub = substr($data['id'], 7);
                if (is_numeric($sub) && (int) $sub < 1000000000) {
                    $periodId = (int) $sub;
                }
            }
        }

        // Bagian ini menormalkan field utama periode agar aman diproses.
        $dateKey = isset($data['dateKey']) ? trim($data['dateKey']) : (isset($data['date_key']) ? trim($data['date_key']) : now()->toDateString());
        $title = isset($data['title']) ? trim($data['title']) : "PERIODE {$dateKey}";
        $isClosed = isset($data['is_closed']) ? (int) $data['is_closed'] : (isset($data['isClosed']) ? (int) $data['isClosed'] : 0);
        $categories = $data['categories'];

        // Validasi bentuk kategori sebelum replace-all: payload malformed tidak boleh
        // menghapus transaksi lama hanya karena loop kategori tidak menemukan truk.
        foreach ($categories as $category) {
            if (! is_array($category) || ! isset($category['trucks']) || ! is_array($category['trucks'])) {
                throw new \RuntimeException('Data kategori periode tidak valid.');
            }
        }

        // Logika bisnis: periode tanggal lampau dianggap otomatis tertutup, sama seperti command auto-close.
        // Periode hari ini mengikuti status yang dikirim payload.
        $autoClosed = $dateKey !== '' && $dateKey < now()->toDateString();

        // Proses simpan dijalankan dalam transaksi DB agar header, transaksi, dan sumber tetap konsisten.
        $periodId = DB::transaction(function () use ($periodId, $dateKey, $title, $isClosed, $autoClosed, $categories, $userId, $preserveTruckMaster) {
            // Langkah ini mencari periode milik user: utamakan ID, lalu fallback ke tanggal.
            $periodRow = $periodId > 0
                ? Period::query()->where('user_id', $userId)->find($periodId)
                : null;

            // Validasi kepemilikan: ID periode ada tapi bukan milik user ini.
            if ($periodId > 0 && ! $periodRow) {
                throw new PeriodOwnershipException('Periode tidak ditemukan untuk akun ini.');
            }

            if (! $periodRow && ! empty($dateKey)) {
                $periodRow = Period::query()->where('user_id', $userId)->whereDate('date_key', $dateKey)->first();
            }

            if ($periodRow) {
                // Jika periode sudah ada, perbarui headernya dengan menjaga aturan status tutup.
                $periodId = (int) $periodRow->id;
                $currentClosed = (int) $periodRow->is_closed;

                // Validasi bisnis: periode yang sudah ditutup tidak boleh diubah lewat input harian biasa.
                // Pengecualian: alur Edit Periode mengirim is_closed=1 sehingga perubahan tetap diizinkan.
                if ($currentClosed === 1 && $isClosed !== 1) {
                    throw new \RuntimeException('Periode ini sudah ditutup dan tidak dapat diubah melalui input harian. Gunakan menu Edit Periode.');
                }

                // Logika ini memastikan periode tertutup tetap tertutup (tidak dibuka kembali).
                $finalClosed = ($isClosed === 1 || $currentClosed === 1 || $autoClosed) ? 1 : 0;

                $periodRow->title = $title;
                $periodRow->date_key = $dateKey;
                $periodRow->is_closed = $finalClosed === 1;
                $periodRow->updated_at = now();
                $periodRow->save();
            } else {
                // Jika periode belum ada, buat header periode baru milik user ini.
                $periodId = (int) Period::query()->create([
                    'title' => $title,
                    'date_key' => $dateKey,
                    'is_closed' => $isClosed === 1 || $autoClosed,
                    'user_id' => $userId,
                ])->id;
            }

            // Langkah replace-all: hapus sumber dan transaksi lama agar data lama tidak bercampur dengan payload baru.
            $oldTxIds = RitasiTransaction::query()
                ->where('user_id', $userId)
                ->where('period_id', $periodId)
                ->pluck('id')
                ->all();

            if (! empty($oldTxIds)) {
                RitasiSource::query()
                    ->where('user_id', $userId)
                    ->whereIn('transaction_id', $oldTxIds)
                    ->delete();
            }

            RitasiTransaction::query()
                ->where('user_id', $userId)
                ->where('period_id', $periodId)
                ->delete();

            // Langkah simpan ulang: telusuri payload kategori/truk dan buat transaksi + sumber baru.
            foreach ($categories as $cat) {
                $catName = isset($cat['name']) ? strtoupper(trim($cat['name'])) : 'ARM ROLL';
                $trucks = isset($cat['trucks']) && is_array($cat['trucks']) ? $cat['trucks'] : [];

                // Pastikan kategori armada ada di master; jika belum ada, buat baru.
                $category = CategoryTruck::query()->whereRaw('UPPER(name) = ?', [$catName])->first();
                if (! $category) {
                    $category = CategoryTruck::query()->create(['name' => $catName]);
                }

                foreach ($trucks as $t) {
                    // Normalisasi data truk dari payload agar format konsisten di database.
                    $nopol = isset($t['nopol']) ? strtoupper(trim($t['nopol'])) : '';
                    $sopir = isset($t['sopir']) ? strtoupper(trim($t['sopir'])) : '';
                    $rit = isset($t['rit']) ? (int) $t['rit'] : 0;
                    $tonase = isset($t['tonase']) ? (float) $t['tonase'] : 0.0;
                    $sources = isset($t['sources']) && is_array($t['sources']) ? $t['sources'] : [];

                    // Cek apakah ada sumber sampah yang benar-benar terisi.
                    $hasFilledSources = false;
                    foreach ($sources as $s) {
                        if (! empty(trim($s))) {
                            $hasFilledSources = true;
                            break;
                        }
                    }

                    // Logika ini melewati baris kosong agar tidak membuat transaksi sampah di database.
                    if ($nopol === '' && $rit === 0 && ! $hasFilledSources) {
                        continue;
                    }

                    // Master armada bersifat global: cari berdasarkan nopol agar tidak membuat duplikat armada.
                    $truck = Truck::query()
                        ->whereRaw('UPPER(nopol) = ?', [$nopol])
                        ->first();

                    if (! $truck && $nopol !== '') {
                        // Jika armada belum terdaftar, buat data master armada baru.
                        $truck = Truck::query()->create([
                            'category_id' => $category->id,
                            'nopol' => $nopol,
                            'sopir' => $sopir,
                        ]);
                    } elseif ($truck && $sopir !== '' && ! $preserveTruckMaster) {
                        // Jika armada sudah ada, perbarui nama sopir kecuali mode sinkron meminta master dipertahankan.
                        $truck->sopir = $sopir;
                        $truck->updated_at = now();
                        $truck->save();
                    }

                    // Simpan transaksi ritasi sebagai snapshot periode milik user.
                    $transaction = RitasiTransaction::query()->create([
                        'period_id' => $periodId,
                        'user_id' => $userId,
                        'truck_id' => $truck?->id,
                        'nopol_snapshot' => $nopol,
                        'sopir_snapshot' => $sopir,
                        'rit' => $rit,
                        'tonase' => $tonase,
                    ]);

                    // Simpan daftar sumber sampah sesuai urutan input agar urutan tampilan tetap terjaga.
                    $order = 1;
                    foreach ($sources as $srcName) {
                        $cleanSrc = trim($srcName);
                        if ($cleanSrc !== '') {
                            RitasiSource::query()->create([
                                'transaction_id' => $transaction->id,
                                'user_id' => $userId,
                                'source_name' => strtoupper($cleanSrc),
                                'source_order' => $order++,
                            ]);
                        }
                    }
                }
            }

            return $periodId;
        });

        return [
            'success' => true,
            'message' => 'Data berhasil disimpan dan disinkronkan ke MySQL.',
            'period_id' => $periodId,
            'date_key' => $dateKey,
        ];
    }
}
