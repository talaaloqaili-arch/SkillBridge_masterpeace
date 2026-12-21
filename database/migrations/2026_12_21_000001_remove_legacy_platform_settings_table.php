<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_settings')) {
            return;
        }

        if (! Schema::hasTable('settings')) {
            throw new RuntimeException('Cannot remove platform_settings because the settings table does not exist.');
        }

        $legacy = DB::table('platform_settings')->first();

        if ($legacy) {
            $now = now();
            $values = [
                'site_name' => $legacy->site_name,
                'tagline' => $legacy->tagline,
                'contact_email' => $legacy->contact_email,
                'allow_registration' => (bool) $legacy->allow_registration,
                'max_active_listings' => (int) $legacy->max_active_listings,
                'announcement' => $legacy->announcement,
            ];

            foreach ($values as $key => $value) {
                if (! DB::table('settings')->where('key', $key)->exists()) {
                    DB::table('settings')->insert([
                        'key' => $key,
                        'value' => json_encode($value, JSON_THROW_ON_ERROR),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        Schema::drop('platform_settings');
    }

    public function down(): void
    {
        if (Schema::hasTable('platform_settings')) {
            return;
        }

        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('site_name', 60);
            $table->string('tagline', 150);
            $table->string('contact_email');
            $table->boolean('allow_registration')->default(true);
            $table->unsignedSmallInteger('max_active_listings')->default(10);
            $table->string('announcement', 300)->default('');
            $table->timestamps();
        });

        $values = [
            'site_name' => 'SkillBridge',
            'tagline' => 'I teach what I know, and I learn what I need.',
            'contact_email' => 'support@skillbridge.test',
            'allow_registration' => true,
            'max_active_listings' => 10,
            'announcement' => '',
        ];

        if (Schema::hasTable('settings')) {
            foreach ($values as $key => $default) {
                $stored = DB::table('settings')->where('key', $key)->value('value');

                if ($stored !== null) {
                    $values[$key] = json_decode($stored, true, 512, JSON_THROW_ON_ERROR);
                }
            }
        }

        $values['created_at'] = now();
        $values['updated_at'] = now();
        DB::table('platform_settings')->insert($values);
    }
};
