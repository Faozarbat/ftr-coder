<?php

namespace App\Console\Commands;

use App\Models\QrNatalUpload;
use Illuminate\Console\Command;

class PurgeQrNatal extends Command
{
    protected $signature = 'qrnatal:purge {--days= : Timpa: hapus semua file yang diunggah lebih dari N hari lalu}';
    protected $description = 'Hapus foto/video QR Natal yang sudah melewati masa simpan masing-masing';

    public function handle(): int
    {
        $days = $this->option('days');

        $query = $days
            ? QrNatalUpload::where('created_at', '<', now()->subDays((int) $days))
            : QrNatalUpload::expired();

        $count = 0;
        $query->chunkById(100, function ($items) use (&$count) {
            foreach ($items as $u) {
                $u->deleteWithFiles();
                $count++;
            }
        });

        $this->info($days
            ? "{$count} file dihapus (lebih dari {$days} hari)."
            : "{$count} file dihapus (melewati masa simpan).");

        return self::SUCCESS;
    }
}
