@php($c = config('qrnatal'))
<div class="card rules">
  <h2>Aturan upload</h2>
  <ul>
    <li><b>Wajib isi nama</b> sebelum upload. Namamu tampil di setiap foto dan video yang kamu kirim.</li>
    <li><b>Foto:</b> maksimal <b>{{ $c['max_photos_per_batch'] }} foto per sesi</b>, ukuran maksimal <b>{{ round($c['max_photo_kb'] / 1024) }} MB</b> per foto (JPG, PNG, WebP).</li>
    <li>Sudah {{ $c['max_photos_per_batch'] }} foto? Tekan <b>Reset sesi</b> untuk upload {{ $c['max_photos_per_batch'] }} foto lagi.</li>
    <li><b>Video:</b> maksimal <b>{{ $c['max_videos_per_device'] }} video per perangkat</b> secara total dan tidak bisa direset. Ukuran maksimal <b>{{ $c['max_video_mb'] }} MB</b> per video (MP4, MOV, WebM). Pilih video terbaikmu ya.</li>
    <li>Kirim hanya foto dan video yang pantas dan berkaitan dengan acara. Panitia berhak menghapus yang tidak sesuai.</li>
    <li>Kamu bisa menghapus foto atau video milikmu sendiri dari perangkat yang sama.</li>
    <li>Siapa pun yang punya QR ini bisa melihat dan mengunduh isi galeri.</li>
    <li>Semua foto dan video <b>dihapus otomatis {{ \App\Models\QrNatalSetting::retentionDays() }} hari</b> setelah diunggah. Unduh dulu yang ingin kamu simpan.</li>
  </ul>
</div>
