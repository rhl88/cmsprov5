<?php

namespace App\Apps\Versionsvr;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
class Install
{
    public function install(): void
    {
        $packagesDir = storage_path('app_versionsvr/packages');
        if (!File::isDirectory($packagesDir)) {
            File::makeDirectory($packagesDir, 0755, true);
        }

        $tempDir = storage_path('app_versionsvr/temp');
        if (!File::isDirectory($tempDir)) {
            File::makeDirectory($tempDir, 0755, true);
        }

        $this->runMigrations();
    }

    public function uninstall(): void
    {
        $this->rollbackMigrations();

        $packagesDir = storage_path('app_versionsvr/packages');
        if (File::isDirectory($packagesDir)) {
            File::deleteDirectory($packagesDir);
        }

        $tempDir = storage_path('app_versionsvr/temp');
        if (File::isDirectory($tempDir)) {
            File::deleteDirectory($tempDir);
        }

        $baseDir = storage_path('app_versionsvr');
        if (File::isDirectory($baseDir) && empty(File::allFiles($baseDir)) && empty(File::directories($baseDir))) {
            File::deleteDirectory($baseDir);
        }
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
    }

    protected function runMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach ($migrationFiles as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'up')) {
                try {
                    $migration->up();

                    DB::table('migrations')->insert([
                        'migration' => $migrationName,
                        'batch' => DB::table('migrations')->max('batch') + 1,
                    ]);
                } catch (\Throwable $e) {
                    Log::error('应用迁移执行失败', [
                        'app' => 'versionsvr',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function rollbackMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach (array_reverse($migrationFiles) as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (!DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'down')) {
                try {
                    $migration->down();

                    DB::table('migrations')->where('migration', $migrationName)->delete();
                } catch (\Throwable $e) {
                    Log::error('Versionsvr迁移回滚失败', [
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }
}
