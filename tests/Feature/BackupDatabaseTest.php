<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupDatabaseTest extends TestCase
{
    private string $backupPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->backupPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'webcuti-backup-'.uniqid();
        config(['backup.path' => $this->backupPath, 'backup.keep_days' => 30]);

        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->backupPath);

        parent::tearDown();
    }

    private function useMysql(): void
    {
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.port' => 3306,
            'database.connections.mysql.database' => 'webcuti',
            'database.connections.mysql.username' => 'webcuti',
            'database.connections.mysql.password' => 'rahasia-db',
            'backup.mysqldump' => 'C:\\MariaDB\\bin\\mysqldump.exe',
        ]);
    }

    public function test_mysql_database_is_dumped_and_compressed_without_password_in_command(): void
    {
        $this->useMysql();
        Process::fake(['*' => Process::result(output: '-- dump webcuti')]);

        $this->artisan('backup:database')->assertSuccessful();

        Process::assertRan(function (PendingProcess $process) {
            $command = implode(' ', (array) $process->command);

            return str_contains($command, 'mysqldump.exe')
                && str_contains($command, '--single-transaction')
                && str_contains($command, 'webcuti')
                && ! str_contains($command, 'rahasia-db');
        });

        $files = File::glob($this->backupPath.'/db-*.sql.gz');
        $this->assertCount(1, $files);
        $this->assertSame('-- dump webcuti', trim(gzdecode(file_get_contents($files[0]))));
    }

    public function test_command_fails_when_mysqldump_fails(): void
    {
        $this->useMysql();
        Process::fake(['*' => Process::result(errorOutput: 'Access denied', exitCode: 2)]);

        $this->artisan('backup:database')->assertFailed();

        $this->assertEmpty(File::glob($this->backupPath.'/db-*'));
    }

    public function test_sqlite_database_file_is_copied(): void
    {
        $sqlite = $this->backupPath.'-source.sqlite';
        file_put_contents($sqlite, 'sqlite-data');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $sqlite]);

        $this->artisan('backup:database')->assertSuccessful();

        $files = File::glob($this->backupPath.'/db-*.sqlite');
        $this->assertCount(1, $files);
        $this->assertSame('sqlite-data', file_get_contents($files[0]));

        @unlink($sqlite);
    }

    public function test_profile_photos_are_zipped(): void
    {
        $this->useMysql();
        Process::fake(['*' => Process::result(output: '-- dump')]);
        Storage::disk('public')->putFileAs('foto-profil', UploadedFile::fake()->image('budi.jpg'), 'budi.jpg');

        $this->artisan('backup:database')->assertSuccessful();

        $zips = File::glob($this->backupPath.'/foto-*.zip');
        $this->assertCount(1, $zips);

        $zip = new \ZipArchive;
        $zip->open($zips[0]);
        $this->assertNotFalse($zip->locateName('foto-profil/budi.jpg'));
        $zip->close();
    }

    public function test_backups_older_than_retention_are_deleted(): void
    {
        $this->useMysql();
        Process::fake(['*' => Process::result(output: '-- dump')]);
        File::ensureDirectoryExists($this->backupPath);

        $old = $this->backupPath.'/db-20200101-010000.sql.gz';
        $recent = $this->backupPath.'/db-20991231-010000.sql.gz';
        $other = $this->backupPath.'/catatan.txt';
        foreach ([$old, $recent, $other] as $file) {
            file_put_contents($file, 'x');
        }
        touch($old, now()->subDays(31)->getTimestamp());
        touch($other, now()->subDays(31)->getTimestamp());

        $this->artisan('backup:database')->assertSuccessful();

        $this->assertFileDoesNotExist($old);
        $this->assertFileExists($recent);
        $this->assertFileExists($other);
    }

    public function test_backup_is_scheduled_daily(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('backup:database')->assertSuccessful();
    }
}
