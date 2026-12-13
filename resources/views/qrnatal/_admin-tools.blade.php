@php
  $adminNames = \App\Models\QrNatalUpload::query()->select('uploader_name')->distinct()->orderBy('uploader_name')->pluck('uploader_name');
  $adminRetention = \App\Models\QrNatalSetting::retentionDays();
@endphp

@if($errors->any())
  <div class="card warn urgent">
    @foreach($errors->all() as $e)<div class="err" style="margin:0">{{ $e }}</div>@endforeach
  </div>
@endif

{{-- ===== Upload admin ===== --}}
<div class="card" id="aup" data-url="{{ route('qrnatal.admin.upload') }}">
  <h2>Upload admin (tanpa batas)</h2>
  <p class="muted small" style="margin:0">Untuk hasil dokumentasi kamera. Tidak ada batas jumlah foto atau video. Isi nama, lalu pilih file sebanyak-banyaknya. Dikirim 3 file sekaligus.</p>

  <label for="aname">Nama pengunggah</label>
  <input id="aname" type="text" maxlength="60" list="anames" placeholder="Contoh: Fujifilm" autocomplete="off">
  <datalist id="anames">
    @foreach($adminNames as $n)<option value="{{ $n }}">@endforeach
  </datalist>
  <div class="chips" style="margin:8px 0 0">
    <button type="button" class="chip" data-name="Fujifilm" style="cursor:pointer;font:inherit">Fujifilm</button>
    <button type="button" class="chip" data-name="Canon" style="cursor:pointer;font:inherit">Canon</button>
  </div>

  <label class="btn red block" for="afile" style="margin:14px 0 0;cursor:pointer">＋ Pilih banyak foto atau video</label>
  <input id="afile" type="file" multiple hidden
         accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm">
  <p class="hint">Foto sampai 200 MB, video sampai 2 GB per file. Format: JPG, PNG, WebP, MP4, MOV, WebM. RAW dan HEIC belum didukung.</p>

  <div class="chips">
    <span class="chip">✔ Terkirim: <b id="aOk">0</b></span>
    <span class="chip">⏳ Menunggu: <b id="aWait">0</b></span>
    <span class="chip">✖ Gagal: <b id="aBad">0</b></span>
  </div>
  <button id="aRetry" class="btn ghost sm" type="button" hidden>🔁 Ulangi yang gagal</button>
  <ul id="aq" class="queue"></ul>
  <div id="aDone" class="ok-line" hidden style="margin-top:12px">Selesai. <a href="{{ route('qrnatal.admin.index') }}">Muat ulang panel</a></div>
</div>

{{-- ===== Masa simpan ===== --}}
<div class="card">
  <h2>Masa simpan file</h2>
  <p class="muted small" style="margin:0">Sekarang: <b>{{ $adminRetention }} hari</b> sejak diunggah. Perubahan hanya berlaku untuk file yang diunggah sesudahnya. File yang sudah ada tetap memakai masa simpan lamanya.</p>
  <form method="post" action="{{ route('qrnatal.admin.settings') }}">
    @csrf
    <label for="rd">Masa simpan file baru (hari)</label>
    <input id="rd" name="retention_days" type="number" min="1" max="365" required value="{{ old('retention_days', $adminRetention) }}" style="width:120px;padding:12px;border:2px solid var(--line);border-radius:12px;font:inherit">
    <button class="btn sm" type="submit">Simpan</button>
  </form>
</div>

{{-- ===== Hapus massal ===== --}}
<div class="card warn">
  <h2>Hapus massal</h2>
  <p class="muted small" style="margin:0">Kosongkan nama dan jenis untuk menghapus SEMUA file. Tindakan ini tidak bisa dibatalkan. Unduh ZIP dulu kalau perlu.</p>
  <form id="purgeForm" method="post" action="{{ route('qrnatal.admin.purge') }}" data-count-url="{{ route('qrnatal.admin.count') }}">
    @csrf
    <label for="pn">Nama pengunggah</label>
    <select id="pn" name="nama" style="width:100%;padding:12px;border:2px solid var(--line);border-radius:12px;font:inherit;background:#fff">
      <option value="">Semua nama</option>
      @foreach($adminNames as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach
    </select>
    <label for="pt">Jenis</label>
    <select id="pt" name="type" style="width:100%;padding:12px;border:2px solid var(--line);border-radius:12px;font:inherit;background:#fff">
      <option value="">Foto dan video</option>
      <option value="photo">Foto saja</option>
      <option value="video">Video saja</option>
    </select>
    <p id="purgeCount" class="small" style="margin:10px 0 0;font-weight:600"></p>
    <label for="pk">Ketik <b>HAPUS</b> untuk konfirmasi</label>
    <input id="pk" name="konfirmasi" type="text" autocomplete="off" placeholder="HAPUS">
    <button class="btn red block" type="submit">🗑 Hapus sekarang</button>
  </form>
</div>

@push('scripts')
<script>
(function () {
  /* ---------- Upload admin ---------- */
  const root = document.getElementById('aup'); if (!root) return;
  const csrf = document.querySelector('meta[name=csrf-token]').content;
  const nameEl = document.getElementById('aname'), fileEl = document.getElementById('afile'),
        list = document.getElementById('aq'), okEl = document.getElementById('aOk'),
        waitEl = document.getElementById('aWait'), badEl = document.getElementById('aBad'),
        retry = document.getElementById('aRetry'), done = document.getElementById('aDone');
  const OKEXT = ['jpg', 'jpeg', 'png', 'webp', 'mp4', 'mov', 'webm'];
  const PAR = 3;
  let ok = 0, active = 0; const pending = [], failed = [];

  const fmt = b => b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB';
  const isVideo = f => /\.(mp4|mov|webm)$/i.test(f.name);

  root.querySelectorAll('[data-name]').forEach(b => b.addEventListener('click', () => { nameEl.value = b.dataset.name; }));

  function paint() {
    okEl.textContent = ok; waitEl.textContent = pending.length + active; badEl.textContent = failed.length;
    retry.hidden = !(failed.length && !active && !pending.length);
    done.hidden = !(ok && !active && !pending.length);
  }
  function row(f, name) {
    const li = document.createElement('li');
    const th = document.createElement('div'); th.className = 'qthumb'; th.textContent = isVideo(f) ? '🎬' : '📷';
    const body = document.createElement('div'); body.className = 'qbody';
    const n = document.createElement('div'); n.className = 'qname'; n.textContent = name + ' · ' + f.name + ' · ' + fmt(f.size);
    const m = document.createElement('div'); m.className = 'qmsg'; m.textContent = 'Menunggu…';
    const bar = document.createElement('div'); bar.className = 'bar';
    const fill = document.createElement('i'); bar.appendChild(fill);
    body.append(n, m, bar); li.append(th, body); list.prepend(li);
    return { li, m, fill, bar };
  }
  function bad(j, msg) { j.r.m.textContent = '✖ ' + msg; j.r.li.classList.add('bad'); j.r.bar.hidden = true; }

  fileEl.addEventListener('change', () => {
    const name = nameEl.value.trim().replace(/\s+/g, ' ');
    const files = [...fileEl.files]; fileEl.value = '';
    if (name.length < 2) { alert('Isi nama pengunggah dulu (misalnya Fujifilm atau Canon).'); nameEl.focus(); return; }
    files.forEach(f => {
      const j = { f, name, r: row(f, name) };
      const ext = (f.name.split('.').pop() || '').toLowerCase();
      if (!OKEXT.includes(ext)) { bad(j, 'Format tidak didukung. Pakai JPG, PNG, WebP, MP4, MOV, atau WebM.'); failed.push(j); j.skip = true; return; }
      pending.push(j);
    });
    pump();
  });

  retry.addEventListener('click', () => {
    failed.splice(0).forEach(j => {
      if (j.skip) { failed.push(j); return; }
      j.r.li.classList.remove('bad'); j.r.bar.hidden = false; j.r.fill.style.width = '0'; j.r.m.textContent = 'Menunggu…';
      pending.push(j);
    });
    pump();
  });

  function pump() {
    while (active < PAR && pending.length) {
      const j = pending.shift(); active++;
      send(j).then(() => { active--; pump(); });
    }
    paint();
  }

  function send(j) {
    return new Promise(resolve => {
      j.r.m.textContent = 'Mengunggah…';
      const x = new XMLHttpRequest();
      x.open('POST', root.dataset.url);
      x.setRequestHeader('X-CSRF-TOKEN', csrf);
      x.setRequestHeader('Accept', 'application/json');
      x.upload.onprogress = e => { if (e.lengthComputable) j.r.fill.style.width = (e.loaded / e.total * 100) + '%'; };
      const fail = msg => { bad(j, msg); failed.push(j); paint(); resolve(); };
      x.onload = () => {
        let res = {}; try { res = JSON.parse(x.responseText); } catch (e) {}
        if (x.status === 200 && res.ok) {
          ok++; j.r.li.classList.add('good'); j.r.m.textContent = '✔ Terkirim'; j.r.fill.style.width = '100%';
          setTimeout(() => j.r.li.remove(), 1500); // jaga daftar tetap pendek
          paint(); return resolve();
        }
        fail(res.message || (x.status === 413 ? 'File terlalu besar untuk server (cek batas upload web server).' :
                              x.status === 419 ? 'Halaman kedaluwarsa. Muat ulang halaman ini.' :
                              'Gagal mengunggah (kode ' + x.status + ').'));
      };
      x.onerror = () => fail('Koneksi terputus.');
      const fd = new FormData(); fd.append('name', j.name); fd.append('file', j.f); x.send(fd);
    });
  }

  window.addEventListener('beforeunload', e => { if (active || pending.length) { e.preventDefault(); e.returnValue = ''; } });
  paint();

  /* ---------- Hapus massal ---------- */
  const f = document.getElementById('purgeForm'); if (!f) return;
  const out = document.getElementById('purgeCount'); let total = 0;
  async function refresh() {
    out.textContent = 'Menghitung…';
    try {
      const q = new URLSearchParams({ nama: f.nama.value, type: f.type.value });
      const r = await fetch(f.dataset.countUrl + '?' + q, { headers: { 'Accept': 'application/json' } });
      const j = await r.json(); total = j.count;
      out.textContent = j.count + ' file akan dihapus (' + j.photos + ' foto, ' + j.videos + ' video).';
    } catch (e) { total = -1; out.textContent = ''; }
  }
  f.nama.addEventListener('change', refresh); f.type.addEventListener('change', refresh); refresh();
  f.addEventListener('submit', e => {
    if (total === 0) { e.preventDefault(); alert('Tidak ada file yang cocok.'); return; }
    const who = f.nama.value || 'semua nama', what = f.type.selectedOptions[0].text.toLowerCase();
    if (!confirm('Hapus ' + (total > 0 ? total + ' file' : 'file') + ' (' + who + ', ' + what + ')? Tidak bisa dibatalkan.')) e.preventDefault();
  });
})();
</script>
@endpush
