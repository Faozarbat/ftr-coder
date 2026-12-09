<?php

namespace App\Http\Controllers;

use App\Models\DrawWinner;
use App\Services\DrawService;
use Illuminate\Http\Request;

class DrawController extends Controller
{
    public function __construct(private DrawService $svc)
    {
    }

    /* ---------------- Publik: layar ---------------- */

    public function display()
    {
        return view('draw.display');
    }

    public function state()
    {
        return response()->json($this->svc->snapshot())
            ->header('Cache-Control', 'no-store, max-age=0');
    }

    /* ---------------- PWA (supaya halaman kontrol bisa dipasang & dibuka layar penuh) ---------------- */

    public function manifest()
    {
        $icon = fn (int $n, string $purpose) => [
            'src' => asset("draw-pwa/icon-{$n}.png"), 'sizes' => "{$n}x{$n}", 'type' => 'image/png', 'purpose' => $purpose,
        ];

        return response()->json([
            'name'             => 'Kontrol Lucky Draw',
            'short_name'       => 'Lucky Draw',
            'start_url'        => route('draw.control', [], false),
            'scope'            => '/gereja/draw/',
            'display'          => 'fullscreen',
            'display_override' => ['fullscreen', 'standalone'],
            'orientation'      => 'any',
            'background_color' => '#0d3b2c',
            'theme_color'      => '#0d3b2c',
            'icons'            => [$icon(192, 'any'), $icon(512, 'any'), $icon(512, 'maskable')],
        ])->header('Content-Type', 'application/manifest+json');
    }

    /** Service worker minimal: hanya agar bisa dipasang. Sengaja TIDAK menyimpan cache (data undian harus selalu langsung dari server). */
    public function serviceWorker()
    {
        $js = <<<'JS'
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
self.addEventListener('fetch', () => {});
JS;

        return response($js, 200, [
            'Content-Type'           => 'application/javascript',
            'Cache-Control'          => 'no-cache',
            'Service-Worker-Allowed' => '/gereja/draw/',
        ]);
    }

    /* ---------------- Login (kontrol + admin) ---------------- */

    public function loginForm(Request $r)
    {
        return view('draw.login', ['to' => $r->query('to') === 'admin' ? 'admin' : 'kontrol']);
    }

    public function login(Request $r)
    {
        $ok = hash_equals((string) config('draw.password'), (string) $r->input('password'));
        if (!$ok) {
            return back()->withErrors(['password' => 'Password salah.']);
        }

        $r->session()->regenerate();
        $r->session()->put('draw_auth', true);

        return redirect()->route($r->input('to') === 'admin' ? 'draw.admin' : 'draw.control');
    }

    public function logout(Request $r)
    {
        $r->session()->forget('draw_auth');

        return redirect()->route('draw.login');
    }

    /* ---------------- Kontrol (tablet) ---------------- */

    public function control()
    {
        return view('draw.control');
    }

    public function setSession(Request $r)
    {
        $d = $r->validate(['session' => 'required|in:biasa,utama']);

        return $this->reply($this->svc->switchSession($d['session']));
    }

    public function play()
    {
        return $this->reply($this->svc->play());
    }

    public function stop()
    {
        return $this->reply($this->svc->stop());
    }

    public function void(DrawWinner $winner)
    {
        return $this->reply($this->svc->void($winner->id));
    }

    public function claim(DrawWinner $winner)
    {
        return $this->reply($this->svc->claim($winner->id));
    }

    public function unclaim(DrawWinner $winner)
    {
        return $this->reply($this->svc->unclaim($winner->id));
    }

    private function reply(array $res)
    {
        return response()->json($res + ['state' => $this->svc->snapshot()], $res['ok'] ? 200 : 422);
    }

    /* ---------------- Admin ---------------- */

    public function admin()
    {
        $s = $this->svc->state();

        return view('draw.admin', [
            's'       => $s,
            'snap'    => $this->svc->snapshot(),
            'winners' => DrawWinner::orderByDesc('id')->get(),
            'digits'  => $this->svc->digits($s),
        ]);
    }

    public function saveSettings(Request $r)
    {
        $d = $r->validate([
            'number_min'      => 'required|integer|min:1|max:99999',
            'number_max'      => 'required|integer|min:1|max:99999|gt:number_min',
            'biasa_total'     => 'required|integer|min:1|max:5000',
            'biasa_per_click' => 'required|integer|min:1|max:50',
            'utama_total'     => 'required|integer|min:1|max:500',
        ], [
            'number_max.gt' => 'Nomor terbesar harus lebih besar dari nomor terkecil.',
        ]);

        if ($d['number_max'] - $d['number_min'] > 20000) {
            return back()->withErrors(['number_max' => 'Rentang nomor terlalu lebar (maksimal 20.000).'])->withInput();
        }
        if ($this->svc->state()->phase === 'rolling') {
            return back()->withErrors(['number_min' => 'Undian sedang berputar. Hentikan dulu sebelum mengubah pengaturan.'])->withInput();
        }

        $this->svc->state()->update($d);

        return back()->with('ok', 'Pengaturan disimpan.');
    }

    public function reset(Request $r)
    {
        $d = $r->validate(['session' => 'required|in:biasa,utama,semua']);
        $this->svc->reset($d['session']);

        return back()->with('ok', $d['session'] === 'semua'
            ? 'Semua hasil undian dihapus.'
            : 'Hasil ' . DrawService::SESSIONS[$d['session']] . ' dihapus.');
    }

    public function cancelRoll()
    {
        $this->svc->cancelRoll();

        return back()->with('ok', 'Putaran dihentikan tanpa hasil.');
    }
}
