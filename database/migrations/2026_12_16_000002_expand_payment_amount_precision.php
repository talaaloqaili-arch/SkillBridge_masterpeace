<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('amount', 10, 3)->change();
        });
    }

    public function down(): void
    {
        if (DB::table('payments')->whereRaw('amount <> ROUND(amount, 2)')->exists()) {
            throw new RuntimeException('Cannot reduce payment precision while amounts contain fractional cents.');
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('amount', 10, 2)->change();
        });
    }
};
