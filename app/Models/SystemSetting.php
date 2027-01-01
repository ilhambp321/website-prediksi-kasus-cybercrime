<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SystemSetting extends Model
{
    protected $guarded = [];

    /** @var array<string, mixed> */
    protected static array $requestCache = [];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, static::$requestCache)) {
            return static::$requestCache[$key] ?? $default;
        }

        $cacheKey = 'sys_setting:' . $key;
        $val = Cache::remember($cacheKey, 600, function () use ($key) {
            $row = static::where('key', $key)->first(['value']);
            return $row ? $row->value : '__MISSING__';
        });

        if ($val === '__MISSING__') {
            static::$requestCache[$key] = null;
            return $default;
        }

        static::$requestCache[$key] = $val;
        return $val;
    }

    public static function setValue(string $key, mixed $value): void
    {
        $str = is_bool($value) ? ($value ? '1' : '0') : (string) $value;
        static::updateOrCreate(['key' => $key], ['value' => $str]);
        static::$requestCache[$key] = $str;
        Cache::put('sys_setting:' . $key, $str, 600);
    }
}
