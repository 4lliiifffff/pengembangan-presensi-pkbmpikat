<?php

return [
    'name' => env('APP_BRAND_NAME', 'PKBM Pintar Berbakat'),
    'short_name' => env('APP_BRAND_SHORT', 'PKBM Pikat'),
    'city' => env('APP_BRAND_CITY', 'Bandung'),
    'address' => env('APP_BRAND_ADDRESS', 'Bandung, Jawa Barat'),

    /*
    | Path relatif terhadap folder public/ untuk favicon & logo aplikasi.
    | Cache-busting otomatis menggunakan filemtime() sehingga saat file diganti,
    | browser langsung memuat ikon terbaru tanpa tertimpa cache lama.
    */
    'favicon_path' => env('APP_FAVICON_PATH', 'assets/img/Logo.jpeg'),
    'logo_path' => env('APP_LOGO_PATH', 'assets/img/Logo.jpeg'),
];
