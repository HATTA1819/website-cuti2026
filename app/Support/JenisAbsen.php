<?php

namespace App\Support;

/**
 * Katalog jenis pengajuan absen pegawai.
 *
 * Struktur: Jenis (Izin / Cuti) → Kategori → Jenis Absen (kode 1–22 sesuai daftar resmi).
 * Ubah pemetaan di sini bila kebijakan HR berubah; form, validasi, dan tampilan ikut menyesuaikan.
 */
class JenisAbsen
{
    public const IZIN = 'Izin';

    public const CUTI = 'Cuti';

    /**
     * Kategori yang memotong kuota cuti tahunan pegawai.
     */
    public const KATEGORI_POTONG_KUOTA = ['Cuti Tahunan'];

    public const BLOCK_LEAVE = 'Block Leave';

    public const POTONG_CUTI = 'Ijin Potong Cuti';

    /** Block Leave wajib tepat sekian hari kerja (di luar Sabtu/Minggu & tanggal merah). */
    public const BLOCK_LEAVE_HARI = 5;

    /**
     * @return array<string, array<string, array{icon: string, deskripsi: string, items: array<int, array{kode: int|null, nama: string, catatan?: string}>}>>
     */
    public static function tree(): array
    {
        return [
            self::CUTI => [
                'Cuti Tahunan' => [
                    'icon' => 'bi-sun',
                    'deskripsi' => 'Memotong sisa kuota cuti tahunan',
                    'items' => [
                        ['kode' => null, 'nama' => self::BLOCK_LEAVE, 'catatan' => 'Wajib 5 hari kerja berturut-turut'],
                        ['kode' => 1, 'nama' => self::POTONG_CUTI, 'catatan' => 'Setelah Block Leave dilaksanakan'],
                    ],
                ],
                'Cuti Persalinan' => [
                    'icon' => 'bi-heart-pulse',
                    'deskripsi' => 'Melahirkan atau mendampingi istri',
                    'items' => [
                        ['kode' => null, 'nama' => 'Melahirkan'],
                        ['kode' => 9, 'nama' => 'Mendampingi Istri/Persalinan'],
                    ],
                ],
            ],
            self::IZIN => [
                'Kegiatan Keagamaan' => [
                    'icon' => 'bi-stars',
                    'deskripsi' => 'Upacara & acara keagamaan keluarga',
                    'items' => [
                        ['kode' => 11, 'nama' => 'Menyunatkan Anak'],
                        ['kode' => 12, 'nama' => 'Membaptiskan Anak'],
                        ['kode' => 13, 'nama' => 'Upacara Potong Gigi'],
                        ['kode' => 14, 'nama' => 'Wisuda / Upacara Keagamaan'],
                    ],
                ],
                'Kematian' => [
                    'icon' => 'bi-flower1',
                    'deskripsi' => 'Duka cita & musibah keluarga',
                    'items' => [
                        ['kode' => 7, 'nama' => 'Peristiwa Duka Dalam Kota'],
                        ['kode' => 8, 'nama' => 'Peristiwa Duka Luar Kota'],
                        ['kode' => 16, 'nama' => 'Musibah'],
                    ],
                ],
                'Kepentingan Pribadi' => [
                    'icon' => 'bi-person-badge',
                    'deskripsi' => 'Urusan pribadi, terlambat, pulang cepat',
                    'items' => [
                        ['kode' => 2, 'nama' => 'Ijin Dispensasi'],
                        ['kode' => 4, 'nama' => 'Ijin Pribadi'],
                        ['kode' => 10, 'nama' => 'Wisuda'],
                        ['kode' => 20, 'nama' => 'Ijin Luar Kantor'],
                        ['kode' => 21, 'nama' => 'Ijin Datang Terlambat'],
                        ['kode' => 22, 'nama' => 'Ijin Pulang Cepat'],
                    ],
                ],
                'Kesehatan' => [
                    'icon' => 'bi-bandaid',
                    'deskripsi' => 'Sakit, opname, check up',
                    'items' => [
                        ['kode' => 3, 'nama' => 'Ijin General Check Up'],
                        ['kode' => 15, 'nama' => 'Haid'],
                        ['kode' => 17, 'nama' => 'Sakit Opname'],
                        ['kode' => 18, 'nama' => 'Sakit Dengan Surat Dokter'],
                        ['kode' => 19, 'nama' => 'Sakit Tanpa Surat Dokter'],
                    ],
                ],
                'Pernikahan' => [
                    'icon' => 'bi-balloon-heart',
                    'deskripsi' => 'Pernikahan dalam / luar kota',
                    'items' => [
                        ['kode' => 5, 'nama' => 'Pernikahan Dalam Kota'],
                        ['kode' => 6, 'nama' => 'Pernikahan Luar Kota'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function jenisList(): array
    {
        return array_keys(self::tree());
    }

    /**
     * @return array<int, string>
     */
    public static function kategoriList(string $jenis): array
    {
        return array_keys(self::tree()[$jenis] ?? []);
    }

    /**
     * @return array<int, string>
     */
    public static function absenList(string $jenis, string $kategori): array
    {
        return array_column(self::tree()[$jenis][$kategori]['items'] ?? [], 'nama');
    }

    public static function kodeOf(string $jenis, string $kategori, string $nama): ?int
    {
        foreach (self::tree()[$jenis][$kategori]['items'] ?? [] as $item) {
            if ($item['nama'] === $nama) {
                return $item['kode'];
            }
        }

        return null;
    }

    /**
     * Label ringkas yang disimpan ke kolom lama `jenis_cuti` (dipakai laporan, admin, Google Sheets).
     */
    public static function label(string $jenis, string $kategori): string
    {
        return $jenis === self::CUTI ? $kategori : "Izin {$kategori}";
    }

    public static function potongKuota(string $kategori): bool
    {
        return in_array($kategori, self::KATEGORI_POTONG_KUOTA, true);
    }
}
