<?php

return [
    'title' => 'Lucky Draw',
    'event' => 'Natal GTDI Anugerah Pancur 2026',

    // Password halaman kontrol (tablet) dan admin.
    // Default mengikuti password admin foto (2026). Ubah lewat .env: DRAW_PASSWORD=...
    'password' => env('DRAW_PASSWORD', env('QRNATAL_ADMIN_PASSWORD', '2026')),
];
