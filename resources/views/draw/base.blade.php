<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">
<title>@yield('title', 'Lucky Draw')</title>
<style>
:root{--pine:#0d3b2c;--pine-2:#176247;--berry:#b0202b;--berry-2:#8a1520;--gold:#e3b04b;--snow:#f3f7f5;--ink:#17261f;--muted:#62736a;--line:#dbe6e0}
*{box-sizing:border-box}
body{margin:0;background:var(--snow);color:var(--ink);font:16px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
header.bar{background:var(--pine);color:#fff;padding:14px 18px;padding-top:calc(14px + env(safe-area-inset-top));display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
header.bar h1{margin:0;font-size:20px}
header.bar nav{display:flex;gap:14px;align-items:center;flex-wrap:wrap}
header.bar a{color:#ffe9b0;text-decoration:none;font-weight:600}
header.bar form{margin:0}
.wrap{max-width:980px;margin:0 auto;padding:18px 16px 50px}
.card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:18px;margin:0 0 16px}
.card h2{margin:0 0 10px;font-size:19px}
.muted{color:var(--muted)} .small{font-size:14px}
.btn{display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:12px;padding:12px 18px;font:700 16px/1 system-ui,sans-serif;color:#fff;background:var(--pine-2);cursor:pointer;text-decoration:none}
.btn.red{background:var(--berry)} .btn.ghost{background:#fff;color:var(--pine-2);border:2px solid var(--line)}
.btn.sm{padding:9px 12px;font-size:14px;border-radius:10px}
.btn:focus-visible,input:focus-visible,select:focus-visible{outline:3px solid var(--gold);outline-offset:2px}
label{display:block;font-weight:600;margin:12px 0 6px}
input[type=text],input[type=password],input[type=number]{width:100%;padding:12px 14px;font:inherit;border:2px solid var(--line);border-radius:12px;background:#fff}
.grid2{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))}
.err{color:var(--berry);font-weight:600;margin-top:6px}
.flash{padding:12px 14px;border-radius:12px;margin:0 0 16px;background:#e3f3ea;border:1px solid #b9dcc7;color:#0f4a32;font-weight:600}
table{width:100%;border-collapse:collapse;font-size:15px}
th,td{text-align:left;padding:8px 10px;border-bottom:1px solid var(--line)}
th{color:var(--muted);font-weight:600}
td.num{font:800 17px/1 "Arial Black",system-ui,sans-serif}
.tag{display:inline-block;padding:2px 10px;border-radius:999px;font-size:13px;font-weight:700;background:#e3f3ea;color:#0f4a32}
.tag.void{background:#fdeaea;color:var(--berry)}
.row-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
tr[hidden]{display:none}

/* ---------- Tampilan HP ---------- */
@media (max-width:640px){
  header.bar{padding:12px 14px;padding-top:calc(12px + env(safe-area-inset-top))}
  header.bar h1{font-size:18px;width:100%}
  header.bar nav{width:100%;justify-content:space-between;gap:8px}
  .wrap{padding:12px 10px calc(36px + env(safe-area-inset-bottom))}
  .card{padding:14px;border-radius:12px}
  .card h2{font-size:18px}
  .btn{min-height:46px}
  .btn.sm{min-height:44px}
  .grid2{grid-template-columns:1fr}
  .row-actions{gap:8px}
  .row-actions > .btn, .row-actions > form{flex:1 1 100%}
  .row-actions > form .btn{width:100%}
  #flt{display:grid;grid-template-columns:1fr 1fr}
  #flt .btn{width:100%}

  /* Tabel jadi kartu */
  table.stack, table.stack tbody, table.stack tr, table.stack td{display:block;width:100%}
  table.stack thead{display:none}
  table.stack tr{border:1px solid var(--line);border-radius:10px;padding:8px 12px;margin:0 0 10px;background:#fff}
  table.stack tr[hidden]{display:none}
  table.stack td{display:flex;justify-content:space-between;align-items:center;gap:12px;border:0;padding:4px 0;text-align:right}
  table.stack td::before{content:attr(data-label);color:var(--muted);font-weight:600;text-align:left;flex:none}
  .card > form > .btn{width:100%}

  /* Rekap pengambilan: nama sesi di atas, 4 angka dalam grid 2 kolom */
  table.sum tr{display:grid;grid-template-columns:1fr 1fr;gap:2px 18px}
  table.sum td:first-child{grid-column:1 / -1;font-size:17px;padding-bottom:4px}
  table.sum td:first-child::before{display:none}

  /* Riwayat: nomor besar + status di satu baris, sisanya keterangan kecil */
  table.hist tr{display:flex;flex-wrap:wrap;align-items:center;gap:0 10px}
  table.hist td{width:auto}
  table.hist td.num{order:1;flex:1 1 40%;justify-content:flex-start;font-size:26px;padding:2px 0}
  table.hist td.st{order:2;flex:0 0 auto;padding:2px 0}
  table.hist td.num::before, table.hist td.st::before{display:none}
  table.hist td.meta{order:3;flex:1 1 100%;font-size:13px;padding:1px 0}
}
</style>
</head>
<body>
@yield('content')
@stack('scripts')
</body>
</html>