<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Menu Sidebar per Role
    |--------------------------------------------------------------------------
    |
    | Setiap item hanya akan ditampilkan jika Route::has($item['route'])
    | bernilai true. Pola 'active' digunakan pada request()->routeIs(...).
    |
    */

    'sidebar' => [
        'admin' => [
            [
                'label' => 'Dashboard',
                'icon' => 'bi-grid-1x2-fill',
                'route' => 'admin.dashboard',
                'active' => 'admin.dashboard',
            ],
            [
                'label' => 'Manajemen Pengurus',
                'icon' => 'bi-person-badge-fill',
                'route' => 'admin.pengurus.index',
                'active' => 'admin.pengurus.*',
            ],
            [
                'label' => 'Manajemen Anggota',
                'icon' => 'bi-people-fill',
                'route' => 'admin.members.index',
                'active' => 'admin.members.*',
            ],
            [
                'label' => 'Kegiatan',
                'icon' => 'bi-calendar-event-fill',
                'route' => 'admin.activities.index',
                'active' => 'admin.activities.*',
            ],
            [
                'label' => 'QR Presensi',
                'icon' => 'bi-qr-code',
                'route' => 'admin.qr-sessions.index',
                'active' => 'admin.qr-sessions.*',
            ],
            [
                'label' => 'Verifikasi Presensi',
                'icon' => 'bi-patch-check-fill',
                'route' => 'admin.attendances.index',
                'active' => 'admin.attendances.*',
            ],
            [
                'label' => 'Aturan Poin',
                'icon' => 'bi-sliders',
                'route' => 'admin.point-rules.index',
                'active' => 'admin.point-rules.*',
            ],
            [
                'label' => 'Riwayat Poin',
                'icon' => 'bi-coin',
                'route' => 'admin.points.index',
                'active' => 'admin.points.*',
            ],
            [
                'label' => 'Periode Kepengurusan',
                'icon' => 'bi-calendar-range-fill',
                'route' => 'admin.periods.index',
                'active' => 'admin.periods.*',
            ],
            [
                'label' => 'Badge',
                'icon' => 'bi-award-fill',
                'route' => 'admin.badges.index',
                'active' => 'admin.badges.*',
            ],
            [
                'label' => 'Leaderboard',
                'icon' => 'bi-trophy-fill',
                'route' => 'admin.leaderboard.index',
                'active' => 'admin.leaderboard.*',
            ],
            [
                'label' => 'Laporan',
                'icon' => 'bi-file-earmark-bar-graph-fill',
                'route' => 'admin.reports.index',
                'active' => 'admin.reports.*',
            ],
            [
                'label' => 'Audit Log',
                'icon' => 'bi-journal-text',
                'route' => 'admin.audit-logs.index',
                'active' => 'admin.audit-logs.*',
            ],
            [
                'label' => 'Pengaturan',
                'icon' => 'bi-gear-fill',
                'route' => 'admin.settings.index',
                'active' => 'admin.settings.*',
            ],
        ],

        'pengurus' => [
            [
                'label' => 'Dashboard',
                'icon' => 'bi-grid-1x2-fill',
                'route' => 'pengurus.dashboard',
                'active' => 'pengurus.dashboard',
            ],
            [
                'label' => 'Data Anggota',
                'icon' => 'bi-people-fill',
                'route' => 'pengurus.members.index',
                'active' => 'pengurus.members.*',
            ],
            [
                'label' => 'Kegiatan',
                'icon' => 'bi-calendar-event-fill',
                'route' => 'pengurus.activities.index',
                'active' => 'pengurus.activities.*',
            ],
            [
                'label' => 'QR Presensi',
                'icon' => 'bi-qr-code',
                'route' => 'pengurus.qr-sessions.index',
                'active' => 'pengurus.qr-sessions.*',
            ],
            [
                'label' => 'Verifikasi Presensi',
                'icon' => 'bi-patch-check-fill',
                'route' => 'pengurus.attendances.index',
                'active' => 'pengurus.attendances.*',
            ],
            [
                'label' => 'Scan QR',
                'icon' => 'bi-qr-code-scan',
                'route' => 'pengurus.scan.index',
                'active' => 'pengurus.scan.*',
            ],
            [
                'label' => 'Presensi Saya',
                'icon' => 'bi-clock-history',
                'route' => 'pengurus.my-attendances.index',
                'active' => 'pengurus.my-attendances.*',
            ],
            [
                'label' => 'Riwayat Poin',
                'icon' => 'bi-coin',
                'route' => 'pengurus.points.index',
                'active' => 'pengurus.points.*',
            ],
            [
                'label' => 'Leaderboard',
                'icon' => 'bi-trophy-fill',
                'route' => 'pengurus.leaderboard.index',
                'active' => 'pengurus.leaderboard.*',
            ],
            [
                'label' => 'Laporan',
                'icon' => 'bi-file-earmark-bar-graph-fill',
                'route' => 'pengurus.reports.index',
                'active' => 'pengurus.reports.*',
            ],
            [
                'label' => 'Profil',
                'icon' => 'bi-person-circle',
                'route' => 'pengurus.profile.show',
                'active' => 'pengurus.profile.*',
            ],
        ],

        'anggota' => [
            [
                'label' => 'Dashboard',
                'icon' => 'bi-grid-1x2-fill',
                'route' => 'anggota.dashboard',
                'active' => 'anggota.dashboard',
            ],
            [
                'label' => 'Daftar Kegiatan',
                'icon' => 'bi-calendar-event-fill',
                'route' => 'anggota.activities.index',
                'active' => 'anggota.activities.*',
            ],
            [
                'label' => 'Scan QR',
                'icon' => 'bi-qr-code-scan',
                'route' => 'anggota.scan.index',
                'active' => 'anggota.scan.*',
            ],
            [
                'label' => 'Riwayat Presensi',
                'icon' => 'bi-clock-history',
                'route' => 'anggota.attendances.index',
                'active' => 'anggota.attendances.*',
            ],
            [
                'label' => 'Riwayat Poin',
                'icon' => 'bi-coin',
                'route' => 'anggota.points.index',
                'active' => 'anggota.points.*',
            ],
            [
                'label' => 'Leaderboard',
                'icon' => 'bi-trophy-fill',
                'route' => 'anggota.leaderboard.index',
                'active' => 'anggota.leaderboard.*',
            ],
            [
                'label' => 'Badge Saya',
                'icon' => 'bi-award-fill',
                'route' => 'anggota.badges.index',
                'active' => 'anggota.badges.*',
            ],
            [
                'label' => 'Notifikasi',
                'icon' => 'bi-bell-fill',
                'route' => 'anggota.notifications.index',
                'active' => 'anggota.notifications.*',
            ],
            [
                'label' => 'Profil',
                'icon' => 'bi-person-circle',
                'route' => 'anggota.profile.show',
                'active' => 'anggota.profile.*',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Bottom Navigation Mobile (Anggota & Pengurus)
    |--------------------------------------------------------------------------
    */

    'bottom_nav_anggota' => [
        [
            'label' => 'Beranda',
            'icon' => 'bi-house-door-fill',
            'route' => 'anggota.dashboard',
            'active' => 'anggota.dashboard',
        ],
        [
            'label' => 'Kegiatan',
            'icon' => 'bi-calendar-event-fill',
            'route' => 'anggota.activities.index',
            'active' => 'anggota.activities.*',
        ],
        [
            'label' => 'Scan QR',
            'icon' => 'bi-qr-code-scan',
            'route' => 'anggota.scan.index',
            'active' => 'anggota.scan.*',
            'highlight' => true,
        ],
        [
            'label' => 'Presensi',
            'icon' => 'bi-clock-history',
            'route' => 'anggota.attendances.index',
            'active' => 'anggota.attendances.*',
        ],
        [
            'label' => 'Profil',
            'icon' => 'bi-person-circle',
            'route' => 'anggota.profile.show',
            'active' => 'anggota.profile.*',
        ],
    ],

    'bottom_nav_pengurus' => [
        [
            'label' => 'Beranda',
            'icon' => 'bi-house-door-fill',
            'route' => 'pengurus.dashboard',
            'active' => 'pengurus.dashboard',
        ],
        [
            'label' => 'Sesi QR',
            'icon' => 'bi-qr-code',
            'route' => 'pengurus.qr-sessions.index',
            'active' => 'pengurus.qr-sessions.*',
        ],
        [
            'label' => 'Scan QR',
            'icon' => 'bi-qr-code-scan',
            'route' => 'pengurus.scan.index',
            'active' => 'pengurus.scan.*',
            'highlight' => true,
        ],
        [
            'label' => 'Verifikasi',
            'icon' => 'bi-patch-check-fill',
            'route' => 'pengurus.attendances.index',
            'active' => 'pengurus.attendances.*',
        ],
        [
            'label' => 'Profil',
            'icon' => 'bi-person-circle',
            'route' => 'pengurus.profile.show',
            'active' => 'pengurus.profile.*',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Route Profil per Role (Untuk Dropdown Topbar)
    |--------------------------------------------------------------------------
    */

    'profile_routes' => [
        'admin' => 'admin.profile.show',
        'pengurus' => 'pengurus.profile.show',
        'anggota' => 'anggota.profile.show',
    ],

];
