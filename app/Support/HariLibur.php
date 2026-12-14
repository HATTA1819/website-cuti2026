<?php

namespace App\Support;

use App\Models\SystemSetting;
use Carbon\Carbon;

/**
 * Daftar tanggal merah (libur nasional) yang tidak dihitung sebagai hari kerja.
 *
 * Disimpan di SystemSetting `hari_libur` dalam format teks, satu baris per tanggal:
 *   2026-12-25 Hari Raya Natal
 * Dikelola Super Admin di halaman Konfigurasi. Bila belum pernah diisi, dipakai DEFAULT di bawah.
 */
class HariLibur
{
    public const SETTING_KEY = 'hari_libur';

    /**
     * Default awal. Tanggal libur keagamaan berbasis kalender bulan (Idul Fitri, Idul Adha, Nyepi,
     * Waisak, dll.) tahun 2027 belum dimasukkan karena menunggu SKB 3 Menteri; lengkapi lewat Konfigurasi.
     */
    public const DEFAULT = <<<'TXT'
2026-01-01 Tahun Baru Masehi
2026-01-16 Isra Mikraj Nabi Muhammad SAW
2026-02-17 Tahun Baru Imlek
2026-03-19 Hari Suci Nyepi
2026-03-20 Hari Raya Idul Fitri
2026-03-21 Hari Raya Idul Fitri
2026-04-03 Wafat Yesus Kristus
2026-05-01 Hari Buruh Internasional
2026-05-14 Kenaikan Yesus Kristus
2026-05-27 Hari Raya Idul Adha
2026-05-31 Hari Raya Waisak
2026-06-01 Hari Lahir Pancasila
2026-06-16 Tahun Baru Islam
2026-08-17 Hari Kemerdekaan RI
2026-08-25 Maulid Nabi Muhammad SAW
2026-12-25 Hari Raya Natal
2027-01-01 Tahun Baru Masehi
2027-02-06 Tahun Baru Imlek
2027-03-26 Wafat Yesus Kristus
2027-05-01 Hari Buruh Internasional
2027-05-06 Kenaikan Yesus Kristus
2027-06-01 Hari Lahir Pancasila
2027-08-17 Hari Kemerdekaan RI
2027-12-25 Hari Raya Natal
TXT;

    /** @var array<string, string>|null */
    private static ?array $cache = null;

    public static function raw(): string
    {
        return (string) SystemSetting::get(self::SETTING_KEY, self::DEFAULT);
    }

    /**
     * @return array<string, string> ['Y-m-d' => 'Nama hari libur'], terurut
     */
    public static function all(): array
    {
        return self::$cache ??= self::parse(self::raw());
    }

    public static function isHoliday(Carbon $date): bool
    {
        return array_key_exists($date->format('Y-m-d'), self::all());
    }

    public static function isWorkDay(Carbon $date): bool
    {
        return ! $date->isWeekend() && ! self::isHoliday($date);
    }

    /**
     * @return array<string, string>
     */
    public static function parse(string $text): array
    {
        $result = [];

        foreach (preg_split('/\R/', $text) as $line) {
            if (preg_match('/^\s*(\d{4}-\d{2}-\d{2})\s*(.*)$/', $line, $m) && strtotime($m[1])) {
                $result[$m[1]] = trim($m[2]) ?: 'Libur Nasional';
            }
        }

        ksort($result);

        return $result;
    }

    /**
     * Baris yang formatnya tidak valid (untuk pesan validasi).
     *
     * @return array<int, string>
     */
    public static function invalidLines(string $text): array
    {
        return array_values(array_filter(
            preg_split('/\R/', $text),
            fn (string $line) => trim($line) !== '' && ! preg_match('/^\s*\d{4}-\d{2}-\d{2}(\s+.*)?$/', $line)
        ));
    }

    public static function save(string $text): void
    {
        $lines = [];
        foreach (self::parse($text) as $date => $name) {
            $lines[] = "{$date} {$name}";
        }

        SystemSetting::set(self::SETTING_KEY, implode("\n", $lines));
        self::$cache = null;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
