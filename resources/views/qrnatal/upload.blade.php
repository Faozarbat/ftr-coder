@extends('qrnatal.layout')
@section('title', 'Upload - ' . config('qrnatal.title'))

@section('content')
  <a class="back" href="{{ route('qrnatal.home') }}">← Kembali</a>

  @if(!$device || $editName)
    <div class="card">
      <h2>{{ $device ? 'Ganti nama' : 'Siapa namamu?' }}</h2>
      <p class="muted">Nama wajib diisi sebelum upload dan akan tampil di foto atau video yang kamu kirim. Nama diingat di perangkat ini, jadi kamu tidak ditanya lagi.</p>
      <form method="post" action="{{ route('qrnatal.name') }}">
        @csrf
        <label for="name">Nama</label>
        <input id="name" name="name" type="text" maxlength="60" required autocomplete="name"
               value="{{ old('name', $device->name ?? '') }}" placeholder="Contoh: Budi Santoso">
        @error('name')<div class="err">{{ $message }}</div>@enderror
        <button class="btn red block" type="submit">Simpan nama dan lanjut</button>
      </form>
    </div>
    @include('qrnatal._rules')
  @else
    <div class="card" id="uploader"
         data-url="{{ route('qrnatal.store') }}"
         data-photo-left="{{ $stats['photo_left'] }}"
         data-video-left="{{ $stats['video_left'] }}"
         data-max-photos="{{ config('qrnatal.max_photos_per_batch') }}"
         data-max-videos="{{ config('qrnatal.max_videos_per_device') }}"
         data-max-photo-kb="{{ config('qrnatal.max_photo_kb') }}"
         data-max-video-mb="{{ config('qrnatal.max_video_mb') }}">
      <div class="who">Halo, <b>{{ $device->name }}</b> · <a href="{{ route('qrnatal.upload', ['ganti' => 1]) }}">ganti nama</a></div>

      <div class="chips">
        <span class="chip">📷 Foto sesi ini: <b id="cPhoto"></b></span>
        <span class="chip">🎬 Video kamu: <b id="cVideo"></b></span>
      </div>

      <label class="btn red block" for="file" style="margin:0;cursor:pointer">＋ Pilih foto atau video</label>
      <input id="file" type="file" multiple hidden
             accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm">

      <p class="hint">
        Foto maksimal {{ round(config('qrnatal.max_photo_kb') / 1024) }} MB. Video maksimal {{ config('qrnatal.max_video_mb') }} MB,
        dan hanya {{ config('qrnatal.max_videos_per_device') }} video per perangkat, jadi pilih yang terbaik.
      </p>

      <ul id="queue" class="queue"></ul>

      <div id="doneBox" class="ok-line" hidden style="margin-top:14px">
        Selesai. <a href="{{ route('qrnatal.gallery') }}">Lihat galeri</a>
      </div>
    </div>

    <div class="card warn" id="resetBox" @if($stats['photo_used'] < 1) hidden @endif>
      <b>Mau upload lebih dari {{ config('qrnatal.max_photos_per_batch') }} foto?</b>
      <p class="small muted" style="margin:4px 0 0">Tekan Reset sesi untuk mulai sesi baru. Foto yang sudah terkirim tetap aman. Kuota video tidak ikut direset.</p>
      <form method="post" action="{{ route('qrnatal.reset') }}" onsubmit="return confirm('Reset sesi dan mulai upload dari awal?')">
        @csrf
        <button class="btn ghost block" type="submit">🔄 Reset sesi</button>
      </form>
    </div>

    @include('qrnatal._rules')
  @endif
@endsection

@push('scripts')
@if($device && !$editName)
<script>
(function () {
  const root = document.getElementById('uploader');
  const d = root.dataset;
  const MAXP = +d.maxPhotos, MAXV = +d.maxVideos;
  const maxPhoto = +d.maxPhotoKb * 1024, maxVideo = +d.maxVideoMb * 1048576;
  const csrf = document.querySelector('meta[name=csrf-token]').content;
  const photoTypes = ['image/jpeg', 'image/png', 'image/webp'];
  const videoTypes = ['video/mp4', 'video/quicktime', 'video/webm'];

  let sp = +d.photoLeft, sv = +d.videoLeft; // sisa kuota menurut server
  let pp = 0, pv = 0;                       // sedang antre
  const input = document.getElementById('file');
  const list = document.getElementById('queue');
  const cP = document.getElementById('cPhoto'), cV = document.getElementById('cVideo');
  const resetBox = document.getElementById('resetBox'), done = document.getElementById('doneBox');
  const jobs = []; let running = false;

  const fmt = b => b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB';
  function paint() {
    cP.textContent = (MAXP - sp) + ' dari ' + MAXP;
    cV.textContent = (MAXV - sv) + ' dari ' + MAXV;
    resetBox.classList.toggle('urgent', sp <= 0);
  }

  function row(file) {
    const li = document.createElement('li');
    const th = document.createElement('div'); th.className = 'qthumb';
    if (file.type.startsWith('image/')) {
      const im = document.createElement('img'); im.src = URL.createObjectURL(file);
      im.onload = () => URL.revokeObjectURL(im.src); th.appendChild(im);
    } else th.textContent = '🎬';
    const body = document.createElement('div'); body.className = 'qbody';
    const n = document.createElement('div'); n.className = 'qname'; n.textContent = file.name + ' · ' + fmt(file.size);
    const m = document.createElement('div'); m.className = 'qmsg'; m.textContent = 'Menunggu…';
    const bar = document.createElement('div'); bar.className = 'bar';
    const fill = document.createElement('i'); bar.appendChild(fill);
    body.append(n, m, bar); li.append(th, body); list.prepend(li);
    return { li, m, fill, bar };
  }
  function reject(r, msg) { r.m.textContent = '✖ ' + msg; r.li.classList.add('bad'); r.bar.hidden = true; }

  input.addEventListener('change', () => {
    const files = [...input.files]; input.value = ''; done.hidden = true;
    files.forEach(f => {
      const r = row(f);
      const isP = photoTypes.includes(f.type), isV = videoTypes.includes(f.type);
      if (!isP && !isV) return reject(r, 'Format tidak didukung. Foto: JPG, PNG, WebP. Video: MP4, MOV, WebM.');
      if (isP && f.size > maxPhoto) return reject(r, 'Foto lebih dari ' + fmt(maxPhoto) + '.');
      if (isV && f.size > maxVideo) return reject(r, 'Video lebih dari ' + fmt(maxVideo) + '.');
      if (isP) {
        if (sp - pp <= 0) return reject(r, 'Kuota foto sesi ini habis. Tekan Reset sesi di bawah.');
        pp++;
      } else {
        if (sv - pv <= 0) return reject(r, 'Kuota video habis (maksimal ' + MAXV + ' per perangkat).');
        pv++;
      }
      jobs.push({ f, isP, r });
    });
    run();
  });

  async function run() {
    if (running) return; running = true;
    while (jobs.length) await send(jobs.shift());
    running = false; done.hidden = false;
  }

  function send({ f, isP, r }) {
    return new Promise(resolve => {
      r.m.textContent = 'Mengunggah…';
      const x = new XMLHttpRequest();
      x.open('POST', d.url);
      x.setRequestHeader('X-CSRF-TOKEN', csrf);
      x.setRequestHeader('Accept', 'application/json');
      x.upload.onprogress = e => { if (e.lengthComputable) r.fill.style.width = (e.loaded / e.total * 100) + '%'; };

      const finish = (ok, msg, stats) => {
        if (isP) pp--; else pv--;
        if (stats) { sp = stats.photo_left; sv = stats.video_left; }
        if (ok) {
          r.m.textContent = '✔ Terkirim'; r.li.classList.add('good'); r.fill.style.width = '100%';
          resetBox.hidden = false;
        } else reject(r, msg);
        paint(); resolve();
      };
      x.onload = () => {
        let res = {}; try { res = JSON.parse(x.responseText); } catch (e) {}
        if (x.status === 200 && res.ok) return finish(true, '', res.stats);
        const msg = res.message ||
          (x.status === 413 ? 'File terlalu besar untuk server.' :
           x.status === 419 ? 'Halaman kedaluwarsa. Muat ulang halaman ini.' :
           'Gagal mengunggah (kode ' + x.status + ').');
        finish(false, msg, res.stats);
      };
      x.onerror = () => finish(false, 'Koneksi terputus. Coba pilih file ini lagi.');
      const fd = new FormData(); fd.append('file', f); x.send(fd);
    });
  }
  paint();
})();
</script>
@endif
@endpush
