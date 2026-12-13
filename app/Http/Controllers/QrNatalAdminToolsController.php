<?php

namespace App\Http\Controllers;

use App\Models\QrNatalSetting;
use App\Models\QrNatalUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Fitur khusus admin: upload massal tanpa kuota, masa simpan, hapus massal.
 * Semua route-nya berada di dalam grup EnsureQrNatalAdmin.
 */
class QrNatalAdminToolsController extends Controller
{
    // Batas per file untuk admin (file kamera lebih besar dari HP). Tidak ada batas jumlah.
    private const MAX_PHOTO_MB = 200;
    private const MAX_VIDEO_MB = 2000;

    /** Menerima SATU file per request (JS mengirim beberapa paralel). */
    public function upload(Request $r)
    {
        set_time_limit(0);
        @ini_set('memory_limit', '1024M'); // pembuatan thumbnail foto kamera resolusi tinggi

        $file = $r->file('file');
        if (!$file) {
            return $this->fail('File tidak diterima server. Kemungkinan melebihi batas upload PHP/server.', 422);
        }
        if (!$file->isValid()) {
            return $this->fail('Upload gagal: ' . $file->getErrorMessage(), 422);
        }

        $name = trim(preg_replace('/\s+/', ' ', strip_tags((string) $r->input('name'))));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            return $this->fail('Nama pengunggah wajib diisi (2 sampai 60 karakter).', 422);
        }

        $mime    = (string) $file->getMimeType();
        $isPhoto = in_array($mime, config('qrnatal.photo_mimes'), true);
        $isVideo = in_array($mime, config('qrnatal.video_mimes'), true);
        if (!$isPhoto && !$isVideo) {
            return $this->fail('Format tidak didukung. Foto: JPG/PNG/WebP. Video: MP4/MOV/WebM.', 422);
        }

        $size = (int) $file->getSize();
        if ($isPhoto && $size > self::MAX_PHOTO_MB * 1048576) {
            return $this->fail('Foto lebih dari ' . self::MAX_PHOTO_MB . ' MB.', 422);
        }
        if ($isVideo && $size > self::MAX_VIDEO_MB * 1048576) {
            return $this->fail('Video lebih dari ' . self::MAX_VIDEO_MB . ' MB.', 422);
        }

        $path = $file->store(config('qrnatal.disk_dir') . '/' . now()->format('Ymd'), 'public');
        if (!$path) {
            return $this->fail('Gagal menyimpan file di server.', 500);
        }

        $thumb = $isPhoto ? $this->makeThumb(Storage::disk('public')->path($path), $mime) : null;

        QrNatalUpload::create([
            'device_id'     => QrNatalUpload::ADMIN_DEVICE,
            'uploader_name' => $name,
            'batch'         => 0,
            'type'          => $isPhoto ? 'photo' : 'video',
            'original_name' => Str::limit(strip_tags($file->getClientOriginalName()), 180, ''),
            'path'          => $path,
            'thumb_path'    => $thumb,
            'mime'          => $mime,
            'size'          => $size,
            'ip'            => $r->ip(),
        ]);

        return response()->json(['ok' => true]);
    }

    /** Masa simpan untuk file baru. File lama tidak berubah (expires_at sudah tersimpan). */
    public function saveSettings(Request $r)
    {
        $d = $r->validate(
            ['retention_days' => 'required|integer|min:1|max:365'],
            [
                'retention_days.required' => 'Masa simpan wajib diisi.',
                'retention_days.integer'  => 'Masa simpan harus berupa angka.',
                'retention_days.min'      => 'Masa simpan minimal 1 hari.',
                'retention_days.max'      => 'Masa simpan maksimal 365 hari.',
            ]
        );

        QrNatalSetting::put('retention_days', $d['retention_days']);

        return back()->with('ok', "Masa simpan diubah menjadi {$d['retention_days']} hari. Berlaku untuk file yang diunggah mulai sekarang. File lama tidak berubah.");
    }

    /** Jumlah file yang akan terhapus (untuk pratinjau sebelum hapus massal). */
    public function count(Request $r)
    {
        $q = $this->filtered($r);

        return response()->json([
            'count'  => (clone $q)->count(),
            'photos' => (clone $q)->where('type', 'photo')->count(),
            'videos' => (clone $q)->where('type', 'video')->count(),
        ]);
    }

    /** Hapus massal: semua, per nama, per jenis, atau gabungan nama + jenis. */
    public function purge(Request $r)
    {
        set_time_limit(0);

        if (trim((string) $r->input('konfirmasi')) !== 'HAPUS') {
            return back()->withErrors(['konfirmasi' => 'Hapus massal dibatalkan. Ketik HAPUS (huruf besar semua) untuk melanjutkan.']);
        }

        $n = 0;
        $this->filtered($r)->chunkById(100, function ($items) use (&$n) {
            foreach ($items as $u) {
                $u->deleteWithFiles();
                $n++;
            }
        });

        return back()->with('ok', "{$n} file dihapus.");
    }

    /* ------------------------------------------------------------------ */

    private function filtered(Request $r)
    {
        $q    = QrNatalUpload::query();
        $type = $r->input('type');
        $name = trim((string) $r->input('nama', ''));

        if (in_array($type, ['photo', 'video'], true)) {
            $q->where('type', $type);
        }
        if ($name !== '') {
            $q->where('uploader_name', $name);
        }

        return $q;
    }

    private function fail(string $message, int $status)
    {
        return response()->json(['ok' => false, 'message' => $message], $status);
    }

    /** Thumbnail JPEG 480px memakai GD (sama dengan QrNatalController). */
    private function makeThumb(string $src, string $mime): ?string
    {
        try {
            if (!function_exists('imagecreatetruecolor')) {
                return null;
            }
            $info = @getimagesize($src);
            if (!$info || ($info[0] * $info[1]) > 60_000_000) {
                return null; // terlalu besar untuk GD, pakai file asli
            }

            $img = match ($mime) {
                'image/jpeg' => @imagecreatefromjpeg($src),
                'image/png'  => @imagecreatefrompng($src),
                'image/webp' => @imagecreatefromwebp($src),
                default      => false,
            };
            if (!$img) {
                return null;
            }

            if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
                $exif = @exif_read_data($src);
                $img = match ($exif['Orientation'] ?? 1) {
                    3 => imagerotate($img, 180, 0),
                    6 => imagerotate($img, -90, 0),
                    8 => imagerotate($img, 90, 0),
                    default => $img,
                };
            }

            $w = imagesx($img);
            $h = imagesy($img);
            $scale = min(1, 480 / max($w, $h));
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));

            $thumb = imagecreatetruecolor($nw, $nh);
            imagefill($thumb, 0, 0, imagecolorallocate($thumb, 255, 255, 255));
            imagecopyresampled($thumb, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);

            $rel = config('qrnatal.disk_dir') . '/thumbs/' . Str::random(32) . '.jpg';
            $abs = Storage::disk('public')->path($rel);
            if (!is_dir(dirname($abs))) {
                mkdir(dirname($abs), 0775, true);
            }
            imagejpeg($thumb, $abs, 78);
            imagedestroy($thumb);

            return $rel;
        } catch (Throwable $e) {
            return null;
        }
    }
}
