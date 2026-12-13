<?php

namespace App\Http\Controllers;

use App\Models\QrNatalSetting;
use App\Models\QrNatalUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Fitur "Pilihan saya": pengunjung menandai foto/video di galeri (disimpan di browser),
 * lalu melihat dan mengunduh pilihannya sebagai ZIP atau satu per satu.
 */
class QrNatalPicksController extends Controller
{
    private const MAX_IDS       = 3000;
    private const ZIP_MAX_FILES = 100;
    private const ZIP_MAX_MB    = 500;

    public function page()
    {
        return view('qrnatal.pilihan', [
            'zipMaxFiles' => self::ZIP_MAX_FILES,
            'zipMaxMb'    => self::ZIP_MAX_MB,
        ]);
    }

    /** Detail file yang dipilih. ID yang sudah tidak aktif dikembalikan di "missing". */
    public function data(Request $r)
    {
        $ids   = $this->cleanIds($r->input('ids', []));
        $found = QrNatalUpload::active()->whereIn('id', $ids)->get()->keyBy('id');
        $days  = QrNatalSetting::retentionDays();

        $items = [];
        foreach ($ids as $id) {
            $u = $found->get($id);
            if (!$u) {
                continue;
            }
            $items[] = [
                'id'         => (int) $u->id,
                'type'       => $u->type,
                'name'       => $u->uploader_name,
                'time'       => $u->time_label,
                'size'       => (int) $u->size,
                'size_label' => $u->size_label,
                'thumb'      => $u->thumb_url,
                'url'        => $u->url,
                'download'   => route('qrnatal.download', $u->id),
                'expires_at' => ($u->expires_at ?? $u->created_at->copy()->addDays($days))->toIso8601String(),
            ];
        }

        return response()->json([
            'items'   => $items,
            'missing' => array_values(array_diff($ids, array_map('intval', $found->keys()->all()))),
        ]);
    }

    /** ID semua file yang cocok dengan filter galeri (untuk tombol "pilih semua"). */
    public function ids(Request $r)
    {
        $type   = in_array($r->query('type'), ['photo', 'video'], true) ? $r->query('type') : null;
        $search = trim((string) $r->query('q', ''));
        $exact  = trim((string) $r->query('nama', ''));

        $q = QrNatalUpload::active();
        if ($type) {
            $q->where('type', $type);
        }
        if ($exact !== '') {
            $q->where('uploader_name', $exact);
        } elseif ($search !== '') {
            $q->where('uploader_name', 'like', '%' . addcslashes($search, '%_\\') . '%');
        }

        return response()->json([
            'total' => (clone $q)->count(),
            'ids'   => (clone $q)->latest('id')->limit(self::MAX_IDS)->pluck('id')->map(fn ($i) => (int) $i)->all(),
        ]);
    }

    public function zip(Request $r)
    {
        set_time_limit(0);

        $back = fn (string $msg) => redirect()->route('qrnatal.picks')->withErrors(['zip' => $msg]);

        $ids = $this->cleanIds($r->input('ids', []));
        if (!$ids) {
            return $back('Belum ada file yang dipilih.');
        }
        if (count($ids) > self::ZIP_MAX_FILES) {
            return $back('Satu ZIP maksimal ' . self::ZIP_MAX_FILES . ' file. Pakai tombol ZIP bagian lain.');
        }

        $items = QrNatalUpload::active()->whereIn('id', $ids)->oldest('id')->get();
        if ($items->isEmpty()) {
            return $back('File yang dipilih sudah tidak tersedia.');
        }
        if ($items->sum('size') > self::ZIP_MAX_MB * 1048576) {
            return $back('Satu ZIP maksimal ' . self::ZIP_MAX_MB . ' MB. Pakai tombol ZIP bagian lain.');
        }

        $dir = storage_path('app/tmp');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $tmp = $dir . '/pilihan-' . Str::random(8) . '.zip';

        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $added = 0;
        foreach ($items as $u) {
            $abs = Storage::disk('public')->path($u->path);
            if (!is_file($abs)) {
                continue;
            }
            $entry = (Str::slug($u->uploader_name) ?: 'natal') . '-' . $u->id . '.' . pathinfo($u->path, PATHINFO_EXTENSION);
            $zip->addFile($abs, $entry);
            $zip->setCompressionName($entry, ZipArchive::CM_STORE); // foto/video sudah terkompresi
            $added++;
        }
        $zip->close();

        if ($added === 0 || !is_file($tmp)) {
            return $back('File yang dipilih sudah tidak tersedia.');
        }

        $name = 'natal-pilihan-' . now()->timezone('Asia/Jakarta')->format('Ymd-His') . '.zip';

        return response()->download($tmp, $name)->deleteFileAfterSend(true);
    }

    /** @return int[] */
    private function cleanIds($raw): array
    {
        $ids = array_map('intval', array_filter((array) $raw, 'is_numeric'));

        return array_slice(array_values(array_unique(array_filter($ids, fn ($i) => $i > 0))), 0, self::MAX_IDS);
    }
}
