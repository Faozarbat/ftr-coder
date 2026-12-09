<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">
<title>@yield('title', config('qrnatal.title'))</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,800&display=swap" rel="stylesheet">
<style>
:root{
  --pine:#0d3b2c; --pine-2:#176247; --berry:#b0202b; --berry-2:#8a1520;
  --gold:#e3b04b; --snow:#f3f7f5; --card:#ffffff; --ink:#17261f; --muted:#62736a; --line:#dbe6e0;
  --r:14px;
}
*{box-sizing:border-box}
html{-webkit-text-size-adjust:100%}
body{margin:0;background:var(--snow);color:var(--ink);font:16px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
a{color:var(--pine-2)}
.noscroll{overflow:hidden}

/* ---------- Hero ---------- */
.hero{position:relative;background:var(--pine);color:#fff;text-align:center;padding:46px 20px 34px;overflow:hidden;
  background-image:
    radial-gradient(circle,rgba(255,255,255,.55) 1.4px,transparent 2px),
    radial-gradient(circle,rgba(255,255,255,.32) 1.2px,transparent 2px),
    linear-gradient(180deg,#0d3b2c,#0a2f23);
  background-size:97px 97px,151px 151px,100% 100%;background-position:0 0,41px 63px,0 0}
.lights{position:absolute;top:0;left:0;right:0;height:26px;display:flex;justify-content:space-around;pointer-events:none}
.lights::before{content:"";position:absolute;top:6px;left:-5%;right:-5%;height:12px;border-bottom:2px solid #0006;border-radius:0 0 50% 50%/0 0 100% 100%}
.lights i{position:relative;top:10px;width:11px;height:15px;border-radius:50% 50% 50% 50%/40% 40% 60% 60%;background:var(--c);box-shadow:0 0 10px 2px var(--c);animation:glow 2.6s ease-in-out infinite;animation-delay:var(--d)}
@keyframes glow{0%,100%{opacity:1}50%{opacity:.45}}
@media (prefers-reduced-motion:reduce){.lights i{animation:none}}
.hero h1{margin:6px auto 8px;max-width:20ch;font:800 clamp(25px,6.6vw,38px)/1.15 "Fraunces",Georgia,serif;text-wrap:balance}
.hero .sub{margin:0;color:var(--gold);font-weight:600;font-size:17px}

/* ---------- Layout ---------- */
.wrap{max-width:720px;margin:0 auto;padding:20px 16px 48px}
.wrap.wide{max-width:1100px}
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:18px;margin:0 0 16px}
.card h2{margin:0 0 8px;font:700 20px/1.25 "Fraunces",Georgia,serif}
.muted{color:var(--muted)} .small{font-size:14px}
.back{display:inline-block;margin-bottom:6px;text-decoration:none;font-weight:600}
footer{text-align:center;color:var(--muted);font-size:13px;padding:0 16px 28px}

/* ---------- Tombol & form ---------- */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:12px;padding:13px 18px;
  font:700 16px/1 system-ui,sans-serif;color:#fff;background:var(--pine-2);text-decoration:none;cursor:pointer}
.btn.red{background:var(--berry)} .btn.red:active{background:var(--berry-2)}
.btn.ghost{background:transparent;color:var(--pine-2);border:2px solid var(--line)}
.btn.block{display:flex;width:100%}
.btn.sm{padding:9px 12px;font-size:14px;border-radius:10px}
.btn:focus-visible,input:focus-visible,a:focus-visible,button:focus-visible{outline:3px solid var(--gold);outline-offset:2px}
label{display:block;font-weight:600;margin:12px 0 6px}
input[type=text],input[type=password],input[type=search]{width:100%;padding:13px 14px;font:inherit;border:2px solid var(--line);border-radius:12px;background:#fff}
input:focus{border-color:var(--pine-2);outline:none}
form .btn{margin-top:14px}
.err{color:var(--berry);font-weight:600;margin-top:6px}
.flash{padding:12px 14px;border-radius:12px;margin:0 0 16px;background:#e3f3ea;border:1px solid #b9dcc7;color:#0f4a32;font-weight:600}

/* ---------- Beranda ---------- */
.choice{display:grid;gap:14px;margin:4px 0 20px}
.tile{display:block;text-decoration:none;color:#fff;border-radius:18px;padding:24px 22px}
.tile.red{background:var(--berry)} .tile.green{background:var(--pine-2)}
.tile b{display:block;font:800 23px/1.2 "Fraunces",Georgia,serif;margin:6px 0 4px}
.tile small{font-size:15px;opacity:.9}
.tile .ico{font-size:34px}
.hello{margin:0 0 14px;color:var(--muted)}
.rules ul{margin:6px 0 0;padding-left:20px}
.rules li{margin:7px 0}

/* ---------- Upload ---------- */
.who{margin-bottom:10px}
.chips{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
.chip{background:var(--snow);border:1px solid var(--line);border-radius:999px;padding:6px 12px;font-size:14px}
.hint{font-size:14px;color:var(--muted);margin:10px 0 0}
.queue{list-style:none;margin:14px 0 0;padding:0;display:grid;gap:10px}
.queue li{display:flex;gap:12px;align-items:center;border:1px solid var(--line);border-radius:12px;padding:10px}
.queue li.good{border-color:#a9d6bb;background:#f2faf5}
.queue li.bad{border-color:#e7b4b8;background:#fdf3f3}
.qthumb{width:52px;height:52px;border-radius:10px;background:var(--snow);display:grid;place-items:center;overflow:hidden;flex:none;font-size:22px}
.qthumb img{width:100%;height:100%;object-fit:cover}
.qbody{min-width:0;flex:1}
.qname{font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.qmsg{font-size:14px;color:var(--muted)}
.queue li.bad .qmsg{color:var(--berry);font-weight:600}
.bar{height:6px;background:var(--line);border-radius:6px;margin-top:6px;overflow:hidden}
.bar i{display:block;height:100%;width:0;background:var(--pine-2);transition:width .15s}
.warn{border-color:#ecd49b;background:#fff9ea}
.warn.urgent{border-color:var(--berry);background:#fff1f1}

/* ---------- Galeri ---------- */
.head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:6px}
.head h2{margin:0;font:800 24px/1.2 "Fraunces",Georgia,serif}
.tabs{display:flex;gap:6px}
.tabs a{padding:7px 14px;border-radius:999px;border:1px solid var(--line);background:#fff;text-decoration:none;font-weight:600;font-size:14px;color:var(--ink)}
.tabs a.on{background:var(--pine-2);color:#fff;border-color:var(--pine-2)}
.grid{display:grid;grid-template-columns:repeat(2,1fr);gap:8px;margin-top:12px}
@media(min-width:560px){.grid{grid-template-columns:repeat(3,1fr)}}
@media(min-width:900px){.grid{grid-template-columns:repeat(5,1fr)}}
.cell{position:relative;display:block;padding:0;border:0;border-radius:12px;overflow:hidden;aspect-ratio:1;background:#dfe9e4;cursor:pointer}
.cell img{width:100%;height:100%;object-fit:cover;display:block}
.cell .vid{position:absolute;inset:0;display:grid;place-items:center;font-size:38px;color:#fff;background:linear-gradient(135deg,var(--pine-2),var(--pine))}
.cell .by{position:absolute;left:0;right:0;bottom:0;padding:18px 8px 6px;color:#fff;font-size:12.5px;text-align:left;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;background:linear-gradient(transparent,rgba(0,0,0,.65))}
.pager{display:flex;justify-content:space-between;margin-top:18px}
.empty{text-align:center;color:var(--muted);padding:34px 18px}

.group{margin-top:26px}
.group h3{margin:0;font:700 19px/1.25 "Fraunces",Georgia,serif}
.group .gsub{margin:0 0 2px;color:var(--muted);font-size:14px}
.group .btn{margin-top:10px}
.find{display:flex;gap:8px;margin:12px 0 0}
.find input{flex:1}
.find .btn{margin:0}
.filters{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:10px}
.tag{display:inline-flex;gap:8px;align-items:center;background:#fff;border:1px solid var(--line);border-radius:999px;padding:6px 12px;font-size:14px}
.sort{font-size:14px;margin-left:auto}

/* ---------- Lightbox ---------- */
.lb{position:fixed;inset:0;z-index:50;background:rgba(6,18,13,.96);display:flex;flex-direction:column}
.lb[hidden]{display:none}
.lb-top{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 14px;color:#fff;font-size:15px}
.lb-stage{flex:1;min-height:0;display:flex;align-items:center;justify-content:center;padding:0 8px}
.lb-stage img,.lb-stage video{max-width:100%;max-height:100%;object-fit:contain;border-radius:6px}
.lb-bot{display:flex;gap:10px;justify-content:center;padding:14px;flex-wrap:wrap}
.nav{position:absolute;top:50%;transform:translateY(-50%);width:44px;height:64px;border:0;background:#ffffff22;color:#fff;font-size:28px;cursor:pointer;border-radius:10px}
.nav.l{left:6px}.nav.r{right:6px}
.x{border:0;background:#ffffff22;color:#fff;width:40px;height:40px;border-radius:50%;font-size:18px;cursor:pointer}

/* ---------- Admin ---------- */
.stats{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-bottom:16px}
@media(min-width:700px){.stats{grid-template-columns:repeat(4,1fr)}}
.stat{background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px 14px}
.stat b{display:block;font:800 24px/1.1 "Fraunces",Georgia,serif}
.stat span{font-size:13px;color:var(--muted)}
.tools{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:12px}
.tools form{display:flex;gap:8px;margin:0;flex:1;min-width:220px}
.tools form .btn{margin:0}
.acell{position:relative;background:#fff;border:1px solid var(--line);border-radius:12px;overflow:hidden}
.acell .pic{display:block;aspect-ratio:1;background:#dfe9e4;position:relative}
.acell .pic img{width:100%;height:100%;object-fit:cover;display:block}
.acell .pic .vid{position:absolute;inset:0;display:grid;place-items:center;font-size:36px;color:#fff;background:linear-gradient(135deg,var(--pine-2),var(--pine))}
.acell .meta{padding:8px 10px;font-size:13px;line-height:1.4}
.acell .meta b{display:block;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.acell .pick{position:absolute;top:8px;left:8px;width:24px;height:24px;accent-color:var(--berry);z-index:2}
.acell .del{margin:0 10px 10px;width:calc(100% - 20px)}
.ok-line{color:var(--pine-2);font-weight:600}
</style>
</head>
<body>
<header class="hero">
  <div class="lights" aria-hidden="true">
    @foreach([['#e8404a','0s'],['#f2c14e','.4s'],['#3fbf7f','.9s'],['#ffffff','1.3s'],['#e8404a','1.8s'],['#f2c14e','.2s'],['#3fbf7f','.7s'],['#ffffff','1.1s'],['#e8404a','1.6s'],['#f2c14e','.5s'],['#3fbf7f','1s'],['#ffffff','.3s']] as $l)
      <i style="--c:{{ $l[0] }};--d:{{ $l[1] }}"></i>
    @endforeach
  </div>
  <h1>{{ config('qrnatal.title') }}</h1>
  <p class="sub">{{ config('qrnatal.subtitle') }}</p>
</header>

<main class="wrap @yield('wrapclass')">
  @if(session('ok'))<div class="flash">{{ session('ok') }}</div>@endif
  @yield('content')
</main>

<footer>Dokumentasi Natal GTDI Anugerah Pancur 2026</footer>
@stack('scripts')
</body>
</html>
