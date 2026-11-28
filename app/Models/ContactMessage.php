<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $subject
 * @property string $message
 * @property string $locale
 * @property Carbon|null $read_at
 * @property Carbon|null $created_at
 */
class ContactMessage extends Model
{
    use Prunable;

    public const UPDATED_AT = null;

    protected $casts = ['read_at' => 'datetime'];

    protected $fillable = ['name', 'email', 'subject', 'message', 'locale', 'ip_hash'];

    /**
     * Retention stated in the privacy policy: 12 months.
     *
     * @return Builder<ContactMessage>
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subYear());
    }
}
