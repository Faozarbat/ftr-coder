@extends('qrnatal.layout')
@section('title', 'Galeri - ' . config('qrnatal.title'))
@section('wrapclass', 'wide')

@section('content')
  @include('qrnatal._picks-style')
  @php
    $qs = fn (array $over = []) => route('qrnatal.gallery', array_filter(
        array_merge([
            'tampil' => $mode === 'nama' ? 'nama' : null,
            'type'   => $type,
            'q'      => $search,
            'nama'   => $exact,
            'urut'   => $sort === 'banyak' ? 'banyak' : null,
        ], $over),
        fn ($v) => $v !== null && $v !== ''
    ));
    $idsUrl = route('qrnatal.picks.ids', array_filter(
        ['type' => $type, 'q' => $search, 'nama' => $exact],
        fn ($v) => $v !== null && $v !== ''
    ));
    $label = $type === 'video' ? 'video' : ($type === 'photo' ? 'foto' : 'foto atau video');
  @endphp

  <a class="back" href="{{ route('qrnatal.home') }}">← Kembali</a>

  <div class="head">
    <h2>Galeri ({{ $total }})</h2>
    <nav class="tabs" aria-label="Cara tampil">
      <a class="{{ $mode === 'terbaru' ? 'on' : '' }}" href="{{ $qs(['tampil' => null, 'urut' => null]) }}">Terbaru</a>
      <a class="{{ $mode === 'nama' ? 'on' : '' }}" href="{{ $qs(['tampil' => 'nama', 'nama' => null]) }}">Per nama</a>
    </nav>
  </div>

  <form class="find" method="get" action="{{ route('qrnatal.gallery') }}">
    @if($mode === 'nama')<input type="hidden" name="tampil" value="nama">@endif
    @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif
    @if($sort === 'banyak')<input type="hidden" name="urut" value="banyak">@endif
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama pengunggah" aria-label="Cari nama pengunggah">
    <button class="btn sm" type="submit">Cari</button>
  </form>

  <div class="filters">
    <nav class="tabs" aria-label="Jenis file">
      <a class="{{ !$type ? 'on' : '' }}" href="{{ $qs(['type' => null]) }}">Semua</a>
      <a class="{{ $type === 'photo' ? 'on' : '' }}" href="{{ $qs(['type' => 'photo']) }}">Foto</a>
      <a class="{{ $type === 'video' ? 'on' : '' }}" href="{{ $qs(['type' => 'video']) }}">Video</a>
    </nav>
    <button class="btn ghost sm js-selall" type="button" style="margin:0" data-url="{{ $idsUrl }}">☑ Pilih semua hasil ini</button>
    @if($mode === 'nama')
      <a class="sort" href="{{ $qs(['urut' => $sort === 'banyak' ? null : 'banyak']) }}">
        Urutan: {{ $sort === 'banyak' ? 'terbanyak' : 'A sampai Z' }} (ganti)
      </a>
    @endif
  </div>

  @if($search !== '' || $exact !== '')
    <div class="filters">
      <span class="tag">Nama: <b>{{ $exact !== '' ? $exact : $search }}</b>
        <a href="{{ $qs(['q' => null, 'nama' => null]) }}" aria-label="Hapus filter nama">✕</a>
      </span>
    </div>
  @endif

  <p class="muted small" style="margin:10px 0 0">Foto dan video dihapus otomatis {{ \App\Models\QrNatalSetting::retentionDays() }} hari setelah diunggah. Ketuk gambar untuk memperbesar. Ketuk tanda ＋ di pojok untuk memilih yang mau kamu unduh.</p>

  @if($mode === 'terbaru')
    @if($uploads->isEmpty())
      <div class="card empty" style="margin-top:14px">
        Belum ada {{ $label }}{{ ($search !== '' || $exact !== '') ? ' untuk nama itu' : '' }}.
        <br><br><a class="btn red" href="{{ route('qrnatal.upload') }}">Upload sekarang</a>
      </div>
    @else
      <div class="grid">
        @foreach($uploads as $u) @include('qrnatal._cell', ['u' => $u]) @endforeach
      </div>
      <div class="pager">
        @if($uploads->previousPageUrl())<a class="btn ghost sm" href="{{ $uploads->previousPageUrl() }}">← Sebelumnya</a>@else<span></span>@endif
        @if($uploads->nextPageUrl())<a class="btn ghost sm" href="{{ $uploads->nextPageUrl() }}">Berikutnya →</a>@endif
      </div>
    @endif
  @else
    @if($groups->isEmpty())
      <div class="card empty" style="margin-top:14px">
        Belum ada {{ $label }}{{ ($search !== '' || $exact !== '') ? ' untuk nama itu' : '' }}.
      </div>
    @else
      @foreach($groups as $g)
        @php($list = $byName->get(mb_strtolower($g->uploader_name), collect()))
        <section class="group">
          <h3>{{ $g->uploader_name }}</h3>
          <p class="gsub">{{ (int) $g->photos }} foto, {{ (int) $g->videos }} video</p>
          <button class="btn ghost sm js-selall" type="button" style="margin:6px 0 0"
                  data-url="{{ route('qrnatal.picks.ids', array_filter(['nama' => $g->uploader_name, 'type' => $type])) }}">☑ Pilih semua dari {{ $g->uploader_name }}</button>
          <div class="grid">
            @foreach($list->take(12) as $u) @include('qrnatal._cell', ['u' => $u]) @endforeach
          </div>
          @if($g->total > 12)
            <a class="btn ghost sm" href="{{ route('qrnatal.gallery', array_filter(['nama' => $g->uploader_name, 'type' => $type])) }}">Lihat semua {{ $g->total }}</a>
          @endif
        </section>
      @endforeach
      <div class="pager">
        @if($groups->previousPageUrl())<a class="btn ghost sm" href="{{ $groups->previousPageUrl() }}">← Sebelumnya</a>@else<span></span>@endif
        @if($groups->nextPageUrl())<a class="btn ghost sm" href="{{ $groups->nextPageUrl() }}">Berikutnya →</a>@endif
      </div>
    @endif
  @endif

  <div id="pickbar" class="pickbar" hidden>
    <span><b id="pickN">0</b> dipilih</span>
    <a class="btn sm" href="{{ route('qrnatal.picks') }}">Lihat pilihan →</a>
  </div>
  <div id="toast" class="toast" hidden></div>

  <div id="lb" class="lb" hidden role="dialog" aria-modal="true">
    <div class="lb-top"><span id="lbCap"></span><button id="lbClose" class="x" type="button" aria-label="Tutup">✕</button></div>
    <div id="lbStage" class="lb-stage"></div>
    <button id="lbPrev" class="nav l" type="button" aria-label="Sebelumnya">‹</button>
    <button id="lbNext" class="nav r" type="button" aria-label="Berikutnya">›</button>
    <div class="lb-bot">
      <button id="lbPick" class="btn gold" type="button">＋ Pilih untuk diunduh</button>
      <a id="lbDl" class="btn" href="#">⬇ Unduh</a>
      <button id="lbDel" class="btn red" type="button" hidden>🗑 Hapus punyaku</button>
    </div>
  </div>
@endsection

@push('scripts')
@include('qrnatal._picks-store')
<script>
(function () {
  const Q = window.QNPicks;
  const csrf = document.querySelector('meta[name=csrf-token]').content;
  const lb = document.getElementById('lb'), stage = document.getElementById('lbStage'),
        cap = document.getElementById('lbCap'), dl = document.getElementById('lbDl'),
        del = document.getElementById('lbDel'), lbPick = document.getElementById('lbPick'),
        bar = document.getElementById('pickbar'), barN = document.getElementById('pickN'),
        toast = document.getElementById('toast');
  const cells = [...document.querySelectorAll('.cell')];
  let idx = 0, tt;

  /* ---------- Pilihan ---------- */
  function say(msg) {
    toast.textContent = msg; toast.hidden = false;
    clearTimeout(tt); tt = setTimeout(() => { toast.hidden = true; }, 2800);
  }
  function paintLb() {
    if (lb.hidden || !cells[idx]) return;
    const on = Q.has(cells[idx].dataset.id);
    lbPick.textContent = on ? '✔ Dipilih (ketuk untuk batal)' : '＋ Pilih untuk diunduh';
    lbPick.className = 'btn' + (on ? '' : ' gold');
  }
  function paint() {
    const n = Q.count();
    barN.textContent = n; bar.hidden = n === 0;
    document.body.classList.toggle('hasbar', n > 0);
    document.querySelectorAll('.pickbtn').forEach(b => {
      const on = Q.has(b.dataset.id);
      b.classList.toggle('on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false');
      b.textContent = on ? '✔' : '＋';
    });
    paintLb();
  }
  document.addEventListener('click', e => {
    const b = e.target.closest('.pickbtn');
    if (b) Q.toggle(b.dataset.id);
  });
  document.querySelectorAll('.js-selall').forEach(b => b.addEventListener('click', async () => {
    const old = b.textContent; b.disabled = true; b.textContent = 'Memuat…';
    try {
      const r = await fetch(b.dataset.url, { headers: { 'Accept': 'application/json' } });
      const j = await r.json();
      if (!j.ids.length) say('Tidak ada file untuk dipilih.');
      else if (j.ids.every(id => Q.has(id))) { Q.remove(j.ids); say(j.ids.length + ' file dibatalkan dari pilihan.'); }
      else {
        const n = Q.add(j.ids);
        say(n + ' file ditambahkan ke pilihan.' + (j.total > j.ids.length ? ' (dibatasi ' + j.ids.length + ' dari ' + j.total + ')' : ''));
      }
    } catch (e) { say('Gagal memuat. Coba lagi.'); }
    b.disabled = false; b.textContent = old;
  }));
  Q.onChange(paint);
  paint();

  if (!cells.length) return;

  /* ---------- Pembesar (lightbox) ---------- */
  function show(i) {
    idx = (i + cells.length) % cells.length;
    const c = cells[idx].dataset;
    stage.innerHTML = '';
    let el;
    if (c.type === 'photo') { el = document.createElement('img'); el.src = c.src; el.alt = ''; }
    else { el = document.createElement('video'); el.src = c.src; el.controls = true; el.autoplay = true; el.playsInline = true; }
    stage.appendChild(el);
    cap.textContent = c.name + ' · ' + c.time;
    dl.href = c.download;
    del.hidden = c.mine !== '1';
    lb.hidden = false; document.body.classList.add('noscroll');
    paintLb();
  }
  function close() { lb.hidden = true; stage.innerHTML = ''; document.body.classList.remove('noscroll'); }

  cells.forEach((c, i) => c.addEventListener('click', () => show(i)));
  document.getElementById('lbClose').onclick = close;
  document.getElementById('lbPrev').onclick = () => show(idx - 1);
  document.getElementById('lbNext').onclick = () => show(idx + 1);
  lbPick.addEventListener('click', () => Q.toggle(cells[idx].dataset.id));
  document.addEventListener('keydown', e => {
    if (lb.hidden) return;
    if (e.key === 'Escape') close();
    if (e.key === 'ArrowLeft') show(idx - 1);
    if (e.key === 'ArrowRight') show(idx + 1);
  });

  del.addEventListener('click', async () => {
    if (!confirm('Hapus file ini? Tindakan ini tidak bisa dibatalkan.')) return;
    const c = cells[idx];
    const res = await fetch(c.dataset.delete, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
    if (!res.ok) return alert('Gagal menghapus. Muat ulang halaman lalu coba lagi.');
    Q.remove(c.dataset.id);
    (c.closest('.cellbox') || c).remove(); cells.splice(idx, 1);
    if (!cells.length) { close(); location.reload(); } else show(idx);
  });
})();
</script>
@endpush
