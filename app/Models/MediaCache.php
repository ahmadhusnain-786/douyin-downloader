<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value', 'type'];

    /**
     * Cache TTL for individual settings.
     */
    private const CACHE_TTL = 300;

    /**
     * Read a setting with a fallback.
     *
     * IMPORTANT: We cache only scalar data (value + type), NOT the Eloquent
     * model itself. Caching models with the `file` driver causes an
     * "incomplete object" unserialize error on PHP 8.3+.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $cached = Cache::remember(
            "setting:{$key}",
            self::CACHE_TTL,
            function () use ($key): array {
                $row = self::query()->where('key', $key)->first();

                if (! $row) {
                    return ['found' => false];
                }

                return [
                    'found' => true,
                    'value' => $row->value,
                    'type'  => $row->type,
                ];
            }
        );

        if (! $cached['found']) {
            return $default;
        }

        return match ($cached['type']) {
            'int'   => (int) $cached['value'],
            'bool'  => filter_var($cached['value'], FILTER_VALIDATE_BOOL),
            'json'  => json_decode($cached['value'] ?? '[]', true),
            default => $cached['value'],
        };
    }

    /**
     * Write a setting and clear its cache entry.
     */
    public static function put(string $key, mixed $value, string $type = 'string'): void
    {
        $stored = match ($type) {
            'json'  => json_encode($value),
            'bool'  => $value ? '1' : '0',
            default => (string) $value,
        };

        self::updateOrCreate(
            ['key' => $key],
            ['value' => $stored, 'type' => $type],
        );

        Cache::forget("setting:{$key}");
    }
}