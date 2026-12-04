<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

class SingleLoginManager
{
    private const SESSION_PERSISTENCE_GRACE_SECONDS = 30;

    public function acquire(User $user, string $sessionId): bool
    {
        return DB::transaction(function () use ($user, $sessionId): bool {
            $lock = DB::table('active_login')->where('id', 1)->lockForUpdate()->first();

            if (! $lock) {
                throw new LogicException('The active login lock has not been initialized.');
            }

            $lastActivity = $lock->last_activity_at
                ? Carbon::parse($lock->last_activity_at)
                : null;
            $sessionMissing = $lock->session_id
                && config('session.driver') === 'database'
                && ! $this->sessionExists($lock->session_id);
            $sessionMayStillBePersisting = $lastActivity
                && $lastActivity->copy()->addSeconds(self::SESSION_PERSISTENCE_GRACE_SECONDS)->isFuture();
            $isActive = $lock->session_id
                && $lastActivity
                && $lastActivity->copy()->addMinutes((int) config('session.lifetime', 120))->isFuture()
                && (! $sessionMissing || $sessionMayStillBePersisting);

            if ($isActive && $lock->session_id !== $sessionId) {
                return false;
            }

            DB::table('active_login')->where('id', 1)->update([
                'user_id' => $user->id,
                'session_id' => $sessionId,
                'last_activity_at' => now(),
            ]);

            return true;
        });
    }

    public function touch(User $user, string $sessionId): bool
    {
        if (config('session.driver') === 'database' && ! $this->sessionExists($sessionId)) {
            return false;
        }

        return DB::table('active_login')
            ->where('id', 1)
            ->where('user_id', $user->id)
            ->where('session_id', $sessionId)
            ->update(['last_activity_at' => now()]) === 1;
    }

    public function release(User $user, string $sessionId): void
    {
        DB::table('active_login')
            ->where('id', 1)
            ->where('user_id', $user->id)
            ->where('session_id', $sessionId)
            ->update([
                'user_id' => null,
                'session_id' => null,
                'last_activity_at' => null,
            ]);
    }

    private function sessionExists(string $sessionId): bool
    {
        return DB::connection(config('session.connection') ?: null)
            ->table(config('session.table', 'sessions'))
            ->where('id', $sessionId)
            ->exists();
    }
}
