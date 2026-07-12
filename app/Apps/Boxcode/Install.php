<?php

namespace App\Apps\Boxcode;

use App\Apps\Boxcode\Models\Category;
use App\Apps\Boxcode\Models\FilterOption;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->seedCategories();
        $this->seedFilterOptions();
    }

    public function uninstall(): void
    {
        $this->rollbackMigrations();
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
                        'app' => 'boxcode',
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
                    Log::error('Boxcode迁移回滚失败', [
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function seedCategories(): void
    {
        $categories = [
            ['name' => 'PC端', 'slug' => 'pc', 'platform' => 'pc', 'icon' => 'fa fa-desktop', 'sort_order' => 1],
            ['name' => '移动端', 'slug' => 'mobile', 'platform' => 'mobile', 'icon' => 'fa fa-mobile', 'sort_order' => 2],
            ['name' => 'Web应用', 'slug' => 'web', 'platform' => 'web', 'icon' => 'fa fa-globe', 'sort_order' => 3],
            ['name' => '其他', 'slug' => 'other', 'platform' => 'other', 'icon' => 'fa fa-ellipsis-h', 'sort_order' => 4],
        ];

        foreach ($categories as $cat) {
            Category::firstOrCreate(['slug' => $cat['slug']], $cat);
        }
    }

    protected function seedFilterOptions(): void
    {
        $options = [
            ['name' => 'Windows', 'slug' => 'windows', 'group' => 'os', 'sort_order' => 1],
            ['name' => 'macOS', 'slug' => 'macos', 'group' => 'os', 'sort_order' => 2],
            ['name' => 'Linux', 'slug' => 'linux', 'group' => 'os', 'sort_order' => 3],
            ['name' => 'Android', 'slug' => 'android', 'group' => 'os', 'sort_order' => 4],
            ['name' => 'iOS', 'slug' => 'ios', 'group' => 'os', 'sort_order' => 5],
            ['name' => 'HarmonyOS', 'slug' => 'harmonyos', 'group' => 'os', 'sort_order' => 6],
            ['name' => 'PHP', 'slug' => 'php', 'group' => 'language', 'sort_order' => 1],
            ['name' => 'JavaScript', 'slug' => 'javascript', 'group' => 'language', 'sort_order' => 2],
            ['name' => 'Python', 'slug' => 'python', 'group' => 'language', 'sort_order' => 3],
            ['name' => 'Java', 'slug' => 'java', 'group' => 'language', 'sort_order' => 4],
            ['name' => 'Go', 'slug' => 'go', 'group' => 'language', 'sort_order' => 5],
            ['name' => 'Rust', 'slug' => 'rust', 'group' => 'language', 'sort_order' => 6],
            ['name' => 'C++', 'slug' => 'cpp', 'group' => 'language', 'sort_order' => 7],
            ['name' => 'C#', 'slug' => 'csharp', 'group' => 'language', 'sort_order' => 8],
            ['name' => 'MySQL', 'slug' => 'mysql', 'group' => 'database', 'sort_order' => 1],
            ['name' => 'PostgreSQL', 'slug' => 'postgresql', 'group' => 'database', 'sort_order' => 2],
            ['name' => 'MongoDB', 'slug' => 'mongodb', 'group' => 'database', 'sort_order' => 3],
            ['name' => 'Redis', 'slug' => 'redis', 'group' => 'database', 'sort_order' => 4],
            ['name' => 'SQLite', 'slug' => 'sqlite', 'group' => 'database', 'sort_order' => 5],
        ];

        foreach ($options as $opt) {
            FilterOption::firstOrCreate(
                ['slug' => $opt['slug'], 'group' => $opt['group']],
                $opt
            );
        }
    }
}
