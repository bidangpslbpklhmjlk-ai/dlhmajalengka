<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\PeriodOwnershipException;
use App\Http\Concerns\ApiResponder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ClosePeriodeRequest;
use App\Http\Requests\Api\DeletePeriodeRequest;
use App\Http\Requests\Api\StorePeriodeRequest;
use App\Models\Period;
use App\Models\RitasiSource;
use App\Models\RitasiTransaction;
use App\Services\PeriodeQueryService;
use App\Services\PeriodSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Controller API untuk mengambil, menyimpan, menutup, dan menghapus data periode.
 */
class PeriodeController extends Controller
{
    use ApiResponder;

    /**
     * Menyiapkan controller beserta service query dan sinkronisasi periode.
     */
    public function __construct(
        private PeriodeQueryService $queryService,
        private PeriodSyncService $syncService,
    ) {}

    /**
     * Mengambil satu periode berdasarkan ID atau tanggal.
     * Admin dapat memantau periode lintas pengguna (read-only).
     */
    public function show(): JsonResponse
    {
        try {
            $periodId = request()->query('period_id') ?? request()->query('id');
            $dateKey = trim((string) request()->query('date_key', request()->query('date', '')));
            $user = request()->user();

            return $this->ok($this->queryService->showPayload(
                $periodId !== null ? (int) $periodId : 0,
                $dateKey,
                (int) $user->id,
                $user->isAdmin(),
            ));
        } catch (Throwable $e) {
            Log::error('Gagal memuat data periode', ['exception' => $e]);

            return $this->fail('Gagal memuat data periode. Silakan coba lagi.');
        }
    }

    /**
     * Menampilkan daftar riwayat periode. Admin dapat memantau lintas pengguna.
     */
    public function index(): JsonResponse
    {
        try {
            $user = request()->user();

            return $this->ok($this->queryService->riwayatPayload((int) $user->id, $user->isAdmin()));
        } catch (Throwable $e) {
            Log::error('Gagal memuat riwayat periode', ['exception' => $e]);

            return $this->fail('Gagal memuat riwayat periode. Silakan coba lagi.');
        }
    }

    /**
     * Menyimpan dan menyinkronkan seluruh data ritasi periode.
     */
    public function store(StorePeriodeRequest $request): JsonResponse
    {
        try {
            return $this->ok($this->syncService->sync(
                $request->validated(),
                (int) $request->user()->id
            ));
        } catch (PeriodOwnershipException $e) {
            // Status 404 dipertahankan untuk penolakan kepemilikan (kontrak frontend),
            // tetapi detail exception tidak pernah dikirim ke klien.
            return $this->fail('Gagal menyimpan data ke database.', 404);
        } catch (Throwable $e) {
            Log::error('Gagal menyimpan data periode', ['exception' => $e]);

            return $this->fail('Gagal menyimpan data ke database.');
        }
    }

    /**
     * Menutup periode dan menandainya sebagai riwayat resmi.
     */
    public function close(ClosePeriodeRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            $dateKey = isset($data['date_key']) ? trim($data['date_key']) : now()->toDateString();
            $title = isset($data['title']) ? trim($data['title']) : "PERIODE {$dateKey}";
            $periodId = ! empty($data['period_id']) ? (int) $data['period_id'] : 0;

            $userId = (int) $request->user()->id;

            // Penutupan hanya mengubah periode yang memang sudah ada dan
            // menjadi milik user ini. Tidak boleh membuat record baru:
            // periode yang tampil di Riwayat harus bertahan dengan is_closed = 1.
            $closedPeriod = DB::transaction(function () use ($periodId, $dateKey, $title, $userId) {
                $query = Period::query()->where('user_id', $userId)->lockForUpdate();

                $period = $periodId > 0
                    ? $query->find($periodId)
                    : ($dateKey !== '' ? $query->whereDate('date_key', $dateKey)->first() : null);

                if (! $period) {
                    return null;
                }

                $period->title = $title;
                $period->is_closed = true;
                // `saved_at` adalah waktu simpan asli; penutupan hanya mengubah updated_at.
                $period->updated_at = now();
                $period->save();

                return $period;
            });

            if (! $closedPeriod) {
                return $this->fail('Periode tidak ditemukan untuk akun ini.', 404);
            }

            return $this->ok([
                'success' => true,
                'message' => 'Periode harian berhasil ditutup dan disimpan ke riwayat resmi.',
                'period_id' => (int) $closedPeriod->id,
            ]);
        } catch (Throwable $e) {
            Log::error('Gagal menutup periode', ['exception' => $e]);

            return $this->fail('Gagal menutup periode. Silakan coba lagi.');
        }
    }

    /**
     * Menghapus periode beserta transaksi dan sumber sampah milik pengguna yang login.
     */
    public function destroy(DeletePeriodeRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            $rawPeriodId = $data['period_id'] ?? $data['id'] ?? $data['db_id'] ?? 0;
            $periodId = 0;
            if (is_numeric($rawPeriodId)) {
                $periodId = (int) $rawPeriodId;
            } elseif (is_string($rawPeriodId) && str_starts_with($rawPeriodId, 'period_')) {
                $sub = substr($rawPeriodId, 7);
                if (is_numeric($sub) && (int) $sub < 1000000000) {
                    $periodId = (int) $sub;
                }
            }

            $dateKey = isset($data['date_key']) ? trim($data['date_key']) : (isset($data['dateKey']) ? trim($data['dateKey']) : '');

            if (! $periodId && $dateKey === '') {
                throw new \RuntimeException('ID atau Date Key Periode wajib diisi.');
            }

            $userId = (int) $request->user()->id;

            $deletedPeriodId = DB::transaction(function () use ($periodId, $dateKey, $userId) {
                if (! $periodId && $dateKey !== '') {
                    $periodId = (int) (Period::query()
                        ->where('user_id', $userId)
                        ->whereDate('date_key', $dateKey)
                        ->value('id') ?? 0);
                }

                // Pastikan periode benar-benar milik user yang sedang login.
                $owned = $periodId > 0
                    && Period::query()->where('user_id', $userId)->where('id', $periodId)->exists();

                if (! $owned) {
                    throw new \RuntimeException('Data periode tidak ditemukan untuk akun ini.');
                }

                $txIds = RitasiTransaction::query()
                    ->where('user_id', $userId)
                    ->where('period_id', $periodId)
                    ->pluck('id')
                    ->all();

                if (! empty($txIds)) {
                    RitasiSource::query()
                        ->where('user_id', $userId)
                        ->whereIn('transaction_id', $txIds)
                        ->delete();
                }

                RitasiTransaction::query()
                    ->where('user_id', $userId)
                    ->where('period_id', $periodId)
                    ->delete();
                Period::query()->where('user_id', $userId)->where('id', $periodId)->delete();

                return $periodId;
            });

            return $this->ok([
                'success' => true,
                'message' => 'Periode dan seluruh data ritasi berhasil dihapus dari database.',
                'deleted_period_id' => $deletedPeriodId,
            ]);
        } catch (Throwable $e) {
            // 400 dipertahankan sebagai kontrak existing untuk payload/kepemilikan invalid.
            Log::error('Gagal menghapus periode', ['exception' => $e]);

            return $this->fail('Gagal menghapus periode. Periksa kembali data yang akan dihapus.', 400);
        }
    }
}
