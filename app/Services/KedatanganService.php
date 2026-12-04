<?php

namespace App\Services;

use App\Models\CategoryTruck;
use App\Models\Period;
use App\Models\RitasiSource;
use App\Models\RitasiTransaction;
use App\Models\Truck;
use Illuminate\Support\Facades\DB;

/**
 * Mencatat kedatangan armada dan menambah akumulasi rit/tonase periode.
 *
 * Pencatatan kedatangan armada (+1 rit) — mirror 1:1 api/simpan_kedatangan.php:
 * cari atau buat periode berdasarkan tanggal, lalu akumulasikan rit dan tonase per (nopol, sopir),
 * append sumber sampah, dan tanggal lampau otomatis berstatus tertutup.
 */
class KedatanganService
{
    /**
     * Mencatat satu kedatangan armada untuk pengguna terkait.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function record(array $data, int $userId): array
    {
        $inputDate = trim((string) ($data['tanggal'] ?? ''));
        $category = strtoupper(trim((string) ($data['kategori'] ?? 'ARM ROLL')));
        if ($category === '') {
            $category = 'ARM ROLL';
        }
        $nopol = strtoupper(trim((string) ($data['nopol'] ?? '')));
        $sopir = strtoupper(trim((string) ($data['sopir'] ?? '')));
        $sumber = strtoupper(trim((string) ($data['sumber'] ?? 'KEDATANGAN TPA')));
        if ($sumber === '') {
            $sumber = 'KEDATANGAN TPA';
        }
        $tonase = (float) ($data['tonase'] ?? 2.5);
        $periodTitle = strtoupper(trim((string) ($data['period_title'] ?? '')));

        // Logika bisnis: kedatangan pada tanggal lampau langsung masuk periode tertutup/riwayat.
        $todayKey = now()->toDateString();
        $isPastDate = $inputDate < $todayKey;
        $periodClosedFlag = $isPastDate ? 1 : 0;

        // Proses pencatatan dibungkus transaksi DB agar periode, transaksi, dan sumber tersimpan konsisten.
        $result = DB::transaction(function () use ($inputDate, $category, $nopol, $sopir, $sumber, $tonase, $periodTitle, $isPastDate, $periodClosedFlag, $userId) {
            // Langkah 1: cari periode milik user pada tanggal kedatangan; jika belum ada, buat header periode baru.
            $period = Period::query()->where('user_id', $userId)->whereDate('date_key', $inputDate)->first();

            if (! $period) {
                if ($periodTitle === '') {
                    $periodTitle = "PERIODE {$inputDate}";
                }
                $periodId = (int) Period::query()->create([
                    'title' => $periodTitle,
                    'date_key' => $inputDate,
                    'is_closed' => $periodClosedFlag === 1,
                    'user_id' => $userId,
                ])->id;
                $periodIsClosed = $periodClosedFlag;
            } else {
                $periodId = (int) $period->id;
                $periodIsClosed = $isPastDate ? 1 : (int) $period->is_closed;
                // Logika ini memastikan periode tanggal lampau tetap tertutup saat ada kedatangan baru.
                if ($isPastDate) {
                    $period->is_closed = true;
                }
                $period->updated_at = now();
                $period->save();
            }

            // Langkah 2: cari armada di master global berdasarkan nopol (master tidak dipisah per user).
            $truck = Truck::query()
                ->whereRaw('UPPER(nopol) = ?', [$nopol])
                ->orderByRaw('is_active DESC, id ASC')
                ->first();
            $truckId = $truck?->id;

            // Jika armada belum ada di master, daftarkan agar kategori dan identitas armada tetap konsisten.
            if (! $truckId && $nopol !== '') {
                $categoryRow = CategoryTruck::query()->whereRaw('UPPER(name) = ?', [$category])->first();
                if (! $categoryRow) {
                    $categoryRow = CategoryTruck::query()->create(['name' => $category]);
                }
                $truck = Truck::query()->create([
                    'category_id' => (int) $categoryRow->id,
                    'nopol' => $nopol,
                    'sopir' => $sopir,
                ]);
                $truckId = (int) $truck->id;
            }

            // Langkah 3: cari transaksi ritasi existing untuk kombinasi nopol+sopir pada periode yang sama.
            $existingTx = RitasiTransaction::query()
                ->where('user_id', $userId)
                ->where('period_id', $periodId)
                ->whereRaw('UPPER(nopol_snapshot) = ?', [$nopol])
                ->whereRaw('UPPER(sopir_snapshot) = ?', [$sopir])
                ->first();

            if ($existingTx) {
                // Jika sudah ada, akumulasikan rit dan tonase kedatangan baru.
                $txId = (int) $existingTx->id;
                $newRit = (int) $existingTx->rit + 1;
                $newTonase = (float) $existingTx->tonase + $tonase;

                $existingTx->rit = $newRit;
                $existingTx->tonase = $newTonase;
                $existingTx->updated_at = now();
                $existingTx->save();
            } else {
                // Jika belum ada, buat transaksi ritasi baru untuk kedatangan pertama.
                $transaction = RitasiTransaction::query()->create([
                    'period_id' => $periodId,
                    'user_id' => $userId,
                    'truck_id' => $truckId,
                    'nopol_snapshot' => $nopol,
                    'sopir_snapshot' => $sopir,
                    'rit' => 1,
                    'tonase' => $tonase,
                ]);
                $txId = (int) $transaction->id;
                $newRit = 1;
                $newTonase = $tonase;
            }

            // Langkah 4: catat sumber sampah baru dengan urutan setelah entri terakhir.
            $nextOrder = (int) (RitasiSource::query()->where('transaction_id', $txId)->max('source_order') ?? 0) + 1;

            RitasiSource::query()->create([
                'transaction_id' => $txId,
                'user_id' => $userId,
                'source_name' => $sumber,
                'source_order' => $nextOrder,
            ]);

            return compact('periodId', 'periodIsClosed', 'txId', 'newRit', 'newTonase');
        });

        return [
            'success' => true,
            'message' => "Kedatangan armada {$nopol} ({$sopir}) berhasil dicatat!",
            'data' => [
                'period_id' => $result['periodId'],
                'date_key' => $inputDate,
                'is_past_date' => $isPastDate,
                'is_closed' => $result['periodIsClosed'],
                'transaction_id' => $result['txId'],
                'nopol' => $nopol,
                'sopir' => $sopir,
                'rit_ke' => $result['newRit'],
                'total_tonase' => $result['newTonase'],
                'sumber_tercatat' => $sumber,
            ],
        ];
    }
}
