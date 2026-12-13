<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengaturan sederhana key/value (masa simpan diatur dari halaman admin).
        Schema::create('qr_natal_settings', function (Blueprint $t) {
            $t->string('key', 50)->primary();
            $t->string('value', 255)->nullable();
        });

        // Tiap file punya tanggal kedaluwarsa sendiri, jadi mengubah masa simpan
        // hanya berlaku untuk file yang diunggah sesudahnya.
        Schema::table('qr_natal_uploads', function (Blueprint $t) {
            $t->timestamp('expires_at')->nullable()->after('ip');
            $t->index('expires_at');
        });

        // File yang sudah ada: kedaluwarsa = waktu unggah + masa simpan saat ini (config).
        $days = (int) config('qrnatal.retention_days');
        DB::table('qr_natal_uploads')->whereNull('expires_at')->orderBy('id')
            ->chunkById(500, function ($rows) use ($days) {
                foreach ($rows as $row) {
                    DB::table('qr_natal_uploads')->where('id', $row->id)->update([
                        'expires_at' => Carbon::parse($row->created_at ?? now())->addDays($days),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('qr_natal_uploads', function (Blueprint $t) {
            $t->dropIndex(['expires_at']);
            $t->dropColumn('expires_at');
        });
        Schema::dropIfExists('qr_natal_settings');
    }
};
