<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class PlatformSettings
{
    private const CACHE_KEY = 'skillbridge.platform.settings';

    public const DEFAULTS = [
        'site_name' => 'SkillBridge',
        'tagline' => 'I teach what I know, and I learn what I need.',
        'contact_email' => 'support@skillbridge.test',
        'allow_registration' => true,
        'max_active_listings' => 10,
        'announcement' => '',
    ];

    private ?array $cache = null;

    public function all(): array
    {
        if ($this->cache === null) {
            $this->cache = Cache::remember(self::CACHE_KEY, now()->addMinutes(10), function () {
                $stored = Setting::query()->get(['key', 'value'])
                    ->mapWithKeys(fn (Setting $setting) => [$setting->key => $setting->value])
                    ->all();

                return array_merge(self::DEFAULTS, array_intersect_key($stored, self::DEFAULTS));
            });
        }

        return $this->cache;
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key] ?? null;
    }

    public function update(array $values): void
    {
        $values = array_intersect_key($values, self::DEFAULTS);
        $current = $this->all();

        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $this->cache = array_merge($current, $values);
        Cache::put(self::CACHE_KEY, $this->cache, now()->addMinutes(10));
    }
}
