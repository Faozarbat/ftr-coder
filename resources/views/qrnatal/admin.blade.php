@extends('qrnatal.layout')
@section('title', 'Admin - ' . config('qrnatal.title'))
@section('wrapclass', 'wide')

@section('content')
  <div class="head">
    <h2>Panel admin</h2>
    <form method="post" action="{{ route('qrnatal.admin.logout') }}" style="margin:0">
      @csrf <button class="btn ghost sm" style="margin:0" type="submit">Keluar</button>
    </form>
  </div>

  <div class="stats">
    <div class="stat"><b>{{ $summary['photos'] }}</b><span>Foto</span></div>
    <div class="stat"><b>{{ $summary['videos'] }}</b><span>Video</span></div>
    <div class="stat"><b>{{ $summary['people'] }}</b><span>Perangkat yang upload</span></div>
    <div class="stat"><b>{{ number_format($summary['size'] / 1048576, 1) }} MB</b><span>Total ukuran</span></div>
  </div>

  @include('qrnatal._admin-tools')

  <div class="tools">
    <form method="get" action="{{ route('qrnatal.admin.index') }}">
      <input type="search" name="q" value="{{ $search }}" placeholder="Cari berdasarkan nama pengunggah">
      @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif
      <button class="btn sm" type="submit">Cari</button>
    </form>
    <nav class="tabs">
      <a class="{{ !$type ? 'on' : '' }}" href="{{ route('qrnatal.admin.index', ['q' => $search]) }}">Semua</a>
      <a class="{{ $type === 'photo' ? 'on' : '' }}" href="{{ route('qrnatal.admin.index', ['q' => $search, 'type' => 'photo']) }}">Foto</a>
      <a class="{{ $type === 'video' ? 'on' : '' }}" href="{{ route('qrnatal.admin.index', ['q' => $search, 'type' => 'video']) }}">Video</a>
    </nav>
    <a class="btn sm" href="{{ route('qrnatal.admin.zip') }}">⬇ Unduh semua (ZIP)</a>
  </div>

  @if($uploads->isEmpty())
    <div class="card empty">Tidak ada file.</div>
  @else
    <form id="bulk" method="post" action="{{ route('qrnatal.admin.delete') }}"
          onsubmit="return confirm('Hapus file yang dicentang? Tindakan ini tidak bisa dibatalkan.')">
      @csrf
      <div class="tools">
        <label style="margin:0;display:flex;gap:8px;align-items:center;font-weight:600">
          <input type="checkbox" id="all" style="width:20px;height:20px"> Pilih semua di halaman ini
        </label>
        <button class="btn red sm" style="margin:0" type="submit">🗑 Hapus yang dicentang</button>
      </div>

      <div class="grid">
        @foreach($uploads as $u)
          <div class="acell">
            <input class="pick" type="checkbox" name="ids[]" value="{{ $u->id }}" aria-label="Pilih file {{ $u->id }}">
            <a class="pic" href="{{ $u->url }}" target="_blank" rel="noopener">
              @if($u->type === 'photo')
                <img loading="lazy" src="{{ $u->thumb_url }}" alt="">
              @else
                <span class="vid">▶</span>
              @endif
            </a>
            <div class="meta">
              <b>{{ $u->uploader_name }}</b>
              {{ $u->time_label }}<br>
              {{ $u->size_label }} · sesi #{{ $u->batch }}
            </div>
            <button type="button" class="btn ghost sm del" data-id="{{ $u->id }}">Hapus</button>
          </div>
        @endforeach
      </div>
    </form>

    <form id="one" method="post" action="{{ route('qrnatal.admin.delete') }}" hidden>
      @csrf <input type="hidden" name="ids[]" id="oneId">
    </form>

    <div class="pager">
      @if($uploads->previousPageUrl())<a class="btn ghost sm" href="{{ $uploads->previousPageUrl() }}">← Sebelumnya</a>@else<span></span>@endif
      @if($uploads->nextPageUrl())<a class="btn ghost sm" href="{{ $uploads->nextPageUrl() }}">Berikutnya →</a>@endif
    </div>
  @endif
@endsection

@push('scripts')
<script>
document.getElementById('all')?.addEventListener('change', e =>
  document.querySelectorAll('.pick').forEach(c => c.checked = e.target.checked));
document.querySelectorAll('.del').forEach(b => b.addEventListener('click', () => {
  if (!confirm('Hapus file ini?')) return;
  document.getElementById('oneId').value = b.dataset.id;
  document.getElementById('one').submit();
}));
</script>
@endpush
