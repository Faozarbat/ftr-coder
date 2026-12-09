<?php

namespace App\Http\Controllers;

use App\Models\QrNatalDevice;
use App\Models\QrNatalUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;
use ZipArchive;

class QrNatalController extends Controller
{
    /* ------------------------------------------------------------------
     |  Halaman jemaat
     * ------------------------------------------------------------------ */

    public function home(Request $r)
    {
        return view('qrnatal.home', ['device' => $this->device($r)]);
    }

    public function upload(Request $r)
    {
        $device = $this->device($r);

        return view('qrnatal.upload', [
            'device'   => $device,
            'editName' => $r->boolean('ganti'),
            'stats'    => $device ? $this->stats($device) : null,
        ]);
    }

    public function setName(Request $r)
    {
        $data = $r->validate(
            ['name' => ['required', 'string', 'min:2', 'max:60']],
            [
                'name.required' => 'Nama wajib diisi.',
                'name.min'      => 'Nama minimal 2 huruf.',
                'name.max'      => 'Nama maksimal 60 karakter.',
            ]
        );

        $name = trim(preg_replace('/\s+/', ' ', strip_tags($data['name'])));
        if (mb_strlen($name) < 2) {
            return back()->withErrors(['name' => 'Nama minimal 2 huruf.'])->withInput();
        }

        $device = $this->device($r);
        if ($device) {
            $device->update(['name' => $name]);
        } else {
            $device = QrNatalDevice::create([
                'id'         => (string) Str::uuid(),
                'name'       => $name,
                'batch'      => 1,
                'ip'         => $r->ip(),
                'user_agent' => Str::limit((string) $r->userAgent(), 250, ''),
            ]);
        }

        Cookie::queue(cookie(config('qrnatal.device_cookie'), $device->id, 60 * 24 * 30));

        return redirect()->route('qrnatal.upload');
    }

    /** Menerima SATU file per request (JS mengirim bergantian supaya ada progress). */
    public function store(Request $r)
    {
        $device = $this->device($r);
        if (!$device) {
            return $this->fail('Isi nama dulu sebelum upload.', 403);
        }

        $file = $r->file('file');
        if (!$file) {
            return $this->fail('File tidak diterima server.', 422);
        }
        if (!$file->isValid()) {
            return $this->fail('Upload gagal: ' . $file->getErrorMessage(), 422);
        }

        $mime    = (string) $file->getMimeType();
        $isPhoto = in_array($mime, config('qrnatal.photo_mimes'), true);
        $isVideo = in_array($mime, config('qrnatal.video_mimes'), true);

        if (!$isPhoto && !$isVideo) {
            return $this->fail('Format tidak didukung. Foto: JPG/PNG/WebP. Video: MP4/MOV/WebM.', 422);
        }

        $size = (int) $file->getSize();
        if ($isPhoto && $size > config('qrnatal.max_photo_kb') * 1024) {
            return $this->fail('Foto lebih dari ' . round(config('qrnatal.max_photo_kb') / 1024) . ' MB.', 422);
        }
        if ($isVideo && $size > config('qrnatal.max_video_mb') * 1048576) {
            return $this->fail('Video lebih dari ' . config('qrnatal.max_video_mb') . ' MB.', 422);
        }

        return DB::transaction(function () use ($r, $file, $isPhoto, $mime, $size, $device) {
            // Kunci baris perangkat agar hitungan kuota tidak balapan.
            $d     = QrNatalDevice::whereKey($device->id)->lockForUpdate()->first();
            $stats = $this->stats($d);

            if ($isPhoto && $stats['photo_left'] <= 0) {
                return $this->fail(
                    'Kuota ' . config('qrnatal.max_photos_per_batch') . ' foto sesi ini habis. Tekan "Reset sesi" untuk lanjut.',
                    429,
                    $stats
                );
            }
            if (!$isPhoto && $stats['video_left'] <= 0) {
                return $this->fail(
                    'Kuota video habis (maksimal ' . config('qrnatal.max_videos_per_device') . ' video per perangkat).',
                    429,
                    $stats
                );
            }

            $dir  = config('qrnatal.disk_dir') . '/' . now()->format('Ymd');
            $path = $file->store($dir, 'public');
            if (!$path) {
                return $this->fail('Gagal menyimpan file di server.', 500, $stats);
            }

            $thumb = $isPhoto
                ? $this->makeThumb(Storage::disk('public')->path($path), $mime)
                : null;

            QrNatalUpload::create([
                'device_id'     => $d->id,
                'uploader_name' => $d->name,
                'batch'         => $d->batch,
                'type'          => $isPhoto ? 'photo' : 'video',
                'original_name' => Str::limit(strip_tags($file->getClientOriginalName()), 180, ''),
                'path'          => $path,
                'thumb_path'    => $thumb,
                'mime'          => $mime,
                'size'          => $size,
                'ip'            => $r->ip(),
            ]);

            return response()->json(['ok' => true, 'stats' => $this->stats($d)]);
        });
    }

    /** Reset sesi: tanpa batas (sesuai keputusan). Kuota video tidak ikut direset. */
    public function reset(Request $r)
    {
        $device = $this->device($r);
        if (!$device) {
            return redirect()->route('qrnatal.upload');
        }

        $device->increment('batch');

        return redirect()->route('qrnatal.upload')
            ->with('ok', 'Sesi di-reset. Kamu bisa upload ' . config('qrnatal.max_photos_per_batch') . ' foto lagi.');
    }

    public function gallery(Request $r)
    {
        $type   = in_array($r->query('type'), ['photo', 'video'], true) ? $r->query('type') : null;
        $mode   = $r->query('tampil') === 'nama' ? 'nama' : 'terbaru';
        $search = trim((string) $r->query('q', ''));
        $exact  = trim((string) $r->query('nama', ''));
        $sort   = $r->query('urut') === 'banyak' ? 'banyak' : 'abjad';

        $base = QrNatalUpload::active();
        if ($type) {
            $base->where('type', $type);
        }
        if ($exact !== '') {
            $base->where('uploader_name', $exact);
        } elseif ($search !== '') {
            $base->where('uploader_name', 'like', '%' . addcslashes($search, '%_\\') . '%');
        }

        $data = [
            'type'     => $type,
            'mode'     => $mode,
            'search'   => $search,
            'exact'    => $exact,
            'sort'     => $sort,
            'total'    => QrNatalUpload::active()->count(),
            'deviceId' => optional($this->device($r))->id,
            'uploads'  => null,
            'groups'   => null,
            'byName'   => collect(),
        ];

        if ($mode === 'terbaru') {
            $data['uploads'] = (clone $base)->latest('id')->simplePaginate(30)->withQueryString();
        } else {
            $groups = (clone $base)
                ->select(
                    'uploader_name',
                    DB::raw('count(*) as total'),
                    DB::raw("sum(case when type = 'photo' then 1 else 0 end) as photos"),
                    DB::raw("sum(case when type = 'video' then 1 else 0 end) as videos")
                )
                ->groupBy('uploader_name')
                ->when(
                    $sort === 'banyak',
                    fn ($q) => $q->orderByDesc('total')->orderBy('uploader_name'),
                    fn ($q) => $q->orderBy('uploader_name')
                )
                ->simplePaginate(8)
                ->withQueryString();

            $data['groups'] = $groups;
            $data['byName'] = (clone $base)
                ->whereIn('uploader_name', $groups->pluck('uploader_name'))
                ->latest('id')->get()
                ->groupBy(fn ($u) => mb_strtolower($u->uploader_name));
        }

        return view('qrnatal.gallery', $data);
    }

    public function download(QrNatalUpload $upload)
    {
        abort_unless(QrNatalUpload::active()->whereKey($upload->id)->exists(), 404);
        abort_unless(Storage::disk('public')->exists($upload->path), 404);

        $ext  = pathinfo($upload->path, PATHINFO_EXTENSION);
        $name = (Str::slug($upload->uploader_name) ?: 'natal') . '-' . $upload->id . '.' . $ext;

        return Storage::disk('public')->download($upload->path, $name);
    }

    /** Jemaat hanya boleh menghapus file milik perangkatnya sendiri. */
    public function destroy(Request $r, QrNatalUpload $upload)
    {
        $device = $this->device($r);
        abort_unless($device && $device->id === $upload->device_id, 403);

        $upload->deleteWithFiles();

        return response()->json(['ok' => true]);
    }

    /* ------------------------------------------------------------------
     |  Admin
     * ------------------------------------------------------------------ */

    public function admin(Request $r)
    {
        if (!$r->session()->get('qrnatal_admin')) {
            return view('qrnatal.admin-login');
        }

        $type = $r->query('type');
        $s    = trim((string) $r->query('q', ''));

        $q = QrNatalUpload::query()->latest('id');
        if ($s !== '') {
            $q->where('uploader_name', 'like', '%' . addcslashes($s, '%_\\') . '%');
        }
        if (in_array($type, ['photo', 'video'], true)) {
            $q->where('type', $type);
        }

        return view('qrnatal.admin', [
            'uploads' => $q->simplePaginate(40)->withQueryString(),
            'search'  => $s,
            'type'    => $type,
            'summary' => [
                'photos' => QrNatalUpload::where('type', 'photo')->count(),
                'videos' => QrNatalUpload::where('type', 'video')->count(),
                'size'   => (int) QrNatalUpload::sum('size'),
                'people' => QrNatalUpload::distinct()->count('device_id'),
            ],
        ]);
    }

    public function adminLogin(Request $r)
    {
        $ok = hash_equals((string) config('qrnatal.admin_password'), (string) $r->input('password'));

        if (!$ok) {
            return back()->withErrors(['password' => 'Password salah.']);
        }

        $r->session()->regenerate();
        $r->session()->put('qrnatal_admin', true);

        return redirect()->route('qrnatal.admin.index');
    }

    public function adminLogout(Request $r)
    {
        $r->session()->forget('qrnatal_admin');

        return redirect()->route('qrnatal.admin.index');
    }

    public function adminDelete(Request $r)
    {
        $ids = array_filter((array) $r->input('ids', []), 'is_numeric');
        $n   = 0;

        foreach (QrNatalUpload::whereIn('id', $ids)->get() as $u) {
            $u->deleteWithFiles();
            $n++;
        }

        return back()->with('ok', "{$n} file dihapus.");
    }

    public function adminZip()
    {
        set_time_limit(0);

        $items = QrNatalUpload::oldest('id')->get();
        if ($items->isEmpty()) {
            return back()->with('ok', 'Belum ada file untuk diunduh.');
        }

        $dir = storage_path('app/tmp');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $tmp = $dir . '/natal-' . Str::random(8) . '.zip';

        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $i = 0;
        foreach ($items as $u) {
            $abs = Storage::disk('public')->path($u->path);
            if (!is_file($abs)) {
                continue;
            }
            $entry = (Str::slug($u->uploader_name) ?: 'tanpa-nama')
                . '/' . $u->id . '.' . pathinfo($u->path, PATHINFO_EXTENSION);

            $zip->addFile($abs, $entry);
            $zip->setCompressionName($entry, ZipArchive::CM_STORE); // foto/video sudah terkompresi

            // Tutup-buka berkala supaya tidak kena batas "too many open files".
            if (++$i % 200 === 0) {
                $zip->close();
                $zip->open($tmp);
            }
        }
        $zip->close();

        return response()->download($tmp, 'natal-gtdi-anugerah-pancur-2026.zip')->deleteFileAfterSend(true);
    }

    /* ------------------------------------------------------------------
     |  Helper
     * ------------------------------------------------------------------ */

    private function device(Request $r): ?QrNatalDevice
    {
        $id = $r->cookie(config('qrnatal.device_cookie'));

        return ($id && Str::isUuid($id)) ? QrNatalDevice::find($id) : null;
    }

    private function stats(QrNatalDevice $d): array
    {
        $maxP = (int) config('qrnatal.max_photos_per_batch');
        $maxV = (int) config('qrnatal.max_videos_per_device');

        $photos = QrNatalUpload::where('device_id', $d->id)
            ->where('batch', $d->batch)->where('type', 'photo')->count();
        $videos = QrNatalUpload::where('device_id', $d->id)->where('type', 'video')->count();

        return [
            'batch'      => (int) $d->batch,
            'photo_used' => $photos,
            'photo_left' => max(0, $maxP - $photos),
            'video_used' => $videos,
            'video_left' => max(0, $maxV - $videos),
        ];
    }

    private function fail(string $message, int $status, ?array $stats = null)
    {
        return response()->json(['ok' => false, 'message' => $message, 'stats' => $stats], $status);
    }

    /** Thumbnail JPEG 480px memakai GD (tanpa package tambahan). */
    private function makeThumb(string $src, string $mime): ?string
    {
        try {
            if (!function_exists('imagecreatetruecolor')) {
                return null;
            }
            $info = @getimagesize($src);
            if (!$info || ($info[0] * $info[1]) > 40_000_000) {
                return null; // terlalu besar untuk diproses GD, pakai file asli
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

            $rel = config('qrnatal.disk_dir') . '/thumbs/' . Str::random(32) . '.jpg';
            $abs = Storage::disk('public')->path($rel);
            if (!is_dir(dirname($abs))) {
                mkdir(dirname($abs), 0775, true);
            }
            imagejpeg($thumb, $abs, 78);

            return $rel;
        } catch (Throwable $e) {
            return null;
        }
    }
}
