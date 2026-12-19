<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'description', 'properties'];

    protected function casts(): array
    {
        return ['properties' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record an administrator action. Never pass passwords, tokens or other secrets in $properties.
     */
    /** Drops any key that looks like a credential (password, token, secret, key), at any depth. */
    public static function scrub(array $properties): array
    {
        foreach ($properties as $key => $value) {
            if (is_string($key) && preg_match('/pass(word)?|secret|token|api_?key|private_?key/i', $key)) {
                unset($properties[$key]);
            } elseif (is_array($value)) {
                $properties[$key] = self::scrub($value);
            }
        }

        return $properties;
    }

    public static function record(string $action, string $description, ?Model $subject = null, array $properties = []): self
    {
        $properties = self::scrub($properties);

        return static::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => mb_substr($description, 0, 255),
            'properties' => $properties ?: null,
        ]);
    }
}
