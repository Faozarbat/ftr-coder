<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class QrNatalUpload extends Model
{
    protected $table = 'qr_natal_uploads';
    protected $guarded = [];

    /** Hanya file yang belum melewati masa simpan. */
    public function scopeActive(Builder $q): Builder
    {
        return $q->where('created_at', '>=', now()->subDays((int) config('qrnatal.retention_days')));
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
