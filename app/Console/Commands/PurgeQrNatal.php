<?php

namespace App\Console\Commands;

use App\Models\QrNatalUpload;
use Illuminate\Console\Command;

class PurgeQrNatal extends Command
{
    protected $signature = 'qrnatal:purge {--days= : Timpa masa simpan (hari)}';
    protected $description = 'Hapus foto/video QR Natal yang sudah melewati masa simpan';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('qrnatal.retention_days'));
        $cutoff = now()->subDays($days);
        $count = 0;

        QrNatalUpload::where('created_at', '<', $cutoff)
            ->chunkById(100, function ($items) use (&$count) {
                foreach ($items as $u) {
                    $u->deleteWithFiles();
                    $count++;
                }
            });

        $this->info("{$count} file dihapus (lebih dari {$days} hari).");
        return self::SUCCESS;
    }
}
