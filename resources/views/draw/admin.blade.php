@extends('draw.base')
@section('title', 'Admin - Lucky Draw')

@section('content')
<header class="bar">
  <h1>Admin Lucky Draw</h1>
  <nav>
    <a href="{{ route('draw.display') }}" target="_blank" rel="noopener">Buka layar</a>
    <a href="{{ route('draw.control') }}" target="_blank" rel="noopener">Buka kontrol (tablet)</a>
    <form method="post" action="{{ route('draw.logout') }}">@csrf<button class="btn ghost sm" type="submit">Keluar</button></form>
  </nav>
</header>

<div class="wrap">
  @if(session('ok'))<div class="flash">{{ session('ok') }}</div>@endif

  <div class="card">
    <h2>Pengaturan</h2>
    <form method="post" action="{{ route('draw.settings') }}">
      @csrf
      <div class="grid2">
        <div>
          <label for="number_min">Nomor terkecil</label>
          <input id="number_min" name="number_min" type="number" min="1" required value="{{ old('number_min', $s->number_min) }}">
          @error('number_min')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
          <label for="number_max">Nomor terbesar</label>
          <input id="number_max" name="number_max" type="number" min="1" required value="{{ old('number_max', $s->number_max) }}">
          @error('number_max')<div class="err">{{ $message }}</div>@enderror
        </div>
      </div>
      <p class="muted small">Nomor tampil dengan nol di depan, minimal 3 digit (contoh: 007). Saat ini {{ $snap['pool_left'] }} nomor masih bisa keluar.</p>

      <div class="grid2">
        <div>
          <label for="biasa_total">Sesi biasa: jumlah hadiah</label>
          <input id="biasa_total" name="biasa_total" type="number" min="1" required value="{{ old('biasa_total', $s->biasa_total) }}">
          @error('biasa_total')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
          <label for="biasa_per_click">Sesi biasa: nomor per putaran</label>
          <input id="biasa_per_click" name="biasa_per_click" type="number" min="1" required value="{{ old('biasa_per_click', $s->biasa_per_click) }}">
          @error('biasa_per_click')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
          <label for="utama_total">Sesi utama: jumlah hadiah</label>
          <input id="utama_total" name="utama_total" type="number" min="1" required value="{{ old('utama_total', $s->utama_total) }}">
          @error('utama_total')<div class="err">{{ $message }}</div>@enderror
        </div>
      </div>
      <p class="muted small">Sesi utama selalu 1 nomor per putaran.</p>
      <button class="btn" type="submit">Simpan pengaturan</button>
    </form>
  </div>

  <div class="card">
    <h2>Status saat ini</h2>
    <p style="margin:0">Sesi aktif: <b>{{ $snap['session_name'] }}</b>, sisa hadiah <b>{{ $snap['remaining'] }}</b> dari {{ $snap['total'] }}.
      Layar: <b>{{ $snap['phase'] === 'rolling' ? 'sedang berputar' : 'siap' }}</b>.</p>
    <div class="row-actions">
      @if($snap['phase'] === 'rolling')
        <form method="post" action="{{ route('draw.cancel') }}" onsubmit="return confirm('Hentikan putaran tanpa hasil?')">
          @csrf <button class="btn red sm" type="submit">Hentikan putaran yang macet</button>
        </form>
      @endif
      @foreach(['biasa' => 'Reset Sesi Biasa', 'utama' => 'Reset Sesi Utama', 'semua' => 'Reset semua (latihan selesai)'] as $k => $label)
        <form method="post" action="{{ route('draw.reset') }}"
              onsubmit="return confirm('{{ $label }}? Semua hasil yang terkait akan dihapus dan nomornya bisa keluar lagi.')">
          @csrf <input type="hidden" name="session" value="{{ $k }}">
          <button class="btn ghost sm" type="submit">{{ $label }}</button>
        </form>
      @endforeach
    </div>
    <p class="muted small" style="margin-bottom:0">Pakai reset setelah latihan, sebelum acara dimulai.</p>
  </div>

  @php
    $stat = function (string $k) use ($winners) {
        $mine = $winners->where('session', $k);
        $won  = $mine->where('status', 'won');
        $got  = $won->filter(fn ($w) => $w->claimed_at !== null)->count();
        return ['menang' => $won->count(), 'diambil' => $got, 'belum' => $won->count() - $got, 'batal' => $mine->where('status', 'void')->count()];
    };
  @endphp
  <div class="card">
    <h2>Pengambilan hadiah</h2>
    <div style="overflow-x:auto">
    <table class="stack sum">
      <thead><tr><th>Sesi</th><th>Menang</th><th>Sudah diambil</th><th>Belum diambil</th><th>Batal</th></tr></thead>
      <tbody>
        @foreach(['utama' => 'Sesi Utama', 'biasa' => 'Sesi Biasa'] as $k => $label)
          @php($x = $stat($k))
          <tr><td data-label="Sesi"><b>{{ $label }}</b></td><td data-label="Menang">{{ $x['menang'] }}</td><td data-label="Sudah diambil">{{ $x['diambil'] }}</td><td data-label="Belum diambil"><b>{{ $x['belum'] }}</b></td><td data-label="Batal">{{ $x['batal'] }}</td></tr>
        @endforeach
      </tbody>
    </table>
    </div>
    <p class="muted small" style="margin-bottom:0">Penanda "Sudah diambil" dan "Batal" diatur dari halaman kontrol (tablet).</p>
  </div>

  <div class="card">
    <h2>Riwayat lengkap ({{ $winners->count() }})</h2>
    @if($winners->isEmpty())
      <p class="muted" style="margin:0">Belum ada hasil.</p>
    @else
      <div class="row-actions" style="margin:0 0 10px">
        <button class="btn ghost sm" type="button" id="copy">Salin daftar pemenang</button>
        <button class="btn ghost sm" type="button" id="copyOpen">Salin yang belum diambil</button>
        <span id="copied" class="muted small"></span>
      </div>
      <div class="row-actions" style="margin:0 0 10px" id="flt">
        <button class="btn sm" type="button" data-f="all">Semua</button>
        <button class="btn ghost sm" type="button" data-f="open">Belum diambil</button>
        <button class="btn ghost sm" type="button" data-f="claimed">Sudah diambil</button>
        <button class="btn ghost sm" type="button" data-f="void">Batal</button>
      </div>
      <div style="overflow-x:auto">
      <table class="stack hist">
        <thead><tr><th>Waktu keluar</th><th>Sesi</th><th>Putaran</th><th>Nomor</th><th>Status</th><th>Waktu diambil</th></tr></thead>
        <tbody>
        @foreach($winners as $w)
          @php($st = $w->status === 'void' ? 'void' : ($w->claimed_at ? 'claimed' : 'open'))
          <tr data-status="{{ $st }}" data-session="{{ $w->session }}" data-num="{{ str_pad((string) $w->number, $digits, '0', STR_PAD_LEFT) }}">
            <td class="meta" data-label="Waktu keluar">{{ $w->created_at->copy()->timezone('Asia/Jakarta')->format('d/m H:i:s') }}</td>
            <td class="meta" data-label="Sesi">{{ $w->session === 'utama' ? 'Utama' : 'Biasa' }}</td>
            <td class="meta" data-label="Putaran">{{ $w->round }}</td>
            <td class="num" data-label="Nomor">{{ str_pad((string) $w->number, $digits, '0', STR_PAD_LEFT) }}</td>
            <td class="st" data-label="Status"><span class="tag {{ $st === 'void' ? 'void' : '' }}">{{ ['void' => 'Batal', 'claimed' => 'Sudah diambil', 'open' => 'Belum diambil'][$st] }}</span></td>
            <td class="meta" data-label="Waktu diambil">{{ $w->claimed_at ? $w->claimed_at->copy()->timezone('Asia/Jakarta')->format('d/m H:i:s') : '-' }}</td>
          </tr>
        @endforeach
        </tbody>
      </table>
      </div>
    @endif
  </div>
</div>
@endsection

@push('scripts')
<script>
  const note = t => { document.getElementById('copied').textContent = t; };
  const copyText = async t => { try { await navigator.clipboard.writeText(t); note('Tersalin.'); } catch (e) { note('Gagal menyalin. Salin manual dari tabel.'); } };
  const rows = [...document.querySelectorAll('tbody tr[data-status]')];
  const names = { utama: 'Sesi Utama', biasa: 'Sesi Biasa' };

  // Salin semua pemenang (yang tidak batal), per sesi
  const copy = document.getElementById('copy');
  if (copy) copy.addEventListener('click', () => copyText(buildList(r => r.dataset.status !== 'void', 'Pemenang')));

  // Salin yang belum diambil (untuk pengumuman akhir acara)
  const copyOpen = document.getElementById('copyOpen');
  if (copyOpen) copyOpen.addEventListener('click', () => copyText(buildList(r => r.dataset.status === 'open', 'Belum diambil')));

  function buildList(test, label) {
    const lines = [];
    ['utama', 'biasa'].forEach(k => {
      const nums = rows.filter(r => r.dataset.session === k && test(r)).map(r => r.dataset.num).reverse();
      lines.push(names[k] + ' - ' + label + ' (' + nums.length + ')');
      lines.push(nums.join(', ') || '-'); lines.push('');
    });
    return lines.join('\n');
  }

  // Filter tabel
  document.querySelectorAll('#flt button').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('#flt button').forEach(x => x.className = 'btn sm ' + (x === b ? '' : 'ghost'));
    rows.forEach(r => { r.hidden = !(b.dataset.f === 'all' || r.dataset.status === b.dataset.f); });
  }));
</script>
@endpush