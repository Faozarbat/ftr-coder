<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class QrNatalUpload extends Model
{
    /** device_id penanda untuk file yang diunggah admin (bukan dari perangkat jemaat). */
    public const ADMIN_DEVICE = '00000000-0000-0000-0000-000000000000';

    protected $table = 'qr_natal_uploads';
    protected $guarded = [];
    protected $casts = ['expires_at' => 'datetime'];

    protected static function booted(): void
    {
        // Masa simpan "dikunci" saat file dibuat, jadi perubahan setting hanya untuk file baru.
        static::creating(function (self $m) {
            if (!$m->expires_at) {
                $m->expires_at = now()->addDays(QrNatalSetting::retentionDays());
            }
        });
    }

    /** Hanya file yang belum melewati masa simpan. */
    public function scopeActive(Builder $q): Builder
    {
        return $q->where(function (Builder $w) {
            $w->where('expires_at', '>=', now())
              ->orWhere(function (Builder $x) {
                  $x->whereNull('expires_at')
                    ->where('created_at', '>=', now()->subDays(QrNatalSetting::retentionDays()));
              });
        });
    }

    /** File yang sudah melewati masa simpan (untuk dihapus otomatis). */
    public function scopeExpired(Builder $q): Builder
    {
        return $q->where(function (Builder $w) {
            $w->where('expires_at', '<', now())
              ->orWhere(function (Builder $x) {
                  $x->whereNull('expires_at')
                    ->where('created_at', '<', now()->subDays(QrNatalSetting::retentionDays()));
              });
        });
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->path);
    }

    public function getThumbUrlAttribute(): string
    {
        return asset('storage/' . ($this->thumb_path ?: $this->path));
    }

    public function getTimeLabelAttribute(): string
    {
        return $this->created_at->copy()->timezone('Asia/Jakarta')->format('d/m H:i') . ' WIB';
    }

    public function getSizeLabelAttribute(): string
    {
        return $this->size >= 1048576
            ? number_format($this->size / 1048576, 1) . ' MB'
            : max(1, round($this->size / 1024)) . ' KB';
    }

    public function deleteWithFiles(): void
    {
        Storage::disk('public')->delete(array_filter([$this->path, $this->thumb_path]));
        $this->delete();
    }
}
