<?php

namespace App\Services;

use App\Models\DrawState;
use App\Models\DrawWinner;
use Illuminate\Support\Facades\DB;

class DrawService
{
    public const SESSIONS = ['biasa' => 'Sesi Biasa', 'utama' => 'Sesi Utama'];

    /* ---------------- Pengaturan & hitungan ---------------- */

    public function state(bool $lock = false): DrawState
    {
        $q = DrawState::query();
        if ($lock) {
            $q->lockForUpdate();
        }

        return $q->find(1) ?? DrawState::create(['id' => 1])->fresh();
    }

    public function digits(DrawState $s): int
    {
        return max(3, strlen((string) $s->number_max));
    }

    public function fmt(int $n, DrawState $s): string
    {
        return str_pad((string) $n, $this->digits($s), '0', STR_PAD_LEFT);
    }

    public function total(string $key, DrawState $s): int
    {
        return $key === 'utama' ? (int) $s->utama_total : (int) $s->biasa_total;
    }

    /** Sesi utama selalu 1 nomor per klik. */
    public function perClick(string $key, DrawState $s): int
    {
        return $key === 'utama' ? 1 : max(1, (int) $s->biasa_per_click);
    }

    public function won(string $key): int
    {
        return DrawWinner::where('session', $key)->where('status', 'won')->count();
    }

    public function remaining(string $key, DrawState $s): int
    {
        return max(0, $this->total($key, $s) - $this->won($key));
    }

    /** Nomor yang masih boleh keluar: rentang dikurangi yang sudah menang ATAU tidak hadir. */
    public function pool(DrawState $s): array
    {
        $used = DrawWinner::pluck('number')->map(fn ($n) => (int) $n)->all();

        return array_values(array_diff(range((int) $s->number_min, (int) $s->number_max), $used));
    }

    /** Ambil $n nomor acak unik dari $pool memakai pengacak aman (random_int). */
    public static function pick(array $pool, int $n): array
    {
        $len = count($pool);
        $n = max(0, min($n, $len));

        for ($i = 0; $i < $n; $i++) {
            $j = random_int($i, $len - 1);
            [$pool[$i], $pool[$j]] = [$pool[$j], $pool[$i]];
        }

        return array_slice($pool, 0, $n);
    }

    /* ---------------- Aksi ---------------- */

    public function switchSession(string $key): array
    {
        if (!isset(self::SESSIONS[$key])) {
            return $this->no('Sesi tidak dikenal.');
        }

        return DB::transaction(function () use ($key) {
            $s = $this->state(true);
            if ($s->phase === 'rolling') {
                return $this->no('Tekan STOP dulu sebelum ganti sesi.');
            }
            $s->update(['active_session' => $key]);

            return ['ok' => true];
        });
    }

    public function play(): array
    {
        return DB::transaction(function () {
            $s = $this->state(true);
            if ($s->phase === 'rolling') {
                return $this->no('Undian sedang berputar.');
            }

            $key = $s->active_session;
            $remain = $this->remaining($key, $s);
            if ($remain <= 0) {
                return $this->no('Hadiah ' . self::SESSIONS[$key] . ' sudah habis.');
            }

            $poolCount = count($this->pool($s));
            if ($poolCount <= 0) {
                return $this->no('Semua nomor sudah keluar.');
            }

            $count = min($this->perClick($key, $s), $remain, $poolCount);
            $s->update([
                'phase'              => 'rolling',
                'rolling_count'      => $count,
                'rolling_started_at' => now(),
            ]);

            return ['ok' => true];
        });
    }

    /** Nomor ditentukan di SERVER saat STOP, bukan oleh animasi di layar. */
    public function stop(): array
    {
        return DB::transaction(function () {
            $s = $this->state(true);
            if ($s->phase !== 'rolling') {
                return $this->no('Undian belum diputar.');
            }

            $key = $s->active_session;
            $pool = $this->pool($s);
            $count = min((int) $s->rolling_count, count($pool), $this->remaining($key, $s));

            if ($count <= 0) {
                $s->update(['phase' => 'idle', 'rolling_count' => 0]);

                return $this->no('Tidak ada nomor atau hadiah yang tersisa.');
            }

            $round = (int) $s->round_seq + 1;
            foreach (self::pick($pool, $count) as $n) {
                DrawWinner::create(['session' => $key, 'number' => $n, 'round' => $round, 'status' => 'won']);
            }
            $s->update(['phase' => 'idle', 'rolling_count' => 0, 'round_seq' => $round]);

            return ['ok' => true, 'round' => $round];
        });
    }

    /** Batal: pemenang tidak hadir. Nomor dicoret (tidak akan keluar lagi) dan kuota hadiah kembali. */
    public function void(int $id): array
    {
        return DB::transaction(function () use ($id) {
            $w = DrawWinner::lockForUpdate()->find($id);
            if (!$w) {
                return $this->no('Nomor tidak ditemukan.');
            }
            if ($w->status === 'void') {
                return ['ok' => true];
            }
            if ($w->claimed_at) {
                return $this->no('Hadiah nomor ini sudah diambil. Urungkan penanda "Sudah diambil" dulu kalau mau membatalkan.');
            }
            $w->update(['status' => 'void', 'voided_at' => now()]);

            return ['ok' => true];
        });
    }

    /** Tandai hadiah sudah diambil. Tidak mengubah kuota hadiah. */
    public function claim(int $id): array
    {
        return DB::transaction(function () use ($id) {
            $w = DrawWinner::lockForUpdate()->find($id);
            if (!$w) {
                return $this->no('Nomor tidak ditemukan.');
            }
            if ($w->status === 'void') {
                return $this->no('Nomor ini sudah dibatalkan.');
            }
            if (!$w->claimed_at) {          // sudah diambil: biarkan waktu aslinya
                $w->update(['claimed_at' => now()]);
            }

            return ['ok' => true];
        });
    }

    /** Urungkan penanda "Sudah diambil" (koreksi salah ketuk). */
    public function unclaim(int $id): array
    {
        return DB::transaction(function () use ($id) {
            $w = DrawWinner::lockForUpdate()->find($id);
            if (!$w) {
                return $this->no('Nomor tidak ditemukan.');
            }
            $w->update(['claimed_at' => null]);

            return ['ok' => true];
        });
    }

    public function cancelRoll(): void
    {
        $this->state()->update(['phase' => 'idle', 'rolling_count' => 0]);
    }

    public function reset(string $which): void
    {
        DB::transaction(function () use ($which) {
            if ($which === 'semua') {
                DrawWinner::query()->delete();
            } else {
                DrawWinner::where('session', $which)->delete();
            }
            $this->state(true)->update(['phase' => 'idle', 'rolling_count' => 0]);
        });
    }

    /* ---------------- Data untuk layar / tablet ---------------- */

    public function snapshot(): array
    {
        $s = $this->state();
        $key = $s->active_session;

        $history = [];
        foreach (['utama', 'biasa'] as $k) {
            $rows = DrawWinner::where('session', $k)->where('status', 'won')->orderByDesc('id')->get();
            $cancelled = DrawWinner::where('session', $k)->where('status', 'void')->orderByDesc('id')->get();
            $history[$k] = [
                'name'    => self::SESSIONS[$k],
                'total'   => $this->total($k, $s),
                'won'     => $rows->count(),
                'claimed' => $rows->filter(fn ($w) => $w->claimed_at !== null)->count(),
                'numbers' => $rows->map(fn ($w) => [
                    'id'      => $w->id,
                    'n'       => $this->fmt((int) $w->number, $s),
                    'round'   => (int) $w->round,
                    'claimed' => $w->claimed_at !== null,
                ])->values()->all(),
                // Nomor yang dibatalkan: tidak dihitung menang, tapi layar tetap menampilkannya (abu-abu).
                'cancelled' => $cancelled->map(fn ($w) => [
                    'id'    => $w->id,
                    'n'     => $this->fmt((int) $w->number, $s),
                    'round' => (int) $w->round,
                ])->values()->all(),
            ];
        }

        $lastRound = null;
        $maxRound = DrawWinner::where('session', $key)->max('round');
        if ($maxRound) {
            $rows = DrawWinner::where('session', $key)->where('round', $maxRound)->orderBy('id')->get();
            $lastRound = [
                'id'      => (int) $maxRound,
                'numbers' => $rows->map(fn ($w) => [
                    'id'      => $w->id,
                    'n'       => $this->fmt((int) $w->number, $s),
                    'void'    => $w->status === 'void',
                    'claimed' => $w->claimed_at !== null,
                ])->values()->all(),
            ];
        }

        return [
            'phase'         => $s->phase,
            'rolling_count' => (int) $s->rolling_count,
            'session'       => $key,
            'session_name'  => self::SESSIONS[$key],
            'per_click'     => $this->perClick($key, $s),
            'total'         => $this->total($key, $s),
            'remaining'     => $this->remaining($key, $s),
            'digits'        => $this->digits($s),
            'pool_left'     => count($this->pool($s)),
            'max_round'     => (int) $s->round_seq,
            'last_round'    => $lastRound,
            'history'       => $history,
        ];
    }

    private function no(string $message): array
    {
        return ['ok' => false, 'message' => $message];
    }
}