<?php

return [

    // WhatsApp lewat n8n (workflow deploy/n8n-simasta-whatsapp.json).
    'n8n' => [
        'whatsapp_webhook' => env('N8N_WHATSAPP_WEBHOOK_URL'),
        'whatsapp_secret' => env('N8N_WHATSAPP_WEBHOOK_SECRET'),
        // Nomor admin penerima pemberitahuan pengajuan baru.
        'admin_whatsapp' => env('PENGAJUAN_WA_TUJUAN', '6281230292962'),
    ],

    'presensi' => [
        'url' => env('PRESENSI_URL', 'https://presensi-simasta.bpskotabatu.com'),
        'node_binary' => env('PRESENSI_NODE_BINARY', 'node'),

        // Data kehadiran dibaca langsung dari schema aplikasi presensi
        // (db_magang.presensi) memakai koneksi database SIMASTA.
        // Role database SIMASTA butuh izin SELECT: lihat deploy/presensi-read-grants.sql.
        'db_connection' => env('PRESENSI_DB_CONNECTION'),
        'db_schema' => env('PRESENSI_DB_SCHEMA', 'presensi'),

        // true  = logbook pada suatu hari baru bisa diisi setelah mahasiswa absen masuk hari itu.
        // false = logbook tidak mensyaratkan absen (mis. pengembangan lokal tanpa data presensi).
        'wajib_absen' => (bool) env('PRESENSI_WAJIB_ABSEN', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect'      => env('GOOGLE_REDIRECT_URI'),
    ],

];
