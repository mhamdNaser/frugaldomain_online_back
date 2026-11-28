<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $action
 * @property Carbon|null $created_at
 */
class AuditLog extends Model
{
    use Prunable;

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'ip_hash'];

    /**
     * Retention stated in the privacy policy: 12 months.
     *
     * @return Builder<AuditLog>
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subYear());
    }

    public static function record(string $action, ?int $userId): void
    {
        $ip = request()->ip();
        static::create([
            'user_id' => $userId,
            'action' => $action,
            'ip_hash' => $ip ? hash_hmac('sha256', $ip, (string) config('app.key')) : null,
        ]);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
