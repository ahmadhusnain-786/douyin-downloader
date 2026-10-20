<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value', 'type'];

    /**
     * Read a setting with a fallback.
     *
     * NOTE: No caching here on purpose. We previously cached Eloquent models,
     * which caused "incomplete object" unserialize errors with the file cache
     * driver. Proper primitive-level caching will be added in Phase 14.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $row = self::query()->where('key', $key)->first();

        if (! $row) {
            return $default;
        }

        return match ($row->type) {
            'int'   => (int) $row->value,
            'bool'  => filter_var($row->value, FILTER_VALIDATE_BOOL),
            'json'  => json_decode($row->value ?? '[]', true),
            default => $row->value,
        };
    }

    /**
     * Write a setting.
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
    }
}