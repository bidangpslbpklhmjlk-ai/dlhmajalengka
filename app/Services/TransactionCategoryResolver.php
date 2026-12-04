<?php

namespace App\Services;

use App\Models\RitasiTransaction;
use App\Models\Truck;
use Illuminate\Support\Collection;

/**
 * Menentukan kategori transaksi dengan aturan cadangan yang kompatibel.
 *
 * Resolusi nama kategori sebuah transaksi, identik dengan subquery SQL di
 * api/common.php::getTransactionsForPeriods():
 *   1. kategori truck master yang terhubung (truck_id),
 *   2. jika tidak ada: kategori truck lain dengan nopol sama (UPPER match),
 *   3. jika tetap tidak ada: 'ARM ROLL'.
 */
class TransactionCategoryResolver
{
    /** @var Collection<string, string> Peta nopol ternormalisasi ke nama kategori fallback. */
    private Collection $categoryByNopol;

    /**
     * Menyiapkan cadangan kategori berdasarkan nopol untuk transaksi yang belum punya kategori.
     *
     * @param  Collection<int, RitasiTransaction>  $transactions
     */
    public function __construct(Collection $transactions)
    {
        // Nopol transaksi yang tidak punya truck master berkategori → butuh fallback
        $needFallback = $transactions
            ->filter(fn (RitasiTransaction $tx) => ! ($tx->truck && $tx->truck->category_id && $tx->truck->category))
            ->map(fn (RitasiTransaction $tx) => mb_strtoupper(trim((string) $tx->nopol_snapshot)))
            ->filter(fn (string $nopol) => $nopol !== '')
            ->unique()
            ->values();

        $this->categoryByNopol = collect();

        // Ambil kategori dari master truck lain dengan nopol sama sebagai fallback.
        if ($needFallback->isNotEmpty()) {
            $placeholders = $needFallback->map(fn () => '?')->implode(', ');

            Truck::query()
                ->with('category')
                ->whereRaw("UPPER(nopol) IN ($placeholders)", $needFallback->all())
                ->orderBy('id')
                ->get()
                ->each(function (Truck $truck) {
                    $key = mb_strtoupper($truck->nopol);
                    if (! $this->categoryByNopol->has($key) && $truck->category) {
                        $this->categoryByNopol[$key] = $truck->category->name;
                    }
                });
        }
    }

    /**
     * Menentukan nama kategori untuk sebuah transaksi.
     */
    public function resolve(RitasiTransaction $tx): string
    {
        // Prioritas 1: kategori dari relasi truck langsung.
        if ($tx->truck && $tx->truck->category) {
            return $tx->truck->category->name;
        }

        // Prioritas 2: fallback by nopol, lalu default ARM ROLL.
        $key = mb_strtoupper(trim((string) $tx->nopol_snapshot));

        return $this->categoryByNopol[$key] ?? 'ARM ROLL';
    }
}
