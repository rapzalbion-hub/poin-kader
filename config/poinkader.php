<?php

return [

    'organization' => [
        'name' => env('ORG_NAME', 'IPNU & IPPNU Ranting Nglarangan'),
        'location' => env('ORG_LOCATION', 'Kecamatan Kanor'),
    ],

    // Dipakai hanya oleh AdminSeeder. Jangan menulis kredensial di kode.
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin Utama'),
        'username' => env('ADMIN_USERNAME'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Dipakai hanya oleh PeriodSeeder. Isi sesuai SK kepengurusan.
    'period' => [
        'name' => env('PERIOD_NAME'),
        'sk_number' => env('PERIOD_SK_NUMBER'),
        'start_date' => env('PERIOD_START_DATE'),
        'end_date' => env('PERIOD_END_DATE'),
    ],

];