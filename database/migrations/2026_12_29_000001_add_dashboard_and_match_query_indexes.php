<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_skill_listings', function (Blueprint $table) {
            $table->index(
                ['user_id', 'status', 'listing_type', 'skill_id'],
                'usl_user_status_type_skill_idx'
            );
        });

        Schema::table('exchange_sessions', function (Blueprint $table) {
            $table->index(
                ['exchange_id', 'status', 'scheduled_at'],
                'exchange_sessions_exchange_status_scheduled_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('user_skill_listings', function (Blueprint $table) {
            $table->dropIndex('usl_user_status_type_skill_idx');
        });

        Schema::table('exchange_sessions', function (Blueprint $table) {
            $table->dropIndex('exchange_sessions_exchange_status_scheduled_idx');
        });
    }
};
