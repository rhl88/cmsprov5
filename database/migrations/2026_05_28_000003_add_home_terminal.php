<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('admin_menu_terminals')->where('type', 'home')->exists();

        if (!$exists) {
            DB::table('admin_menu_terminals')->insert([
                'type' => 'home',
                'name' => '官网前端',
                'description' => '官网前端导航菜单',
                'sort' => 3,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $parentExists = DB::table('admin_menus')
            ->where('terminal_type', 'home')
            ->where('parent_id', 0)
            ->where('name', '官网导航')
            ->exists();

        if (!$parentExists) {
            $parentId = DB::table('admin_menus')->insertGetId([
                'parent_id' => 0,
                'name' => '官网导航',
                'icon' => 'layui-icon-website',
                'path' => '',
                'component' => '',
                'permission_code' => '',
                'type' => 1,
                'visible' => 1,
                'sort' => 1,
                'status' => 1,
                'terminal_type' => 'home',
                'app_id' => null,
                'create_time' => now(),
                'update_time' => now(),
            ]);

            $menus = [
                ['name' => '首页', 'icon' => 'layui-icon-home', 'path' => '/', 'sort' => 1],
                ['name' => '系统介绍', 'icon' => 'layui-icon-about', 'path' => '/about', 'sort' => 2],
                ['name' => '新闻中心', 'icon' => 'layui-icon-notice', 'path' => '/news', 'sort' => 3],
                ['name' => '授权查询', 'icon' => 'layui-icon-auz', 'path' => '/license', 'sort' => 4],
                ['name' => '应用展示', 'icon' => 'layui-icon-app', 'path' => '/apps', 'sort' => 5],
                ['name' => '帮助中心', 'icon' => 'layui-icon-help', 'path' => '/help', 'sort' => 6],
            ];

            foreach ($menus as $menu) {
                $menuExists = DB::table('admin_menus')
                    ->where('terminal_type', 'home')
                    ->where('path', $menu['path'])
                    ->exists();

                if (!$menuExists) {
                    DB::table('admin_menus')->insert([
                        'parent_id' => $parentId,
                        'name' => $menu['name'],
                        'icon' => $menu['icon'],
                        'path' => $menu['path'],
                        'component' => '',
                        'permission_code' => '',
                        'type' => 2,
                        'visible' => 1,
                        'sort' => $menu['sort'],
                        'status' => 1,
                        'terminal_type' => 'home',
                        'app_id' => null,
                        'create_time' => now(),
                        'update_time' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        DB::table('admin_menus')->where('terminal_type', 'home')->delete();
        DB::table('admin_menu_terminals')->where('type', 'home')->delete();
    }
};
