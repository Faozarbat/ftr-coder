<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Waktu hadiah diambil. NULL = belum diambil.
        Schema::table('draw_winners', function (Blueprint $t) {
            $t->timestamp('claimed_at')->nullable()->after('voided_at');
        });
    }

    public function down(): void
    {
        Schema::table('draw_winners', function (Blueprint $t) {
            $t->dropColumn('claimed_at');
        });
    }
};
