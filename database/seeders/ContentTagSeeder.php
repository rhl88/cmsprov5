<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ContentTagSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('content_tags')) {
            return;
        }

        $now = now();

        $presets = [
            // 渠道
            ['type' => 'channel', 'name' => 'PC站'],
            ['type' => 'channel', 'name' => '手机站'],
            ['type' => 'channel', 'name' => '微信'],
            ['type' => 'channel', 'name' => 'APP'],
            ['type' => 'channel', 'name' => '小程序'],
            // 推荐位
            ['type' => 'recommend', 'name' => '首页推荐'],
            ['type' => 'recommend', 'name' => '头条'],
            ['type' => 'recommend', 'name' => '精选'],
            ['type' => 'recommend', 'name' => '置顶'],
        ];

        $sort = 0;
        foreach ($presets as $preset) {
            // 不存在才插入：保留用户对预置项的排序/说明/状态修改
            $exists = DB::table('content_tags')
                ->where('type', $preset['type'])
                ->where('name', $preset['name'])
                ->exists();

            if ($exists) {
                $sort++;
                continue;
            }

            DB::table('content_tags')->insert([
                'type' => $preset['type'],
                'name' => $preset['name'],
                'description' => null,
                'sort' => $sort,
                'status' => 1,
                'create_time' => $now,
                'update_time' => $now,
            ]);
            $sort++;
        }
    }
}
