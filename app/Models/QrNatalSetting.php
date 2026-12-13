<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Throwable;

class QrNatalSetting extends Model
{
    protected $table = 'qr_natal_settings';
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $guarded = [];

    public static function read(string $key, $default = null)
    {
        try {
            $v = static::query()->whereKey($key)->value('value');
        } catch (Throwable $e) {
            return $default; // tabel belum ada (migration belum dijalankan)
        }

        return $v ?? $default;
    }

    public static function put(string $key, $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }

    /** Masa simpan untuk file BARU. Default dari config sampai admin mengubahnya. */
    public static function retentionDays(): int
    {
        return max(1, (int) static::read('retention_days', config('qrnatal.retention_days')));
    }
}
