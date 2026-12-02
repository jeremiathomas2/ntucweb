<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Default site settings, merged with any stored values.
     */
    public const DEFAULTS = [
        'name' => 'TUCASA NTUC',
        'tagline' => 'Seventh-day Adventist Church',
        'hero' => 'One message, carried to every nation.',
        'verse' => '“Go ye therefore, and teach all nations.” – Matthew 28:19',
        'phone' => '+255 628 140 854 / +255 629 152 245',
        'email' => 'info@tucasantuc.com',
        'address' => 'P.O Box 1121, Arusha, 23210 Njiro, Arusha TANZANIA',
        'facebook' => '',
        'youtube' => '',
        'instagram' => '',
    ];

    /**
     * All settings as a key => value map.
     */
    public static function current(): array
    {
        $stored = self::query()->pluck('value', 'key')->all();

        return array_merge(self::DEFAULTS, $stored);
    }

    public static function put(string $key, $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function resetDefaults(): void
    {
        foreach (self::DEFAULTS as $key => $value) {
            self::put($key, $value);
        }
    }
}
