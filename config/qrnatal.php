<?php

return [
    // Teks halaman
    'title'    => 'Natal GTDI Anugerah Pancur 2026 - Bida Ayu Trade Center (BTC)',
    'subtitle' => 'Sabtu 12 Desember 2026',

    // Password admin (ubah lewat .env: QRNATAL_ADMIN_PASSWORD)
    'admin_password' => env('QRNATAL_ADMIN_PASSWORD', '2026'),

    // Batas upload
    'max_photos_per_batch'   => 10,    // foto per sesi (reset bebas)
    'max_photo_kb'           => 5120,  // 5 MB per foto
    'max_videos_per_device'  => 3,     // total video per perangkat (tidak ikut direset)
    'max_video_mb'           => 100,   // ukuran maks per video (sesuaikan php.ini / nginx)

    // File otomatis dihapus setelah sekian hari sejak diunggah
    'retention_days' => 7,

    // Tipe file yang diterima (dicek dari isi file, bukan hanya ekstensi)
    'photo_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
    'video_mimes' => ['video/mp4', 'video/quicktime', 'video/webm'],

    'disk_dir'      => 'qrnatal',
    'device_cookie' => 'qn_device',
];
