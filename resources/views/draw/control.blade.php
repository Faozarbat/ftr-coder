<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0d3b2c">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Lucky Draw">
<link rel="manifest" href="{{ route('draw.manifest') }}">
<link rel="apple-touch-icon" href="{{ asset('draw-pwa/icon-180.png') }}">
<title>Kontrol Lucky Draw</title>
<style>
:root{--pine:#0d3b2c;--pine-2:#176247;--berry:#b0202b;--berry-2:#8a1520;--gold:#e3b04b;--snow:#f3f7f5;--ink:#17261f;--muted:#62736a;--line:#dbe6e0}
*{box-sizing:border-box;-webkit-tap-highlight-color:transparent}
body{margin:0;background:var(--snow);color:var(--ink);font:17px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;touch-action:manipulation}
.top{background:var(--pine);color:#fff;padding:12px 16px;padding-top:calc(12px + env(safe-area-inset-top));display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:4px 10px}
.top h1{margin:0;font-size:19px}
.top > div{margin-left:auto}
.top form{margin:0}
.top button{background:none;border:0;color:#ffe9b0;font:600 15px system-ui;cursor:pointer;padding:10px 8px}
.top #fs{border:1px solid #ffe9b066;border-radius:10px;padding:8px 12px}
.wrap{max-width:760px;margin:0 auto;padding:16px 14px 40px}
.seg{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.seg button{padding:16px 10px;border-radius:14px;border:3px solid var(--line);background:#fff;font:800 19px system-ui;color:var(--ink);cursor:pointer}
.seg button.on{background:var(--pine-2);border-color:var(--pine-2);color:#fff}
.seg button[data-s=utama].on{background:var(--gold);border-color:var(--gold);color:#3a2a00}
.seg button:disabled{opacity:.55}
.info{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:14px 0}
.info div{background:#fff;border:1px solid var(--line);border-radius:12px;padding:10px 14px}
.info small{display:block;color:var(--muted);font-size:13px}
.info b{font:800 28px/1.1 system-ui}
.go{display:block;width:100%;min-height:26vh;border:0;border-radius:22px;font:900 clamp(40px,9vw,72px)/1 system-ui;color:#fff;background:var(--pine-2);cursor:pointer;box-shadow:0 8px 0 #0d3b2c}
.go:active{transform:translateY(5px);box-shadow:0 3px 0 #0d3b2c}
.go.stop{background:var(--berry);box-shadow:0 8px 0 var(--berry-2)}
.go:disabled{background:#9fb1a8;box-shadow:0 8px 0 #7d9086;cursor:not-allowed}
.msg{min-height:26px;margin:12px 2px;font-weight:600;color:var(--berry)}
.msg.ok{color:var(--pine-2)}
.card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px 16px;margin:0 0 14px}
.card h2{margin:0 0 8px;font-size:18px}
.row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 8px;border-bottom:1px solid var(--line);border-radius:10px}
.row:last-child{border-bottom:0}
.row b{font:900 26px/1 "Arial Black","Segoe UI Black",Impact,system-ui,sans-serif;letter-spacing:.03em}
.row.claimed{background:#eaf6ee}
.row.void b{text-decoration:line-through;color:#9aa8a0}
.acts{display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end}
.tag{font-size:13px;font-weight:800;padding:4px 10px;border-radius:999px}
.tag.done{background:var(--pine-2);color:#fff}
.tag.cancel{background:#fdeaea;color:var(--berry)}
.mini{min-height:44px;border-radius:10px;padding:0 14px;font:800 15px system-ui;cursor:pointer;border:2px solid var(--line);background:#fff}
.mini.take{background:var(--pine-2);border-color:var(--pine-2);color:#fff}
.mini.cancel{color:var(--berry)}
.mini.undo{color:var(--muted);font-weight:700}
.filter{display:flex;gap:8px;margin:2px 0 8px}
.filter button{flex:1;min-height:42px;border-radius:10px;border:2px solid var(--line);background:#fff;font:700 14px system-ui;cursor:pointer}
.filter button.on{background:var(--pine);border-color:var(--pine);color:#fff}
.sub{margin:-2px 0 8px;color:var(--muted);font-size:14px}
.none{color:var(--muted)}

/* ---------- Tampilan HP ---------- */
.gobar{margin-bottom:14px}
.barinfo{display:none}
.msg:empty{display:none}
.msg{min-height:0}
@media (max-width:700px){
  body{font-size:16px}
  .top h1{font-size:17px}
  .top button{padding:11px 8px}
  .wrap{padding:12px 10px calc(150px + env(safe-area-inset-bottom))}
  .seg button{padding:14px 6px;font-size:17px;min-height:56px}
  .info{gap:8px;margin:10px 0}
  .info div{padding:8px 12px}
  .info b{font-size:24px}
  .card{padding:12px;border-radius:12px;margin-bottom:12px}
  .card h2{font-size:17px}

  /* PLAY / STOP selalu terlihat di bawah layar */
  .gobar{margin:0;position:fixed;left:0;right:0;bottom:0;z-index:30;display:flex;flex-direction:column-reverse;gap:6px;
    padding:10px 12px calc(10px + env(safe-area-inset-bottom));background:#fff;border-top:1px solid var(--line);box-shadow:0 -6px 18px rgba(0,0,0,.12)}
  .go{min-height:78px;border-radius:16px;font-size:36px;box-shadow:0 5px 0 #0d3b2c}
  .go.stop{box-shadow:0 5px 0 var(--berry-2)}
  .go:disabled{box-shadow:0 5px 0 #7d9086}
  .go:active{transform:translateY(3px);box-shadow:0 2px 0 #0d3b2c}
  .barinfo{display:block;text-align:center;font-size:14px;font-weight:700;color:var(--pine-2)}
  .msg{margin:0;text-align:center;font-size:15px}

  /* Baris nomor: nomor di atas, tombol besar di bawahnya */
  .row{flex-wrap:wrap;gap:8px;padding:12px 6px}
  .row b{font-size:30px}
  .acts{width:100%;flex-wrap:nowrap;justify-content:stretch;gap:10px}
  .acts .mini{flex:1;min-height:52px;font-size:16px}
  .acts .tag{margin-right:auto}
  .filter button{min-height:46px}
}
/* HP posisi landscape (layar pendek): bilah bawah jadi satu baris */
@media (max-width:900px) and (max-height:500px){
  .top{padding:6px 14px;padding-top:calc(6px + env(safe-area-inset-top))}
  .wrap{padding-bottom:calc(96px + env(safe-area-inset-bottom))}
  .seg button{min-height:46px;padding:8px 6px;font-size:16px}
  .gobar{flex-direction:row-reverse;align-items:center;gap:14px;padding:8px 14px calc(8px + env(safe-area-inset-bottom))}
  .go{flex:0 0 42%;min-height:58px;font-size:30px;border-radius:14px}
  .barinfo{flex:1;text-align:left}
  .msg{flex:1;text-align:left}
}
@media (max-width:380px){
  .top h1{font-size:16px}
  .top #fs{padding:8px 9px;font-size:14px}
  .go{font-size:32px}
  .row b{font-size:27px}
}

/* ---------- Tampilan TABLET landscape: panel kontrol gelap, riwayat ringkas di kanan ---------- */
@media (min-width:901px) and (min-height:501px){
  :root{--ln:rgba(255,255,255,.12);--glass:rgba(255,255,255,.06);--tx:#f3f7f5;--mu:#9db8ab;--ok:#2aa377}
  body{height:100vh;height:100dvh;display:flex;flex-direction:column;overflow:hidden;font-size:18px;color:var(--tx);
    background:radial-gradient(900px 520px at 12% -5%,rgba(42,163,119,.38),transparent 60%),
               radial-gradient(800px 500px at 100% 105%,rgba(176,32,43,.30),transparent 60%),#06231a}
  .top{background:rgba(0,0,0,.28);border-bottom:1px solid var(--ln);padding:10px 26px;padding-top:calc(10px + env(safe-area-inset-top))}
  .top h1{font-size:21px;letter-spacing:.02em;display:flex;align-items:center;gap:12px}
  .top h1::before{content:"";width:10px;height:10px;border-radius:50%;background:var(--gold);box-shadow:0 0 0 4px rgba(227,176,75,.25)}
  .top button{font-size:15px;color:#ffe9b0}
  .top #fs{border:1px solid var(--ln);background:var(--glass)}

  .wrap{flex:1;min-height:0;max-width:none;width:100%;margin:0;padding:20px 26px calc(20px + env(safe-area-inset-bottom));
    display:grid;grid-template-columns:minmax(0,1fr) 380px;grid-template-rows:auto auto minmax(0,1fr) auto;column-gap:22px;row-gap:16px}
  .seg,.info,.gobar{grid-column:1;margin:0}

  /* Pilih sesi */
  .seg{gap:12px}
  .seg button{min-height:68px;font-size:21px;border:1px solid var(--ln);background:var(--glass);color:#cfe3d9;border-radius:16px}
  .seg button.on{background:linear-gradient(180deg,#2aa377,#1b7a5a);border-color:#52c79a;color:#fff;box-shadow:0 6px 18px rgba(42,163,119,.35)}
  .seg button[data-s=utama].on{background:linear-gradient(180deg,#f0c566,#d9a23a);border-color:#f6d98f;color:#3a2a00;box-shadow:0 6px 18px rgba(227,176,75,.35)}

  /* Angka sisa hadiah */
  .info{gap:12px}
  .info div{background:var(--glass);border:1px solid var(--ln);border-radius:16px;padding:12px 18px}
  .info small{color:var(--mu);font-size:14px}
  .info b{font-size:44px;color:var(--gold)}
  .info .none{color:var(--mu)}

  /* PLAY / STOP: pusat perhatian */
  .gobar{display:flex;flex-direction:column;min-height:0}
  .go{flex:1;min-height:150px;font-size:clamp(56px,8vw,96px);letter-spacing:.06em;border-radius:30px;
    background:linear-gradient(180deg,#34b384,#17775a);box-shadow:0 10px 0 #0b4a37,0 26px 44px rgba(0,0,0,.4);
    text-shadow:0 3px 0 rgba(0,0,0,.25)}
  .go:active{transform:translateY(7px);box-shadow:0 3px 0 #0b4a37,0 10px 20px rgba(0,0,0,.4)}
  .go.stop{background:linear-gradient(180deg,#e0414d,#a8202b);box-shadow:0 10px 0 #6e1019,0 26px 44px rgba(0,0,0,.4);animation:pulse 1.2s ease-in-out infinite}
  .go.stop:active{box-shadow:0 3px 0 #6e1019,0 10px 20px rgba(0,0,0,.4)}
  .go:disabled{background:#24433a;color:#6f8d80;box-shadow:0 10px 0 #17302a;text-shadow:none;animation:none}
  @keyframes pulse{50%{filter:brightness(1.12)}}
  @media (prefers-reduced-motion:reduce){.go.stop{animation:none}}
  .msg{margin:14px 2px 0;color:#ffb4ba;text-align:center}
  .msg.ok{color:#8fe0b6}

  /* Kartu */
  .card{margin:0;padding:16px 18px;background:var(--glass);border:1px solid var(--ln);border-radius:18px;color:var(--tx)}
  .card h2{font-size:16px;font-weight:700;color:var(--mu)}
  .none{color:var(--mu)}

  /* Hasil putaran terakhir: nomor besar */
  .card.last{grid-column:1;max-height:34vh;overflow-y:auto;min-height:0;border-color:rgba(227,176,75,.35);background:rgba(227,176,75,.07)}
  .card.last .row b{font-size:56px;color:var(--gold);letter-spacing:.06em}
  .card.last .row{padding:6px 4px}

  /* Riwayat: sempit, ringkas, scroll sendiri */
  .card.list{grid-column:2;grid-row:1 / -1;display:flex;flex-direction:column;min-height:0;padding:14px}
  .card.list h2{font-size:17px;color:var(--tx);margin-bottom:2px}
  .card.list .sub{color:var(--mu);font-size:13px;margin:0 0 10px}
  .card.list #list{flex:1;min-height:0;overflow-y:auto;overscroll-behavior:contain;-webkit-overflow-scrolling:touch}
  .filter{gap:6px;margin:0 0 8px}
  .filter button{min-height:42px;font-size:13px;border:1px solid var(--ln);background:transparent;color:#cfe3d9;border-radius:10px}
  .filter button.on{background:var(--gold);border-color:var(--gold);color:#3a2a00}
  .card.list .row{padding:8px 6px;gap:8px}
  .card.list .row b{font-size:24px}
  .card.list .mini{min-height:44px;padding:0 11px;font-size:13px}

  /* Baris & tombol umum (versi gelap) */
  .row{border-bottom:1px solid rgba(255,255,255,.08)}
  .row b{color:var(--tx)}
  .row.claimed{background:rgba(42,163,119,.16)}
  .row.void b{color:#6f8d80}
  .tag.done{background:var(--ok);color:#fff}
  .tag.cancel{background:rgba(176,32,43,.25);color:#ffb4ba}
  .mini{background:var(--glass);border:1px solid var(--ln);color:#fff;min-height:52px;font-size:16px}
  .mini.take{background:#1f8a5f;border-color:#2aa377;color:#fff}
  .mini.cancel{color:#ff9aa2;background:transparent}
  .mini.undo{color:var(--mu);background:transparent}
}
</style>
</head>
<body
  data-state="{{ route('draw.state') }}"
  data-play="{{ route('draw.play') }}"
  data-stop="{{ route('draw.stop') }}"
  data-session="{{ route('draw.session') }}"
  data-void="{{ url('gereja/draw/kontrol/tidak-hadir') }}"
  data-claim="{{ url('gereja/draw/kontrol/diambil') }}"
  data-unclaim="{{ url('gereja/draw/kontrol/urungkan') }}">

<div class="top">
  <h1>Kontrol Lucky Draw</h1>
  <div style="display:flex;align-items:center;gap:6px">
    <button id="fs" type="button" hidden>Layar penuh</button>
    <form method="post" action="{{ route('draw.logout') }}">@csrf<button type="submit">Keluar</button></form>
  </div>
</div>

<div class="wrap">
  <div class="seg" id="seg">
    <button type="button" data-s="biasa">Sesi Biasa</button>
    <button type="button" data-s="utama">Sesi Utama</button>
  </div>

  <div class="info">
    <div><small>Sisa hadiah</small><b id="left">-</b> <span id="of" class="none"></span></div>
    <div><small>Nomor tiap putaran</small><b id="per">-</b></div>
  </div>

  <div class="gobar">
    <button id="go" class="go" type="button" disabled>...</button>
    <div id="barInfo" class="barinfo"></div>
    <p id="msg" class="msg" role="status"></p>
  </div>

  <div class="card last"><h2>Hasil putaran terakhir</h2><div id="last"><span class="none">Belum ada.</span></div></div>
  <div class="card list">
    <h2 id="listTitle">Pemenang sesi ini</h2>
    <p class="sub" id="listSub"></p>
    <div class="filter" id="filter">
      <button type="button" data-f="all" class="on">Semua</button>
      <button type="button" data-f="open">Belum diambil</button>
      <button type="button" data-f="claimed">Sudah diambil</button>
    </div>
    <div id="list"><span class="none">Belum ada.</span></div>
  </div>
</div>

<script>
(function () {
  'use strict';
  const B = document.body.dataset;
  const csrf = document.querySelector('meta[name=csrf-token]').content;
  const $ = id => document.getElementById(id);
  const go = $('go'), msg = $('msg');
  let st = null, busy = false, lockUntil = 0, unlockTimer = null, filter = 'all';

  function say(t, ok) { msg.textContent = t || ''; msg.className = 'msg' + (ok ? ' ok' : ''); }

  async function post(url, body) {
    busy = true; render();
    try {
      const r = await fetch(url, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify(body || {})
      });
      let j = {}; try { j = await r.json(); } catch (e) {}
      if (r.status === 401) { location.reload(); return null; }
      if (r.status === 419) { say('Halaman kedaluwarsa. Muat ulang halaman ini.'); return null; }
      if (j.state) st = j.state;
      if (!r.ok || j.ok === false) say(j.message || 'Gagal (kode ' + r.status + ').'); else say('');
      return j;
    } catch (e) { say('Koneksi terputus. Coba lagi.'); return null; }
    finally { busy = false; render(); }
  }

  async function act(url, id, okMsg) {
    const j = await post(url + '/' + id);
    if (j && j.ok) say(okMsg, true);
  }

  /* x = {n, id, void, claimed}. Tiga keadaan: belum diambil, sudah diambil, batal. */
  function row(x) {
    const d = document.createElement('div');
    const b = document.createElement('b'); b.textContent = x.n;
    const acts = document.createElement('div'); acts.className = 'acts';
    const btn = (text, cls, fn) => {
      const m = document.createElement('button'); m.type = 'button'; m.className = 'mini ' + cls; m.textContent = text;
      m.disabled = busy; m.onclick = fn; acts.appendChild(m);
    };
    const tag = (text, cls) => { const t = document.createElement('span'); t.className = 'tag ' + cls; t.textContent = text; acts.appendChild(t); };

    if (x.void) {
      d.className = 'row void'; tag('Batal', 'cancel');
    } else if (x.claimed) {
      d.className = 'row claimed'; tag('Sudah diambil', 'done');
      btn('Urungkan', 'undo', () => {
        if (!confirm('Urungkan penanda "Sudah diambil" untuk nomor ' + x.n + '?')) return;
        act(B.unclaim, x.id, 'Nomor ' + x.n + ' kembali ke "belum diambil".');
      });
    } else {
      d.className = 'row';
      btn('Sudah diambil', 'take', () => act(B.claim, x.id, 'Nomor ' + x.n + ' ditandai sudah diambil.'));
      btn('Batal', 'cancel', () => {
        if (!confirm('Batalkan nomor ' + x.n + '?\nNomor ini dicoret dan tidak akan keluar lagi. Hadiahnya bisa diundi ulang.')) return;
        act(B.void, x.id, 'Nomor ' + x.n + ' dibatalkan. Hadiah kembali ke undian.');
      });
    }
    d.append(b, acts);
    return d;
  }

  function render() {
    if (!st) return;
    document.querySelectorAll('#seg button').forEach(b => {
      b.classList.toggle('on', b.dataset.s === st.session);
      b.disabled = busy || st.phase === 'rolling';
    });
    $('left').textContent = st.remaining; $('of').textContent = 'dari ' + st.total; $('per').textContent = st.per_click;
    $('barInfo').textContent = st.session_name + ': sisa ' + st.remaining + ' dari ' + st.total + ', ' + st.per_click + ' nomor per putaran';

    const rolling = st.phase === 'rolling';
    const locked = Date.now() < lockUntil;
    if (rolling) { go.textContent = 'STOP'; go.className = 'go stop'; go.disabled = busy || locked; }
    else if (st.remaining <= 0) { go.textContent = 'Hadiah habis'; go.className = 'go'; go.disabled = true; }
    else if (st.pool_left <= 0) { go.textContent = 'Nomor habis'; go.className = 'go'; go.disabled = true; }
    else { go.textContent = 'PLAY'; go.className = 'go'; go.disabled = busy; }

    const last = $('last'); last.innerHTML = '';
    if (st.last_round) st.last_round.numbers.forEach(x => last.appendChild(row(x)));
    else last.innerHTML = '<span class="none">Belum ada.</span>';

    const h = st.history[st.session];
    $('listTitle').textContent = 'Pemenang ' + h.name + ' (' + h.won + ' dari ' + h.total + ')';
    $('listSub').textContent = 'Sudah diambil ' + h.claimed + ', belum diambil ' + (h.won - h.claimed) + '.';
    document.querySelectorAll('#filter button').forEach(b => b.classList.toggle('on', b.dataset.f === filter));
    const list = $('list'); list.innerHTML = '';
    const shown = h.numbers.filter(x => filter === 'all' || (filter === 'claimed' ? x.claimed : !x.claimed));
    if (shown.length) shown.forEach(x => list.appendChild(row({ n: x.n, id: x.id, void: false, claimed: x.claimed })));
    else list.innerHTML = '<span class="none">' + (h.numbers.length ? 'Tidak ada nomor di filter ini.' : 'Belum ada.') + '</span>';
  }

  go.addEventListener('click', async () => {
    if (!st || busy) return;
    if (st.phase === 'rolling') { await post(B.stop); return; }
    const j = await post(B.play);
    if (j && j.ok) {
      lockUntil = Date.now() + 1500;                 // cegah STOP tidak sengaja
      clearTimeout(unlockTimer); unlockTimer = setTimeout(render, 1550);
      render();
    }
  });
  document.querySelectorAll('#filter button').forEach(b => b.addEventListener('click', () => { filter = b.dataset.f; render(); }));
  document.querySelectorAll('#seg button').forEach(b => b.addEventListener('click', async () => {
    if (b.dataset.s === st.session) return;
    await post(B.session, { session: b.dataset.s });
  }));

  async function poll() {
    if (!busy) {
      try { const r = await fetch(B.state + '?_=' + Date.now(), { cache: 'no-store' }); if (r.ok) { st = await r.json(); render(); } } catch (e) {}
    }
    setTimeout(poll, 1500);
  }
  poll();

  /* ---------- Layar penuh ---------- */
  const fsBtn = $('fs'), root = document.documentElement;
  const reqFs = root.requestFullscreen || root.webkitRequestFullscreen;
  const exitFs = document.exitFullscreen || document.webkitExitFullscreen;
  const inFs = () => !!(document.fullscreenElement || document.webkitFullscreenElement);
  const mm = q => !!(window.matchMedia && matchMedia(q).matches);
  const installed = mm('(display-mode: fullscreen)') || mm('(display-mode: standalone)') || navigator.standalone === true;
  if (reqFs && !installed) {                       // sudah dipasang sebagai aplikasi / tidak didukung: tombol disembunyikan
    fsBtn.hidden = false;
    fsBtn.addEventListener('click', () => {
      if (inFs()) { exitFs.call(document); return; }
      const p = reqFs.call(root); if (p && p.catch) p.catch(() => {});
    });
    ['fullscreenchange', 'webkitfullscreenchange'].forEach(ev =>
      document.addEventListener(ev, () => { fsBtn.textContent = inFs() ? 'Keluar layar penuh' : 'Layar penuh'; }));
  }

  /* ---------- Service worker (agar bisa dipasang ke layar utama) ---------- */
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('{{ route('draw.sw', [], false) }}', { scope: '/gereja/draw/' }).catch(() => {});
  }
})();
</script>
</body>
</html>