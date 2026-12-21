<?php

namespace App\Console\Commands;

use App\Models\AdminMenu;
use App\Services\AppInstallerService;
use Illuminate\Console\Command;

class AppInstallCommand extends Command
{
    protected $signature = 'app:install
                            {app_id : 应用ID}
                            {--parent= : admin 终端顶级菜单挂载位置（菜单ID、菜单名称或菜单路径），不传则挂载为顶级菜单}';

    protected $description = '从本地目录安装应用';

    public function handle(AppInstallerService $installer): int
    {
        $appId = $this->argument('app_id');

        // 解析顶级菜单挂载位置（与前端安装弹窗选择的「顶级分类」等价）
        $parentMenuIds = [];
        if ($parent = trim((string) $this->option('parent'))) {
            $menu = null;

            if (is_numeric($parent)) {
                $menu = AdminMenu::find((int) $parent);
            }

            if (! $menu && str_starts_with($parent, '/')) {
                $menu = AdminMenu::where('path', $parent)->where('terminal_type', 'admin')->first();
            }

            if (! $menu) {
                $menu = AdminMenu::where('name', $parent)->where('terminal_type', 'admin')->first();
            }

            if (! $menu) {
                $this->error("顶级菜单不存在：{$parent}");

                return self::FAILURE;
            }

            $parentMenuIds = ['admin' => $menu->id];
        }

        $this->info("正在从本地安装应用：{$appId}");

        try {
            $result = $installer->installFromLocal($appId, $parentMenuIds);
        } catch (\Throwable $e) {
            $this->error("安装失败：{$e->getMessage()}");

            return self::FAILURE;
        }

        if (($result['code'] ?? -1) === 0) {
            $this->info($result['message'] ?? '安装成功');

            return self::SUCCESS;
        }

        $this->error($result['message'] ?? '安装失败');

        return self::FAILURE;
    }
}
