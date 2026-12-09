<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Lucky Draw - {{ config('draw.event') }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,700;9..144,800&display=swap" rel="stylesheet">
<style>
:root{--pine:#0d3b2c;--pine-2:#176247;--berry:#b0202b;--gold:#e3b04b;--snow:#f3f7f5}
*{box-sizing:border-box}
html,body{height:100%;margin:0}
body{background:#0a2f23;color:#fff;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;overflow:hidden}
.screen{display:grid;grid-template-columns:minmax(0,1fr) 340px;grid-template-rows:minmax(0,1fr);height:100vh}

/* ---------- Panggung ---------- */
.stage{position:relative;display:flex;flex-direction:column;min-width:0;min-height:0;overflow:hidden;padding:5vh 2vw 2.5vh;
  background-color:#0d3b2c;
  background-image:
    radial-gradient(circle,rgba(255,255,255,.5) 1.4px,transparent 2px),
    radial-gradient(circle,rgba(255,255,255,.28) 1.2px,transparent 2px),
    linear-gradient(180deg,#0d3b2c,#082a1f);
  background-size:97px 97px,151px 151px,100% 100%;background-position:0 0,41px 63px,0 0}
.lights{position:absolute;top:0;left:0;right:0;height:26px;display:flex;justify-content:space-around;pointer-events:none}
.lights i{position:relative;top:6px;width:11px;height:15px;border-radius:50% 50% 50% 50%/40% 40% 60% 60%;background:var(--c);box-shadow:0 0 10px 2px var(--c);animation:glow 2.6s ease-in-out infinite;animation-delay:var(--d)}
@keyframes glow{0%,100%{opacity:1}50%{opacity:.45}}
.top{text-align:center}
.top h1{margin:0;font:800 clamp(30px,5.2vh,58px)/1.1 "Fraunces",Georgia,serif;letter-spacing:.01em}
.top .event{margin:.4vh 0 0;color:var(--gold);font-weight:600;font-size:clamp(15px,2.3vh,24px)}
.session{display:flex;justify-content:center;align-items:center;gap:18px;margin-top:2.2vh;font-size:clamp(16px,2.6vh,26px)}
.badge{padding:.35em 1.1em;border-radius:999px;font-weight:800;background:var(--pine-2);border:2px solid #ffffff55}
.badge.utama{background:var(--gold);color:#3a2a00;border-color:#fff3}
.left b{font:800 1.4em "Fraunces",Georgia,serif;color:var(--gold)}

/* ---------- Angka (reel) ---------- */
.tiles{flex:1;min-height:0;display:flex;flex-wrap:wrap;gap:.3em;justify-content:center;align-content:center;padding:1vh 1vw;overflow:auto}
.tile{display:flex;gap:.06em;padding:.16em;border-radius:.2em;background:linear-gradient(180deg,#f0c765,#b98524);box-shadow:0 .1em .3em #0008}
.tile.ghost{opacity:.4}
.tile.void{filter:grayscale(1);opacity:.35}
.tile.won{box-shadow:0 0 0 .04em #fff,0 0 .5em .1em rgba(255,214,102,.85);animation:pop .7s ease-out}
@keyframes pop{0%{transform:scale(1)}40%{transform:scale(1.07)}100%{transform:scale(1)}}
.reel{position:relative;width:.72em;height:1.08em;overflow:hidden;background:#fffdf8;border-radius:.1em;box-shadow:inset 0 .06em .12em #0006}
.reel::after{content:"";position:absolute;inset:0;pointer-events:none;background:linear-gradient(180deg,rgba(0,0,0,.3),transparent 24%,transparent 76%,rgba(0,0,0,.3))}
.strip{will-change:transform}
.strip i{display:block;height:1.08em;line-height:1.08em;text-align:center;font-style:normal;font-weight:900;font-family:"Arial Black","Segoe UI Black",Impact,system-ui,sans-serif;color:var(--pine)}
.reel.spin .strip{filter:blur(1.4px)}
.conn{position:absolute;left:14px;bottom:10px;font-size:13px;color:#ffd0d0}
#confetti{position:fixed;inset:0;pointer-events:none;z-index:5}

/* ---------- Sidebar riwayat ---------- */
.side{background:#071f17;border-left:1px solid #ffffff1f;padding:3vh 18px 20px;overflow:auto}
.side h2{margin:0;font:800 23px/1.2 "Fraunces",Georgia,serif}
.side .hint{margin:2px 0 0;color:#9fb5aa;font-size:13px}
.sec{margin-top:20px}
.sec h3{display:flex;justify-content:space-between;align-items:baseline;margin:0 0 9px;font-size:16px;color:var(--gold)}
.sec h3 span{color:#cfe0d6;font-size:13px;font-weight:600}
.chips{display:grid;grid-template-columns:repeat(3,1fr);gap:7px}
.chip{padding:7px 0;border-radius:9px;text-align:center;background:#ffffff14;border:1px solid #ffffff22;
  font:900 21px/1 "Arial Black","Segoe UI Black",Impact,system-ui,sans-serif;letter-spacing:.02em}
.chip.new{background:var(--gold);border-color:var(--gold);color:#3a2a00}
.chip.claimed{background:#1f8a56;border-color:#36b377;color:#fff}
.chip.claimed::before{content:"\2713";font-size:.7em;margin-right:.3em}
.chip.void{background:transparent;border:1px dashed #ffffff44;color:#7f948a;text-decoration:line-through;font-weight:700}
.legend{display:flex;flex-wrap:wrap;gap:4px 12px;margin-top:8px;font-size:12.5px;color:#9fb5aa}
.legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:5px;vertical-align:-1px}
.legend .new{background:var(--gold)} .legend .claimed{background:#1f8a56} .legend .void{background:#5b6b63}
.none{color:#8fa79b;font-size:14px}
@media (prefers-reduced-motion:reduce){.lights i,.tile.won{animation:none}}
</style>
</head>
<body data-state="{{ route('draw.state') }}">
<div class="screen">
  <section class="stage">
    <div class="lights" aria-hidden="true">
      <i style="--c:#e8404a;--d:0s"></i><i style="--c:#f2c14e;--d:.4s"></i><i style="--c:#3fbf7f;--d:.9s"></i><i style="--c:#fff;--d:1.3s"></i>
      <i style="--c:#e8404a;--d:1.8s"></i><i style="--c:#f2c14e;--d:.2s"></i><i style="--c:#3fbf7f;--d:.7s"></i><i style="--c:#fff;--d:1.1s"></i>
      <i style="--c:#e8404a;--d:1.6s"></i><i style="--c:#f2c14e;--d:.5s"></i><i style="--c:#3fbf7f;--d:1s"></i><i style="--c:#fff;--d:.3s"></i>
      <i style="--c:#e8404a;--d:.6s"></i><i style="--c:#f2c14e;--d:1.5s"></i><i style="--c:#3fbf7f;--d:.1s"></i><i style="--c:#fff;--d:1.9s"></i>
    </div>
    <header class="top">
      <h1>{{ config('draw.title') }}</h1>
      <p class="event">{{ config('draw.event') }}</p>
    </header>
    <div class="session">
      <span id="sessName" class="badge">Memuat...</span>
      <span class="left" id="sessInfo"></span>
    </div>
    <div class="tiles" id="tiles" aria-live="polite"></div>
    <div id="conn" class="conn" hidden>Menunggu koneksi ke server...</div>
  </section>

  <aside class="side">
    <h2>Riwayat pemenang</h2>
    <div class="legend"><span><i class="new"></i>Terbaru</span><span><i class="claimed"></i>Sudah diambil</span><span><i class="void"></i>Batal</span></div>
    <div id="sideBody"></div>
  </aside>
</div>
<canvas id="confetti"></canvas>

<script>
(function () {
  'use strict';
  const STATE_URL = document.body.dataset.state;
  const $ = id => document.getElementById(id);
  const tilesEl = $('tiles'), sessName = $('sessName'), sessInfo = $('sessInfo'),
        sideBody = $('sideBody'), connEl = $('conn');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const SPIN_SPEED = 30;      // digit per detik saat berputar
  const STOP_MS = 1100;       // lama perlambatan sampai berhenti

  let tiles = [];             // [{el, reels:[{el,strip,p,speed,mode,anim}]}]
  let digits = 3;
  let mode = 'idle';          // idle | spinning | revealing
  let seenMax = null;         // putaran tertinggi yang sudah ditampilkan
  let shownSig = null;        // identitas isi tile yang sedang tampil
  let sideSig = null;
  let latest = null, pendingStops = 0, fails = 0;

  /* ---------- Reel ---------- */
  function makeReel() {
    const el = document.createElement('div'); el.className = 'reel';
    const strip = document.createElement('div'); strip.className = 'strip';
    for (let i = 0; i <= 11; i++) {               // 0-9 lalu 0,1 lagi agar putaran mulus
      const d = document.createElement('i'); d.textContent = String(i % 10); strip.appendChild(d);
    }
    el.appendChild(strip);
    return { el, strip, p: 0, speed: SPIN_SPEED, mode: 'idle', anim: null };
  }
  function setPos(r, p) {
    r.p = ((p % 10) + 10) % 10;
    r.strip.style.transform = 'translateY(' + (-r.p * 1.08) + 'em)';
  }
  function buildTiles(count, ghost) {
    tilesEl.innerHTML = ''; tiles = [];
    for (let i = 0; i < count; i++) {
      const el = document.createElement('div'); el.className = 'tile' + (ghost ? ' ghost' : '');
      const reels = [];
      for (let d = 0; d < digits; d++) {
        const r = makeReel(); r.speed = SPIN_SPEED * (0.85 + Math.random() * 0.3);
        el.appendChild(r.el); reels.push(r);
      }
      tilesEl.appendChild(el); tiles.push({ el, reels });
    }
    fit();
  }
  function setTileDigits(t, str) {
    t.reels.forEach((r, i) => { r.mode = 'idle'; r.el.classList.remove('spin'); setPos(r, parseInt(str[i], 10) || 0); });
  }
  /* Cari ukuran huruf terbesar agar semua tile muat di panggung. */
  function fit() {
    const n = Math.max(1, tiles.length);
    tilesEl.style.fontSize = '1px';   // kecilkan dulu: ukur ruang yang benar-benar tersedia, bukan yang membengkak oleh huruf lama
    const cs = getComputedStyle(tilesEl);
    const px = v => parseFloat(v) || 0;
    const W = tilesEl.clientWidth - px(cs.paddingLeft) - px(cs.paddingRight);
    const H = tilesEl.clientHeight - px(cs.paddingTop) - px(cs.paddingBottom);
    const tw = digits * 0.72 + (digits - 1) * 0.06 + 0.32, th = 1.08 + 0.32, gap = 0.3;
    let best = 14;
    for (let cols = 1; cols <= n; cols++) {
      const rows = Math.ceil(n / cols);
      const fsW = W / (cols * tw + (cols - 1) * gap);
      const fsH = H / (rows * th + (rows - 1) * gap);
      best = Math.max(best, Math.min(fsW, fsH));
    }
    tilesEl.style.fontSize = Math.floor(best) + 'px';
  }
  addEventListener('resize', fit);

  /* ---------- Animasi ---------- */
  let lastT = performance.now();
  function frame(now) {
    const dt = Math.min(0.05, (now - lastT) / 1000); lastT = now;
    for (const t of tiles) for (const r of t.reels) {
      if (r.mode === 'spin') { setPos(r, r.p + r.speed * dt); continue; }
      if (r.mode !== 'stopping') continue;
      const a = r.anim;
      if (!a.started) {
        if (now < a.at) { setPos(r, r.p + r.speed * dt); continue; }   // belum gilirannya, masih berputar
        a.started = true; a.t0 = now; a.s = r.p;
        a.dist = (((a.target - r.p) % 10) + 10) % 10 + 10;               // minimal 1 putaran penuh lagi
      }
      const u = Math.min(1, (now - a.t0) / STOP_MS);
      setPos(r, a.s + a.dist * (1 - Math.pow(1 - u, 3)));              // melambat lalu berhenti
      if (u > 0.5) r.el.classList.remove('spin');
      if (u >= 1) { setPos(r, a.target); r.mode = 'done'; r.el.classList.remove('spin'); a.cb && a.cb(); }
    }
    requestAnimationFrame(frame);
  }
  requestAnimationFrame(frame);

  function spinAll() {
    tiles.forEach(t => t.reels.forEach(r => { r.mode = 'spin'; r.el.classList.add('spin'); }));
  }
  function startSpin(count) {
    mode = 'spinning';
    buildTiles(Math.max(1, count), false);
    spinAll();
  }

  /* Hentikan reel satu per satu sesuai nomor hasil dari server. */
  function reveal(d, spinFirst) {
    const nums = d.last_round.numbers, n = nums.length;
    mode = 'revealing';
    if (!spinFirst && tiles.length === n && tiles.some(t => t.reels.some(r => r.mode === 'spin'))) {
      // sudah berputar dengan jumlah tile yang pas
    } else {
      buildTiles(n, false); spinAll();
    }
    const tileGap = Math.min(380, 3600 / n);
    const digitGap = n === 1 ? 650 : 240;
    const base = spinFirst ? 1100 : 500;
    const t0 = performance.now();
    pendingStops = 0;
    nums.forEach((item, ti) => {
      const t = tiles[ti];
      if (item.void) t.el.classList.add('void');
      item.n.split('').forEach((ch, ri) => {
        const r = t.reels[ri]; if (!r) return;
        pendingStops++;
        r.mode = 'stopping';
        r.anim = {
          at: t0 + base + ti * tileGap + ri * digitGap, target: parseInt(ch, 10), started: false,
          cb: () => {
            if (ri === item.n.length - 1) t.el.classList.add('won');
            if (--pendingStops === 0) finish(d);
          }
        };
      });
    });
  }
  function finish(d) {
    mode = 'idle';
    seenMax = Math.max(seenMax, d.last_round.id);
    shownSig = d.session + '#' + d.last_round.id;
    celebrate();
    handle(latest || d);          // sidebar dan sisa hadiah baru diperbarui SETELAH angka berhenti
  }

  /* ---------- Tampilan tetap (tanpa animasi) ---------- */
  function ghostCount(d) { return Math.max(1, Math.min(d.per_click, d.remaining)); }
  function settleOrUpdate(d) {
    const lr = d.last_round;
    const sig = lr ? d.session + '#' + lr.id : 'ghost:' + d.session + ':' + ghostCount(d) + ':' + digits;
    if (sig === shownSig) {
      if (lr) lr.numbers.forEach((it, i) => tiles[i] && tiles[i].el.classList.toggle('void', it.void));
      return;
    }
    shownSig = sig;
    if (!lr) {
      buildTiles(ghostCount(d), true); tiles.forEach(t => setTileDigits(t, '0'.repeat(digits)));
    } else {
      buildTiles(lr.numbers.length, false);
      lr.numbers.forEach((it, i) => { setTileDigits(tiles[i], it.n); tiles[i].el.classList.add('won'); tiles[i].el.style.animation = 'none'; tiles[i].el.classList.toggle('void', it.void); });
    }
  }

  /* ---------- Header + sidebar ---------- */
  function renderHeader(d) {
    sessName.textContent = d.session_name;
    sessName.className = 'badge ' + d.session;
    sessInfo.textContent = '';
    sessInfo.append('Sisa hadiah ');
    const b = document.createElement('b'); b.textContent = d.remaining; sessInfo.append(b, ' dari ' + d.total);
  }
  function renderSide(d) {
    const sig = JSON.stringify(d.history) + '|' + d.max_round;
    if (sig === sideSig) return;
    sideSig = sig;
    sideBody.innerHTML = '';
    ['utama', 'biasa'].forEach(k => {
      const h = d.history[k];
      const items = h.numbers.map(x => Object.assign({}, x, { void: false }))
        .concat((h.cancelled || []).map(x => Object.assign({}, x, { void: true })))
        .sort((a, b) => b.id - a.id);
      const sec = document.createElement('div'); sec.className = 'sec';
      const t = document.createElement('h3'); t.textContent = h.name;
      const c = document.createElement('span');
      c.textContent = h.won + ' dari ' + h.total + (h.claimed ? ', ' + h.claimed + ' diambil' : '');
      t.appendChild(c); sec.appendChild(t);
      if (!items.length) {
        const e = document.createElement('div'); e.className = 'none'; e.textContent = 'Belum ada pemenang'; sec.appendChild(e);
      } else {
        const g = document.createElement('div'); g.className = 'chips';
        items.forEach(x => {
          const ch = document.createElement('div');
          ch.className = 'chip' + (x.void ? ' void' : x.claimed ? ' claimed' : x.round === d.max_round ? ' new' : '');
          ch.textContent = x.n; g.appendChild(ch);
        });
        sec.appendChild(g);
      }
      sideBody.appendChild(sec);
    });
  }

  /* ---------- Alur utama ---------- */
  function handle(d) {
    latest = d;
    if (d.digits) digits = d.digits;
    if (seenMax === null) seenMax = d.max_round;       // buka halaman di tengah acara: tampilkan apa adanya
    if (mode === 'revealing') return;                   // tunggu angka berhenti dulu

    if (mode === 'spinning') {
      if (d.phase === 'rolling') return;
      if (d.last_round && d.last_round.id > seenMax) return reveal(d, false);
      mode = 'idle'; shownSig = null;                   // putaran dibatalkan admin
      renderHeader(d); renderSide(d); settleOrUpdate(d); return;
    }

    if (d.phase === 'rolling') {
      renderHeader(d); renderSide(d);
      startSpin(d.rolling_count || 1); return;
    }
    if (d.last_round && d.last_round.id > seenMax) return reveal(d, true);   // STOP terlalu cepat, putar singkat dulu

    seenMax = Math.max(seenMax, d.max_round);
    renderHeader(d); renderSide(d); settleOrUpdate(d);
  }

  async function poll() {
    try {
      const r = await fetch(STATE_URL + '?_=' + Date.now(), { cache: 'no-store' });
      if (!r.ok) throw new Error('http');
      handle(await r.json()); fails = 0; connEl.hidden = true;
    } catch (e) { if (++fails >= 3) connEl.hidden = false; }
    setTimeout(poll, mode === 'spinning' ? 600 : 1000);
  }
  poll();

  /* ---------- Konfeti ---------- */
  function celebrate() {
    if (reduced) return;
    const c = $('confetti'), ctx = c.getContext('2d');
    c.width = innerWidth; c.height = innerHeight;
    const cols = ['#e8404a', '#3fbf7f', '#e3b04b', '#ffffff'];
    const ps = Array.from({ length: 170 }, () => ({
      x: Math.random() * c.width, y: -20 - Math.random() * c.height * 0.4,
      vx: (Math.random() - 0.5) * 3, vy: 2 + Math.random() * 4, s: 6 + Math.random() * 7,
      r: Math.random() * 6, vr: (Math.random() - 0.5) * 0.3, col: cols[(Math.random() * 4) | 0]
    }));
    const t0 = performance.now();
    (function step(now) {
      ctx.clearRect(0, 0, c.width, c.height);
      let alive = false;
      for (const p of ps) {
        p.x += p.vx; p.y += p.vy; p.vy += 0.03; p.r += p.vr;
        if (p.y < c.height + 20) alive = true;
        ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.r); ctx.fillStyle = p.col;
        ctx.fillRect(-p.s / 2, -p.s / 4, p.s, p.s / 2); ctx.restore();
      }
      if (alive && now - t0 < 5000) requestAnimationFrame(step); else ctx.clearRect(0, 0, c.width, c.height);
    })(t0);
  }

  // Tekan F untuk layar penuh
  addEventListener('keydown', e => {
    if (e.key === 'f' || e.key === 'F') {
      if (document.fullscreenElement) document.exitFullscreen(); else document.documentElement.requestFullscreen();
    }
  });
})();
</script>
</body>
</html>