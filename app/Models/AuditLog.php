<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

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
}
