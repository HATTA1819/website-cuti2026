<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

#[Signature('backup:database')]
#[Description('Backup database dan foto profil pegawai ke folder backup, lalu hapus backup lama')]
class BackupDatabase extends Command
{
    public function handle(): int
    {
        $backupPath = rtrim((string) config('backup.path'), '\\/');
        File::ensureDirectoryExists($backupPath);

        $stamp = now()->format('Ymd-His');

        try {
            $databaseFile = $this->backupDatabase($backupPath, $stamp);
            $this->info("Database: {$databaseFile}");

            $photosFile = $this->backupPhotos($backupPath, $stamp);
            $this->info($photosFile ? "Foto profil: {$photosFile}" : 'Foto profil: tidak ada file untuk dibackup.');
        } catch (RuntimeException $e) {
            $this->error('Backup gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $deleted = $this->pruneOldBackups($backupPath, (int) config('backup.keep_days'));
        $this->info("Backup lama dihapus: {$deleted} file.");

        return self::SUCCESS;
    }

    private function backupDatabase(string $backupPath, string $stamp): string
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}");

        return match ($config['driver'] ?? null) {
            'mysql', 'mariadb' => $this->dumpMysql($config, "{$backupPath}/db-{$stamp}.sql.gz"),
            'sqlite' => $this->copySqlite($config, "{$backupPath}/db-{$stamp}.sqlite"),
            default => throw new RuntimeException("Driver database [{$connection}] belum didukung."),
        };
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function dumpMysql(array $config, string $target): string
    {
        // Password ditulis ke file opsi sementara agar tidak terlihat di daftar proses Windows
        $optionsFile = tempnam(sys_get_temp_dir(), 'mysqldump');
        file_put_contents($optionsFile, implode("\n", [
            '[client]',
            'user="'.addslashes((string) $config['username']).'"',
            'password="'.addslashes((string) $config['password']).'"',
            'host="'.addslashes((string) $config['host']).'"',
            'port='.(int) $config['port'],
        ]));

        try {
            $result = Process::timeout(600)->run([
                (string) config('backup.mysqldump'),
                '--defaults-extra-file='.$optionsFile,
                '--single-transaction',
                '--routines',
                '--default-character-set=utf8mb4',
                (string) $config['database'],
            ]);
        } finally {
            @unlink($optionsFile);
        }

        if ($result->failed()) {
            throw new RuntimeException(trim($result->errorOutput()) ?: 'mysqldump gagal dijalankan.');
        }

        file_put_contents($target, gzencode($result->output(), 9));

        return $target;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function copySqlite(array $config, string $target): string
    {
        $source = (string) $config['database'];

        if ($source === ':memory:' || ! is_file($source)) {
            throw new RuntimeException('File database SQLite tidak ditemukan.');
        }

        File::copy($source, $target);

        return $target;
    }

    private function backupPhotos(string $backupPath, string $stamp): ?string
    {
        $source = Storage::disk('public')->path('');
        $files = is_dir($source) ? File::allFiles($source) : [];

        if ($files === []) {
            return null;
        }

        $target = "{$backupPath}/foto-{$stamp}.zip";
        $zip = new ZipArchive;

        if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Tidak bisa membuat file {$target}.");
        }

        foreach ($files as $file) {
            $zip->addFile($file->getPathname(), str_replace('\\', '/', $file->getRelativePathname()));
        }

        $zip->close();

        return $target;
    }

    private function pruneOldBackups(string $backupPath, int $keepDays): int
    {
        $threshold = now()->subDays($keepDays)->getTimestamp();
        $deleted = 0;

        foreach (File::files($backupPath) as $file) {
            $isBackup = preg_match('/^(db|foto)-\d{8}-\d{6}\./', $file->getFilename()) === 1;

            if ($isBackup && $file->getMTime() < $threshold) {
                File::delete($file->getPathname());
                $deleted++;
            }
        }

        return $deleted;
    }
}
