<?php

return [
    /*
    | Cloudflare Turnstile diaktifkan otomatis jika SITE_KEY dan SECRET_KEY
    | sama-sama diisi di file .env. Jika belum diisi, perlindungan dasar
    | Laravel (session/token, honeypot, CSRF, validasi, dan rate limit) tetap aktif.
    */
    'turnstile' => [
        'site_key' => env('CLOUDFLARE_TURNSTILE_SITE_KEY'),
        'secret_key' => env('CLOUDFLARE_TURNSTILE_SECRET_KEY'),
        'enabled' => !empty(env('CLOUDFLARE_TURNSTILE_SITE_KEY'))
            && !empty(env('CLOUDFLARE_TURNSTILE_SECRET_KEY')),
    ],
];
