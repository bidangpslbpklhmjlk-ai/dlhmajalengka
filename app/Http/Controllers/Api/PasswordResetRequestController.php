<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponder;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Permintaan reset password untuk alur closed registration.
 * User mengajukan permintaan; admin memproses secara manual.
 */
class PasswordResetRequestController extends Controller
{
    use ApiResponder;

    /**
     * Terima permintaan reset password dari publik (respons generik anti-enumerasi).
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => ['required', 'string', 'email', 'max:150'],
                'phone' => ['nullable', 'string', 'max:30'],
                'note' => ['nullable', 'string', 'max:500'],
            ], [
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
            ]);

            $email = strtolower(trim((string) $validated['email']));
            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

            // Simpan permintaan sebagai catatan internal admin. Respons tetap generik.
            PasswordResetRequest::query()->create([
                'user_id' => $user?->id,
                'email' => $email,
                'phone' => isset($validated['phone']) ? trim((string) $validated['phone']) : null,
                'note' => isset($validated['note']) ? trim((string) $validated['note']) : null,
                'status' => PasswordResetRequest::STATUS_PENDING,
                'request_ip' => $request->ip(),
            ]);

            return $this->ok([
                'success' => true,
                'message' => 'Jika akun terdaftar, permintaan reset password telah diteruskan ke administrator. Silakan tunggu tindak lanjut dari admin melalui kanal resmi.',
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Gagal mengirim permintaan reset password. Silakan coba lagi.');
        }
    }

    /**
     * Daftar permintaan reset password untuk admin.
     */
    public function index(): JsonResponse
    {
        $requests = PasswordResetRequest::query()
            ->with(['user:id,fullname,email,phone,role', 'processor:id,fullname,email'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        $pendingCount = PasswordResetRequest::query()->where('status', PasswordResetRequest::STATUS_PENDING)->count();

        return $this->ok([
            'success' => true,
            'pending_count' => $pendingCount,
            'requests' => $requests->map(fn (PasswordResetRequest $r) => $this->payload($r))->values(),
        ]);
    }

    /**
     * Tandai permintaan sebagai sudah diproses.
     */
    public function process(Request $request, int $id): JsonResponse
    {
        $resetRequest = PasswordResetRequest::query()->find($id);
        if (! $resetRequest) {
            return $this->fail('Permintaan reset password tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $attributes = [
            'status' => PasswordResetRequest::STATUS_PROCESSED,
            'processed_by' => Auth::id(),
            'processed_at' => now(),
        ];
        if (array_key_exists('admin_note', $validated)) {
            $attributes['admin_note'] = $validated['admin_note'] === null
                ? null
                : trim((string) $validated['admin_note']);
        }

        // Transisi atomik: hanya baris yang masih pending yang boleh berubah,
        // sehingga dua aksi admin bersamaan tidak bisa menulis dua kali.
        $updated = PasswordResetRequest::query()
            ->whereKey($id)
            ->where('status', PasswordResetRequest::STATUS_PENDING)
            ->update($attributes);

        if ($updated === 0) {
            return $this->fail('Hanya permintaan berstatus pending yang dapat diproses.', 422);
        }

        $resetRequest = PasswordResetRequest::query()->findOrFail($id);
        $resetRequest->load(['user:id,fullname,email,phone,role', 'processor:id,fullname,email']);

        AuditLog::record('password_reset.processed', "Memproses permintaan reset password {$resetRequest->email}", $resetRequest, [
            'email' => $resetRequest->email,
            'admin_note' => $resetRequest->admin_note,
        ], $request);

        return $this->ok([
            'success' => true,
            'message' => 'Permintaan reset password ditandai sudah diproses.',
            'request' => $this->payload($resetRequest),
        ]);
    }

    /**
     * Tandai permintaan sebagai ditolak.
     */
    public function reject(Request $request, int $id): JsonResponse
    {
        $resetRequest = PasswordResetRequest::query()->find($id);
        if (! $resetRequest) {
            return $this->fail('Permintaan reset password tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $attributes = [
            'status' => PasswordResetRequest::STATUS_REJECTED,
            'processed_by' => Auth::id(),
            'processed_at' => now(),
        ];
        if (array_key_exists('admin_note', $validated)) {
            $attributes['admin_note'] = $validated['admin_note'] === null
                ? null
                : trim((string) $validated['admin_note']);
        }

        // Transisi atomik: hanya baris yang masih pending yang boleh berubah.
        $updated = PasswordResetRequest::query()
            ->whereKey($id)
            ->where('status', PasswordResetRequest::STATUS_PENDING)
            ->update($attributes);

        if ($updated === 0) {
            return $this->fail('Hanya permintaan berstatus pending yang dapat ditolak.', 422);
        }

        $resetRequest = PasswordResetRequest::query()->findOrFail($id);
        $resetRequest->load(['user:id,fullname,email,phone,role', 'processor:id,fullname,email']);

        AuditLog::record('password_reset.rejected', "Menolak permintaan reset password {$resetRequest->email}", $resetRequest, [
            'email' => $resetRequest->email,
            'admin_note' => $resetRequest->admin_note,
        ], $request);

        return $this->ok([
            'success' => true,
            'message' => 'Permintaan reset password ditandai ditolak.',
            'request' => $this->payload($resetRequest),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(PasswordResetRequest $r): array
    {
        return [
            'id' => (int) $r->id,
            'email' => $r->email,
            'phone' => $r->phone,
            'note' => $r->note,
            'status' => $r->status,
            'user' => $r->user ? [
                'id' => (int) $r->user->id,
                'fullname' => $r->user->fullname,
                'email' => $r->user->email,
                'phone' => $r->user->phone,
                'role' => $r->user->role,
            ] : null,
            'processed_by' => $r->processor ? [
                'id' => (int) $r->processor->id,
                'fullname' => $r->processor->fullname,
            ] : null,
            'processed_at' => $r->processed_at?->toIso8601String(),
            'admin_note' => $r->admin_note,
            'created_at' => $r->created_at?->toIso8601String(),
        ];
    }
}
