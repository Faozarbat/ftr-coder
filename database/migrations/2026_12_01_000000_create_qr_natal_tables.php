<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu baris = satu perangkat (cookie). "batch" = nomor sesi upload saat ini.
        Schema::create('qr_natal_devices', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name', 60);
            $t->unsignedInteger('batch')->default(1);
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->timestamps();
        });

        Schema::create('qr_natal_uploads', function (Blueprint $t) {
            $t->id();
            $t->uuid('device_id')->index();
            $t->string('uploader_name', 60);
            $t->unsignedInteger('batch')->default(1);
            $t->string('type', 10); // photo | video
            $t->string('original_name');
            $t->string('path');
            $t->string('thumb_path')->nullable();
            $t->string('mime', 100);
            $t->unsignedBigInteger('size');
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_natal_uploads');
        Schema::dropIfExists('qr_natal_devices');
    }
};
