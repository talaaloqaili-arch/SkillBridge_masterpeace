<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exchanges', function (Blueprint $table) {
            $table->index(['recipient_id', 'status', 'created_at'], 'exchanges_recipient_status_created_idx');
            $table->index(['requester_id', 'status', 'created_at'], 'exchanges_requester_status_created_idx');
            $table->index(['recipient_id', 'status', 'started_at'], 'exchanges_recipient_status_started_idx');
            $table->index(['requester_id', 'status', 'started_at'], 'exchanges_requester_status_started_idx');
        });
    }

    public function down(): void
    {
        Schema::table('exchanges', function (Blueprint $table) {
            $table->dropIndex('exchanges_recipient_status_created_idx');
            $table->dropIndex('exchanges_requester_status_created_idx');
            $table->dropIndex('exchanges_recipient_status_started_idx');
            $table->dropIndex('exchanges_requester_status_started_idx');
        });
    }
};
