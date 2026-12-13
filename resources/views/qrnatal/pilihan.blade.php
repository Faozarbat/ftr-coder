@extends('qrnatal.layout')
@section('title', 'Pilihan saya - ' . config('qrnatal.title'))
@section('wrapclass', 'wide')

@section('content')
  @include('qrnatal._picks-style')

  <a class="back" href="{{ route('qrnatal.gallery') }}">← Kembali ke galeri</a>

  <div class="head"><h2>Pilihan saya (<span id="pCount">0</span>)</h2></div>

  @if($errors->any())
    <div class="card warn urgent">
      @foreach($errors->all() as $e)<div class="err" style="margin:0">{{ $e }}</div>@endforeach
    </div>
  @endif

  <div id="pRoot"
       data-load="{{ route('qrnatal.picks.data') }}"
       data-zip="{{ route('qrnatal.picks.zip') }}"
       data-zip-files="{{ $zipMaxFiles }}"
       data-zip-mb="{{ $zipMaxMb }}"></div>

  <p id="pSummary" class="muted small" style="margin:0">Memuat…</p>
  <div id="pWarn" class="card warn" style="margin-top:12px" hidden></div>
  <p id="pNote" class="small" style="margin:8px 0 0;color:var(--berry);font-weight:600" hidden></p>

  <div id="pActions" hidden>
    <div class="pbar" id="pZips"></div>
    <div class="pbar">
      <button id="pSingle" class="btn ghost sm" type="button">📥 Simpan satu per satu</button>
      <a class="btn ghost sm" href="{{ route('qrnatal.gallery') }}">＋ Tambah lagi</a>
      <button id="pClear" class="btn ghost sm" type="button">Kosongkan semua</button>
    </div>
    <p class="hint" style="margin:0">ZIP praktis di laptop. Di HP, "Simpan satu per satu" lebih mudah karena tiap file diunduh sendiri. Kalau browser menanyakan izin unduhan berganda, pilih Izinkan.</p>
    <p id="pStatus" class="ok-line" style="margin:8px 0 0" hidden></p>
  </div>

  <div id="pGrid" class="grid"></div>

  <div id="pEmpty" class="card empty" style="margin-top:14px" hidden>
    Belum ada yang dipilih.<br>Di galeri, ketuk tanda ＋ di pojok foto atau video yang mau kamu unduh.
    <br><br><a class="btn red" href="{{ route('qrnatal.gallery') }}">Buka galeri</a>
  </div>
@endsection

@push('scripts')
@include('qrnatal._picks-store')
<script>
(function () {
  const Q = window.QNPicks;
  const root = document.getElementById('pRoot');
  const csrf = document.querySelector('meta[name=csrf-token]').content;
  const $ = id => document.getElementById(id);
  const MAXF = +root.dataset.zipFiles, MAXB = +root.dataset.zipMb * 1048576;
  const SOON = 48 * 3600 * 1000;
  let items = [];

  const fmt = b => b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB';
  const left = it => new Date(it.expires_at).getTime() - Date.now();
  function leftLabel(ms) {
    const h = Math.ceil(ms / 3600000);
    return h < 1 ? 'kurang dari 1 jam' : (h < 48 ? h + ' jam' : Math.ceil(h / 24) + ' hari');
  }
  function note(msg) { const n = $('pNote'); n.textContent = msg; n.hidden = !msg; }

  async function load() {
    const ids = Q.all();
    if (!ids.length) { items = []; render(); return; }
    $('pSummary').textContent = 'Memuat…';
    try {
      const r = await fetch(root.dataset.load, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({ ids })
      });
      if (!r.ok) throw new Error(r.status);
      const j = await r.json();
      items = j.items || [];
      if (j.missing && j.missing.length) {
        note(j.missing.length + ' file sudah tidak tersedia (dihapus atau kedaluwarsa) dan dibuang dari pilihanmu.');
        Q.remove(j.missing);
      }
    } catch (e) { $('pSummary').textContent = 'Gagal memuat pilihan. Muat ulang halaman ini.'; return; }
    render();
  }

  function pack() {
    const parts = [], big = []; let cur = { ids: [], size: 0 };
    items.forEach(it => {
      if (it.size > MAXB) { big.push(it); return; }
      if (cur.ids.length >= MAXF || cur.size + it.size > MAXB) { parts.push(cur); cur = { ids: [], size: 0 }; }
      cur.ids.push(it.id); cur.size += it.size;
    });
    if (cur.ids.length) parts.push(cur);
    return { parts, big };
  }

  function zipForm(part, label) {
    const f = document.createElement('form'); f.method = 'post'; f.action = root.dataset.zip;
    const t = document.createElement('input'); t.type = 'hidden'; t.name = '_token'; t.value = csrf; f.appendChild(t);
    part.ids.forEach(id => { const i = document.createElement('input'); i.type = 'hidden'; i.name = 'ids[]'; i.value = id; f.appendChild(i); });
    const b = document.createElement('button'); b.type = 'submit'; b.className = 'btn sm'; b.textContent = label;
    f.appendChild(b); return f;
  }

  function cell(it) {
    const d = document.createElement('div'); d.className = 'acell';
    const a = document.createElement('a'); a.className = 'pic'; a.href = it.url; a.target = '_blank'; a.rel = 'noopener';
    if (it.type === 'photo') { const im = new Image(); im.loading = 'lazy'; im.alt = ''; im.src = it.thumb; a.appendChild(im); }
    else { const s = document.createElement('span'); s.className = 'vid'; s.textContent = '▶'; a.appendChild(s); }
    const m = document.createElement('div'); m.className = 'meta';
    const b = document.createElement('b'); b.textContent = it.name;
    m.append(b, document.createTextNode(it.time + ' · ' + it.size_label));
    const ms = left(it);
    if (ms < SOON) {
      const w = document.createElement('div'); w.style.cssText = 'color:var(--berry);font-weight:600';
      w.textContent = '⏳ dihapus ' + leftLabel(ms) + ' lagi'; m.appendChild(w);
    }
    const x = document.createElement('button'); x.type = 'button'; x.className = 'btn ghost sm del'; x.textContent = 'Hapus dari pilihan';
    x.addEventListener('click', () => Q.remove(it.id));
    d.append(a, m, x); return d;
  }

  function render() {
    const n = items.length;
    $('pCount').textContent = n;
    $('pEmpty').hidden = n > 0; $('pActions').hidden = n === 0;
    const grid = $('pGrid'); grid.innerHTML = '';
    $('pZips').innerHTML = '';
    if (!n) { $('pSummary').textContent = ''; $('pWarn').hidden = true; return; }

    const total = items.reduce((s, i) => s + i.size, 0), photos = items.filter(i => i.type === 'photo').length;
    $('pSummary').textContent = n + ' file · ' + fmt(total) + ' (' + photos + ' foto, ' + (n - photos) + ' video)';

    const soon = items.filter(i => left(i) < SOON).length;
    $('pWarn').hidden = !soon;
    if (soon) $('pWarn').textContent = '⏳ ' + soon + ' file akan dihapus otomatis dalam kurang dari 2 hari. Unduh secepatnya.';

    const { parts, big } = pack();
    parts.forEach((p, i) => {
      const label = '⬇ Unduh ZIP' + (parts.length > 1 ? ' ' + (i + 1) + ' dari ' + parts.length : '') + ' (' + p.ids.length + ' file, ' + fmt(p.size) + ')';
      $('pZips').appendChild(zipForm(p, label));
    });
    if (big.length) {
      const s = document.createElement('span'); s.className = 'small muted';
      s.textContent = big.length + ' file terlalu besar untuk ZIP. Unduh lewat "Simpan satu per satu".';
      $('pZips').appendChild(s);
    }
    items.forEach(it => grid.appendChild(cell(it)));
  }

  $('pClear').addEventListener('click', () => {
    if (confirm('Kosongkan semua pilihan? Filenya sendiri tidak dihapus dari galeri.')) Q.clear();
  });

  $('pSingle').addEventListener('click', async () => {
    const btn = $('pSingle'), st = $('pStatus'), list = items.slice();
    btn.disabled = true; st.hidden = false;
    for (let i = 0; i < list.length; i++) {
      st.textContent = 'Mengunduh ' + (i + 1) + ' dari ' + list.length + '…';
      const a = document.createElement('a'); a.href = list[i].download; a.download = '';
      document.body.appendChild(a); a.click(); a.remove();
      await new Promise(r => setTimeout(r, 1000));
    }
    st.textContent = 'Selesai memicu ' + list.length + ' unduhan. Cek folder Unduhan di perangkatmu.';
    btn.disabled = false;
  });

  Q.onChange(() => {
    const ids = Q.all(), have = new Set(items.map(i => i.id));
    if (ids.some(id => !have.has(id))) load();
    else { items = items.filter(i => ids.includes(i.id)); render(); }
  });

  load();
})();
</script>
@endpush
