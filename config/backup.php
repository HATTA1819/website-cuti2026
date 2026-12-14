<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Lokasi Penyimpanan Backup
    |--------------------------------------------------------------------------
    |
    | Folder tujuan file backup. Sebaiknya di disk/drive yang berbeda dari
    | aplikasi, contoh: D:\Backup\webcuti atau folder NAS kantor.
    |
    */

    'path' => env('BACKUP_PATH', storage_path('app/backups')),

    /*
    |--------------------------------------------------------------------------
    | Lama Penyimpanan (hari)
    |--------------------------------------------------------------------------
    |
    | Backup yang lebih tua dari jumlah hari ini dihapus otomatis.
    |
    */

    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Lokasi mysqldump
    |--------------------------------------------------------------------------
    |
    | Di Windows mysqldump biasanya tidak ada di PATH, isi dengan path lengkap,
    | contoh: C:\Program Files\MariaDB 11.4\bin\mysqldump.exe
    |
    */

    'mysqldump' => env('BACKUP_MYSQLDUMP_PATH', 'mysqldump'),

    /*
    |--------------------------------------------------------------------------
    | Jadwal Backup Harian
    |--------------------------------------------------------------------------
    */

    'time' => env('BACKUP_TIME', '01:00'),

];
