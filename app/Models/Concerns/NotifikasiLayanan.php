<?php

namespace App\Models\Concerns;

use App\Models\AdminNotifikasi;
use Illuminate\Support\Str;
use Throwable;

/**
 * Otomatis membuat notifikasi admin ketika permohonan layanan dikirim.
 *
 * - Model tanpa draft (status langsung "Pending") -> notifikasi saat created.
 * - Model dengan draft -> notifikasi saat status berubah Draf menjadi Pending.
 * - Notifikasi disimpan ke database untuk admin bidang terkait dan super admin.
 */
trait NotifikasiLayanan
{
    public static function bootNotifikasiLayanan(): void
    {
        static::created(function ($model): void {
            $model->kirimNotifikasiLayanan();
        });

        static::updated(function ($model): void {
            if (
                $model->wasChanged('status')
                && $model->getOriginal('status') === 'Draf'
                && $model->status === 'Pending'
            ) {
                $model->kirimNotifikasiLayanan();
            }
        });
    }

    protected function kirimNotifikasiLayanan(): void
    {
        // Draf belum perlu diberitahukan ke bidang.
        if ($this->status === 'Draf') {
            return;
        }

        $peta = config('bidang.layanan.' . static::class);

        if (! is_array($peta) || empty($peta['bidang'])) {
            return;
        }

        try {
            try {
                $link = route($peta['route']);
            } catch (Throwable $e) {
                // Saat dijalankan dari console sebelum route web dimuat.
                $link = url('/portal-dlh/dashboard');
            }

            $dataNotifikasi = [
                'bidang'         => $peta['bidang'],
                'layanan'        => $peta['label'] ?? class_basename($this),
                'judul'          => 'Permohonan baru: ' . ($peta['label'] ?? 'Layanan'),
                'pemohon'        => $this->namaPemohonNotifikasi(),
                'email_pemohon'  => $this->emailPemohonNotifikasi(),
                'ringkasan'      => $this->ringkasanNotifikasi(),
                'detail'         => $this->detailNotifikasi(),
                'link'           => $link,
            ];

            AdminNotifikasi::create($dataNotifikasi + ['dibaca_oleh' => []]);
        } catch (Throwable $e) {
            // Notifikasi gagal tidak boleh menggagalkan penyimpanan permohonan.
            report($e);
        }

        $this->kirimPushNotifikasi($dataNotifikasi ?? null);
    }

    /** Kirim push notification ke admin bidang terkait dan seluruh super admin. */
    protected function kirimPushNotifikasi(?array $dataNotifikasi): void
    {
        if (! is_array($dataNotifikasi) || empty($dataNotifikasi['bidang'])) {
            return;
        }

        try {
            $penerima = \App\Models\Admin::query()
                ->whereIn('role', [$dataNotifikasi['bidang'], \App\Models\Admin::ROLE_SUPER_ADMIN])
                ->get();

            $judul = (string) ($dataNotifikasi['judul'] ?? 'Permohonan baru');
            $pesan = trim((string) ($dataNotifikasi['pemohon'] ?? 'Pemohon'));
            if (! empty($dataNotifikasi['layanan'])) {
                $pesan = $dataNotifikasi['layanan'] . ' - ' . $pesan;
            }

            app(\App\Services\OneSignalService::class)->sendToAdmins($penerima, $judul, $pesan, [
                'url' => $dataNotifikasi['link'] ?? url('/portal-dlh/notifikasi'),
                'bidang' => $dataNotifikasi['bidang'],
                'layanan' => $dataNotifikasi['layanan'] ?? null,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    protected function namaPemohonNotifikasi(): string
    {
        foreach (['nama_pemohon', 'nama_penanggung_jawab', 'nama_sekolah', 'nama_badan_usaha'] as $field) {
            if (! empty($this->{$field})) {
                return (string) $this->{$field};
            }
        }

        return 'Pemohon';
    }

    protected function emailPemohonNotifikasi(): ?string
    {
        foreach (['email', 'email_pemohon', 'email_pic', 'email_penanggung_jawab'] as $field) {
            if (! empty($this->{$field}) && filter_var($this->{$field}, FILTER_VALIDATE_EMAIL) !== false) {
                return (string) $this->{$field};
            }
        }

        return null;
    }

    protected function ringkasanNotifikasi(): string
    {
        foreach (['nama_kegiatan', 'nama_instansi', 'nama_sekolah', 'alamat_lokasi', 'lokasi_kegiatan'] as $field) {
            if (! empty($this->{$field})) {
                return mb_strimwidth((string) $this->{$field}, 0, 120, '…');
            }
        }

        return '';
    }

    /** Ringkasan seluruh isi formulir yang dikirim pemohon. */
    protected function detailNotifikasi(): array
    {
        $dilewati = [
            '_id', 'id', 'created_at', 'updated_at', 'status',
            'draft_token', 'tanggal_kirim', 'remember_token', 'password',
        ];

        $detail = [];

        foreach ($this->getAttributes() as $field => $value) {
            if (in_array($field, $dilewati, true) || $value === null || $value === '') {
                continue;
            }

            if (is_array($value)) {
                $value = collect($value)
                    ->map(function ($item): string {
                        if (is_array($item)) {
                            return (string) ($item['nama_asli'] ?? $item['nama'] ?? $item['name'] ?? $item['path'] ?? '');
                        }

                        return is_scalar($item) ? (string) $item : '';
                    })
                    ->filter()
                    ->implode(', ');
            } elseif (is_bool($value)) {
                $value = $value ? 'Ya' : 'Tidak';
            } elseif (is_object($value) && method_exists($value, '__toString')) {
                $value = (string) $value;
            }

            if (! is_scalar($value) || $value === '') {
                continue;
            }

            // Path berkas cukup ditampilkan nama filenya saja.
            if (str_starts_with((string) $field, 'file_') && str_contains((string) $value, '/')) {
                $value = basename($value);
            }

            $detail[] = [
                'label' => Str::headline(str_replace('_', ' ', $field)),
                'value' => mb_strimwidth((string) $value, 0, 500, '…'),
            ];
        }

        return $detail;
    }
}
