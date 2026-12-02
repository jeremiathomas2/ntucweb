<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    protected $fillable = ['message', 'user_id', 'type', 'subject', 'ip'];

    /**
     * How many of the most recent entries to retain.
     */
    public const RETENTION = 1000;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record an audit entry, pruning the oldest records beyond the retention window.
     *
     * @param  array{user_id?: int|null, type?: string, subject?: string|null, ip?: string|null}  $context
     */
    public static function record(string $message, array $context = []): void
    {
        self::create([
            'message' => $message,
            'user_id' => $context['user_id'] ?? Auth::id(),
            'type' => $context['type'] ?? 'info',
            'subject' => $context['subject'] ?? null,
            'ip' => $context['ip'] ?? (app()->runningInConsole() ? null : request()->ip()),
        ]);

        $keep = self::query()->latest('id')->take(self::RETENTION)->pluck('id');
        self::whereNotIn('id', $keep)->delete();
    }
}
