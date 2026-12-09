<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu baris saja (id = 1): pengaturan + status undian saat ini.
        Schema::create('draw_state', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->unsignedInteger('number_min')->default(1);
            $t->unsignedInteger('number_max')->default(300);
            $t->string('active_session', 10)->default('biasa');   // biasa | utama
            $t->string('phase', 10)->default('idle');             // idle | rolling
            $t->unsignedInteger('rolling_count')->default(0);
            $t->timestamp('rolling_started_at')->nullable();
            $t->unsignedInteger('round_seq')->default(0);         // penghitung putaran, tidak pernah direset
            $t->unsignedInteger('biasa_total')->default(50);
            $t->unsignedInteger('biasa_per_click')->default(5);
            $t->unsignedInteger('utama_total')->default(10);
            $t->timestamps();
        });

        DB::table('draw_state')->insert([
            'id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // number UNIQUE = satu nomor hanya bisa tercatat sekali (menang atau tidak hadir),
        // jadi tidak mungkin ada nomor ganda walaupun ada klik bersamaan.
        Schema::create('draw_winners', function (Blueprint $t) {
            $t->id();
            $t->string('session', 10)->index();
            $t->unsignedInteger('number')->unique();
            $t->unsignedInteger('round')->index();
            $t->string('status', 10)->default('won');             // won | void (tidak hadir)
            $t->timestamp('voided_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draw_winners');
        Schema::dropIfExists('draw_state');
    }
};
