<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

class AuditLog extends Model
{
    protected $fillable = [
        'actor_user_id',
        'actor_name',
        'action',
        'target_type',
        'target_id',
        'summary',
        'metadata',
        'ip_address',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public static function record(string $action, string $summary, ?Model $target = null, ?array $metadata = null, ?Request $request = null): void
    {
        try {
            $req = $request ?? request();
            $actor = $req?->user();

            static::query()->create([
                'actor_user_id' => $actor?->id,
                'actor_name' => $actor?->fullname,
                'action' => $action,
                'target_type' => $target ? $target->getMorphClass() : null,
                'target_id' => $target?->getKey(),
                'summary' => $summary,
                'metadata' => $metadata,
                'ip_address' => $req?->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
