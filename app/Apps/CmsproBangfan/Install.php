<?php

namespace App\Apps\CmsproBangfan;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultData();
    }

    public function uninstall(): void
    {
        $this->rollbackMigrations();
        Cache::flush();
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
                    Log::error('邦.藩应用迁移执行失败', [
                        'app' => 'cmspro.bangfan',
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
                    Log::error('邦.藩应用迁移回滚失败', [
                        'app' => 'cmspro.bangfan',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function seedDefaultData(): void
    {
        // 检查是否已有数据
        if (DB::table('app_cmspro_bangfan_projects')->count() > 0) {
            return;
        }

        $projects = [
            [
                'name' => '码.邦',
                'pinyin' => 'mǎ · bāng',
                'domain' => 'ma.bang.fan',
                'tagline' => '全平台软件分发平台',
                'description' => '纯净分享，免费下载。覆盖 PC、移动、Web 全平台软件成品与源码，一处汇聚，全域可达。',
                'href' => 'https://ma.bang.fan',
                'icon' => 'Package',
                'platforms' => 'PC,移动,Web',
                'status' => 1,
                'featured' => 1,
                'sort' => 0,
            ],
            [
                'name' => '库.邦',
                'pinyin' => 'kù · bāng',
                'domain' => 'ku.bang.fan',
                'tagline' => '开源代码库导航',
                'description' => '精选开源项目索引，按语言、领域、热度分类检索，附 readme 速览与星标收藏。',
                'href' => 'https://ku.bang.fan',
                'icon' => 'Boxes',
                'platforms' => 'Web',
                'status' => 1,
                'featured' => 1,
                'sort' => 1,
            ],
            [
                'name' => '云.邦',
                'pinyin' => 'yún · bāng',
                'domain' => 'yun.bang.fan',
                'tagline' => '轻量云端存储',
                'description' => '极速上传下载，跨端同步，端到端加密。个人云盘的纯净之选，无广告无套路。',
                'href' => 'https://yun.bang.fan',
                'icon' => 'Cloud',
                'platforms' => 'PC,移动,Web',
                'status' => 1,
                'featured' => 0,
                'sort' => 2,
            ],
            [
                'name' => '笔.邦',
                'pinyin' => 'bǐ · bāng',
                'domain' => 'bi.bang.fan',
                'tagline' => '极简写作与笔记',
                'description' => '所思即所写，所写即所见。支持 Markdown、双链、本地优先，专注创作本身。',
                'href' => 'https://bi.bang.fan',
                'icon' => 'FileCode',
                'platforms' => 'PC,移动,Web',
                'status' => 1,
                'featured' => 0,
                'sort' => 3,
            ],
            [
                'name' => '图.邦',
                'pinyin' => 'tú · bāng',
                'domain' => 'tu.bang.fan',
                'tagline' => '极速图床与图库',
                'description' => '一键上传，秒得直链。支持拖拽、粘贴、批量，自动压缩与 CDN 加速，永久免费。',
                'href' => 'https://tu.bang.fan',
                'icon' => 'Image',
                'platforms' => 'Web',
                'status' => 1,
                'featured' => 0,
                'sort' => 4,
            ],
            [
                'name' => '音.邦',
                'pinyin' => 'yīn · bāng',
                'domain' => 'yin.bang.fan',
                'tagline' => '纯净音乐播放',
                'description' => '本地优先的音乐播放器，支持无损格式、歌词同步、智能歌单，筹备中。',
                'href' => '#',
                'icon' => 'Music',
                'platforms' => 'PC,移动',
                'status' => 0,
                'featured' => 0,
                'sort' => 5,
            ],
            [
                'name' => '书.邦',
                'pinyin' => 'shū · bāng',
                'domain' => 'shu.bang.fan',
                'tagline' => '电子书阅读',
                'description' => '极简电子书阅读器，支持 EPUB / PDF / TXT，跨端书签同步，筹备中。',
                'href' => '#',
                'icon' => 'BookOpen',
                'platforms' => 'PC,移动,Web',
                'status' => 0,
                'featured' => 0,
                'sort' => 6,
            ],
            [
                'name' => '坊.邦',
                'pinyin' => 'fāng · bāng',
                'domain' => 'fang.bang.fan',
                'tagline' => '创意工坊与作品集',
                'description' => '汇聚设计、摄影、写作等创作作品，构建个人数字工坊，筹备中。',
                'href' => '#',
                'icon' => 'Layers',
                'platforms' => 'Web',
                'status' => 0,
                'featured' => 0,
                'sort' => 7,
            ],
        ];

        foreach ($projects as $project) {
            DB::table('app_cmspro_bangfan_projects')->insert(array_merge($project, [
                'create_time' => now(),
                'update_time' => now(),
            ]));
        }
    }
}
