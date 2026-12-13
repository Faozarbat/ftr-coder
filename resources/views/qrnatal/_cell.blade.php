<div class="cellbox">
  <button type="button" class="cell"
          data-id="{{ $u->id }}"
          data-type="{{ $u->type }}"
          data-src="{{ $u->url }}"
          data-name="{{ $u->uploader_name }}"
          data-time="{{ $u->time_label }}"
          data-download="{{ route('qrnatal.download', $u) }}"
          data-delete="{{ route('qrnatal.destroy', $u) }}"
          data-mine="{{ $u->device_id === $deviceId ? 1 : 0 }}">
    @if($u->type === 'photo')
      <img loading="lazy" src="{{ $u->thumb_url }}" alt="Foto dari {{ $u->uploader_name }}">
    @else
      <span class="vid" aria-hidden="true">▶</span>
    @endif
    <span class="by">{{ $u->uploader_name }}</span>
  </button>
  <button type="button" class="pickbtn" data-id="{{ $u->id }}" aria-pressed="false" aria-label="Pilih untuk diunduh">＋</button>
</div>
