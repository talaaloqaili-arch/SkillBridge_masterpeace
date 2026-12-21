<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlatformSettingsCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_are_cached_across_instances_and_updated_cache_is_visible(): void
    {
        Cache::flush();
        Setting::query()->updateOrCreate(['key' => 'site_name'], ['value' => 'Original']);
        $settingsReads = 0;

        DB::listen(function ($query) use (&$settingsReads): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'select') && str_contains(strtolower($query->sql), 'settings')) {
                $settingsReads++;
            }
        });

        $this->assertSame('Original', app(PlatformSettings::class)->get('site_name'));
        $this->app->forgetInstance(PlatformSettings::class);
        $this->assertSame('Original', app(PlatformSettings::class)->get('site_name'));
        $this->assertSame(1, $settingsReads);

        app(PlatformSettings::class)->update(['site_name' => 'Updated']);
        $readsAfterUpdate = $settingsReads;
        $this->app->forgetInstance(PlatformSettings::class);
        $this->assertSame('Updated', app(PlatformSettings::class)->get('site_name'));
        $this->assertSame($readsAfterUpdate, $settingsReads);
    }
}
