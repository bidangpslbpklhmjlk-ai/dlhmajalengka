<?php

namespace App\Services;

use App\Models\CategoryTruck;
use App\Models\Period;

/**
 * Menyusun data periode/riwayat agar tetap kompatibel dengan endpoint lama.
 *
 * Menyusun payload JSON periode/riwayat dengan format yang IDENTIK dengan
 * api/get_periode.php & api/get_riwayat.php (termasuk fallback kategori
 * "ARM ROLL" dan resolusi kategori lewat nopol_snapshot).
 */
class PeriodeQueryService
{
    /** @var array<int, string>|null Cache nama kategori master urut prioritas. */
    private ?array $masterCatNames = null;

    /**
     * Menyusun data untuk permintaan satu periode.
     *
     * Muat SATU periode: pencarian by ID mengembalikan periode tertutup,
     * pencarian by tanggal hanya periode aktif (logika native dipertahankan).
     * Admin monitoring dapat melihat periode lintas pengguna (read-only).
     *
     * @return array<string, mixed>
     */
    public function showPayload(?int $periodId, string $dateKey, int $userId, bool $monitorAll = false): array
    {
        // Native: tanpa param apa pun, tanggal default = hari ini
        if ($dateKey === '' && $periodId <= 0) {
            $dateKey = now()->toDateString();
        }

        $period = null;
        $foundById = false;
        $scope = fn ($q) => $monitorAll ? $q : $q->where('user_id', $userId);

        // Pencarian by ID diprioritaskan dan boleh mengembalikan periode tertutup.
        if ($periodId > 0) {
            $period = $scope(Period::query())->find($periodId);
            $foundById = $period !== null;
        }

        // Fallback pencarian by date_key bila ID tidak ditemukan/tidak diberikan.
        if (! $period && $dateKey !== '') {
            $period = $scope(Period::query())->whereDate('date_key', $dateKey)->orderByDesc('id')->first();
        }

        // Pencarian by tanggal tidak boleh mengembalikan periode yang sudah tertutup.
        if ($period && ! $foundById && $period->is_closed) {
            $period = null;
        }

        return [
            'success' => true,
            'data' => $this->buildPeriodData($period, $dateKey),
        ];
    }

    /**
     * Menyusun data untuk daftar riwayat periode resmi.
     *
     * Seluruh periode resmi: sudah ditutup ATAU tanggal lampau (logika native).
     * Admin monitoring dapat melihat riwayat lintas pengguna.
     *
     * @return array<string, mixed>
     */
    public function riwayatPayload(int $userId, bool $monitorAll = false): array
    {
        $today = now()->toDateString();

        // Ambil periode tertutup atau lampau beserta relasi yang dibutuhkan payload.
        $query = Period::query()
            ->where(fn ($q) => $q->where('is_closed', true)
                ->orWhereDate('date_key', '<', $today))
            ->with([
                'user:id,fullname,email,role',
                'transactions' => fn ($q) => $q->orderBy('id'),
                'transactions.sources' => fn ($q) => $q->orderBy('source_order'),
                'transactions.truck.category',
            ])
            ->orderByDesc('date_key')
            ->orderByDesc('id');

        if (! $monitorAll) {
            $query->where('user_id', $userId);
        }

        $periods = $query->get();

        $masterCatNames = $this->masterCategoryNames();
        $categoryResolver = new TransactionCategoryResolver($periods->flatMap->transactions);

        // Format setiap periode ke shape JSON legacy.
        $historyList = [];
        foreach ($periods as $period) {
            $historyList[] = $this->formatPeriod($period, $masterCatNames, $categoryResolver);
        }

        return ['success' => true, 'data' => $historyList];
    }

    /**
     * Memuat relasi dan memformat data satu periode.
     *
     * @return array<string, mixed>
     */
    private function buildPeriodData(?Period $period, string $dateKey): array
    {
        // Tentukan dateKey efektif: dari periode bila ada, else input/default hari ini.
        $actualDateKey = $period
            ? $period->date_key->toDateString()
            : ($dateKey ?: now()->toDateString());

        // Muat relasi yang dibutuhkan untuk format payload.
        if ($period) {
            $period->loadMissing([
                'user:id,fullname,email,role',
                'transactions' => fn ($q) => $q->orderBy('id'),
                'transactions.sources' => fn ($q) => $q->orderBy('source_order'),
                'transactions.truck.category',
            ]);
        }

        $categoryResolver = new TransactionCategoryResolver($period?->transactions ?? collect());

        return $this->formatPeriod($period, $this->masterCategoryNames(), $categoryResolver, $actualDateKey);
    }

    /**
     * Memformat periode ke bentuk data API yang sudah dipakai frontend.
     *
     * Struktur payload satu periode: kategori master dulu (urut prioritas),
     * kategori di luar master ditambahkan sesuai urutan transaksi ditemukan.
     *
     * @param  array<int, string>  $masterCatNames
     * @return array<string, mixed>
     */
    private function formatPeriod(?Period $period, array $masterCatNames, TransactionCategoryResolver $resolver, ?string $actualDateKey = null): array
    {
        $actualDateKey ??= $period?->date_key->toDateString();

        // Inisialisasi bucket kategori master agar urutan tetap stabil.
        $categoriesMap = [];
        foreach ($masterCatNames as $catName) {
            $categoriesMap[$catName] = [];
        }
        $extraCategories = [];

        // Kelompokkan transaksi ke kategori master atau kategori ekstra.
        foreach ($period?->transactions ?? [] as $tx) {
            $catName = $resolver->resolve($tx);

            $truckData = [
                'id' => 'db_'.$tx->id,
                'nopol' => $tx->nopol_snapshot,
                'sopir' => $tx->sopir_snapshot,
                'sources' => $tx->sources->isNotEmpty() ? $tx->sources->pluck('source_name')->all() : [''],
                'rit' => (int) $tx->rit,
                'tonase' => (float) $tx->tonase,
            ];

            if (array_key_exists($catName, $categoriesMap)) {
                $categoriesMap[$catName][] = $truckData;
            } elseif (! isset($extraCategories[$catName])) {
                $extraCategories[$catName] = [$truckData];
            } else {
                $extraCategories[$catName][] = $truckData;
            }
        }

        // Susun kategori master terlebih dahulu, lalu kategori ekstra.
        $categories = [];
        foreach ($categoriesMap as $catName => $trucks) {
            $categories[] = ['name' => $catName, 'trucks' => $trucks];
        }
        foreach ($extraCategories as $catName => $trucks) {
            $categories[] = ['name' => $catName, 'trucks' => $trucks];
        }

        // Kembalikan shape payload legacy yang diharapkan frontend.
        return [
            'id' => $period ? 'period_'.$period->id : null,
            'db_id' => $period ? (int) $period->id : null,
            'user_id' => $period ? (int) $period->user_id : null,
            'user_name' => $period?->user?->fullname,
            'user_email' => $period?->user?->email,
            'title' => $period ? $period->title : 'PERIODE '.$actualDateKey,
            'dateKey' => $actualDateKey,
            'is_closed' => $period ? (int) $period->is_closed : 0,
            'savedAt' => $period?->saved_at?->format('Y-m-d H:i:s'),
            'updatedAt' => $period?->updated_at?->format('Y-m-d H:i:s'),
            'categories' => $categories,
        ];
    }

    /**
     * Mengambil nama kategori master sesuai urutan prioritas, dengan cadangan bawaan.
     *
     * @return array<int, string>
     */
    private function masterCategoryNames(): array
    {
        // Cache hasil dalam instance service untuk menghindari query berulang.
        if ($this->masterCatNames !== null) {
            return $this->masterCatNames;
        }

        $names = CategoryTruck::query()->orderBy('priority_order')->pluck('name')->all();

        // Fallback daftar default bila master kategori kosong.
        return $this->masterCatNames = $names !== []
            ? $names
            : ['ARM ROLL', 'D TRUCK', 'APV', 'BECAK MOTOR', 'LAINNYA'];
    }
}
