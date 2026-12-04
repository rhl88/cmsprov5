<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 存量库补齐图片允许扩展名：webp、svg。
 *
 * 背景：
 * - 附件上传前端支持 WebP 压缩后，服务端白名单必须包含 webp，否则压缩结果会被 validateFile 拒绝；
 * - SVG 作为矢量图（Logo、图标）纳入图片类型，交由附件库统一管理。
 *
 * 落地分工：
 * - 全新安装由 database/seeders/ConfigItemSeeder.php 写入默认值；
 * - 已安装环境由本迁移更新 config_items 存量记录。
 *
 * 合并策略：在保留管理员已自定义扩展名的前提下补齐，不做整串覆盖，
 * 避免把 tiff、ico 等自行添加的格式冲掉；标准库上结果即 jpg,jpeg,png,gif,bmp,webp,svg。
 *
 * 幂等性：目标扩展名全部存在时不做任何写入，可重复执行。
 */
return new class extends Migration
{
    /** 必须存在的扩展名（数组顺序即默认展示顺序） */
    private const REQUIRED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'svg'];

    public function up(): void
    {
        $this->ensureExtensions(self::REQUIRED_EXTENSIONS);
    }

    public function down(): void
    {
        // 回滚只移除本次明确新增的 svg；webp 是前端压缩功能依赖，保留
        $this->removeExtensions(['svg']);
    }

    /**
     * 补齐缺失扩展名（保留已有项与顺序，缺失项追加到末尾）
     */
    private function ensureExtensions(array $required): void
    {
        if (! Schema::hasTable('config_items')) {
            return;
        }

        $row = DB::table('config_items')->where('code', 'upload_image_extensions')->first();
        if (! $row) {
            // 配置项不存在时交给 Seeder 或后台处理，迁移不凭空插入记录
            return;
        }

        $current = $this->parseExtensions((string) $row->value);
        $missing = array_values(array_diff($required, $current));

        if ($missing === []) {
            return;
        }

        $this->writeValue((int) $row->id, implode(',', array_merge($current, $missing)));
    }

    /**
     * 移除指定扩展名（用于回滚）
     */
    private function removeExtensions(array $targets): void
    {
        if (! Schema::hasTable('config_items')) {
            return;
        }

        $row = DB::table('config_items')->where('code', 'upload_image_extensions')->first();
        if (! $row) {
            return;
        }

        $current = $this->parseExtensions((string) $row->value);
        $kept = array_values(array_diff($current, $targets));

        if ($kept === $current) {
            return;
        }

        $this->writeValue((int) $row->id, implode(',', $kept));
    }

    private function writeValue(int $id, string $value): void
    {
        DB::table('config_items')
            ->where('id', $id)
            ->update([
                'value' => $value,
                'update_time' => now()->format('Y-m-d H:i:s'),
            ]);
    }

    /**
     * 解析为小写、去空白、去重的扩展名数组
     */
    private function parseExtensions(string $value): array
    {
        $extensions = [];

        foreach (explode(',', $value) as $item) {
            $item = strtolower(trim($item));

            if ($item !== '' && ! in_array($item, $extensions, true)) {
                $extensions[] = $item;
            }
        }

        return $extensions;
    }
};
