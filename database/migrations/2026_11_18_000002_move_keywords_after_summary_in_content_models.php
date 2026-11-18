<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 修复存量内容模型字段配置：将「关键词」移动到「摘要」之后。
 *
 * 背景：关键词作为后加的公共字段，历史模型打开设计器时会被追加到字段末尾，
 * 不符合「默认在摘要下面」的展示顺序；此处按幂等方式纠正已保存的配置。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('content_models')) {
            return;
        }

        DB::table('content_models')->chunkById(100, function ($models) {
            foreach ($models as $model) {
                $this->moveKeywordsAfterSummary((int) $model->id, $model->field_config);
            }
        });
    }

    public function down(): void
    {
        // 字段排序属于展示配置修复，无需回滚
    }

    private function moveKeywordsAfterSummary(int $modelId, ?string $fieldConfig): void
    {
        $config = json_decode((string) $fieldConfig, true);
        if (!is_array($config) || !isset($config['fields']) || !is_array($config['fields'])) {
            return;
        }

        $fields = $config['fields'];
        $keywordsIndex = null;
        $summaryIndex = null;
        foreach ($fields as $index => $field) {
            $key = $field['key'] ?? '';
            if ($key === 'keywords') {
                $keywordsIndex = $index;
            } elseif ($key === 'summary') {
                $summaryIndex = $index;
            }
        }

        // 缺少关键词或摘要、或关键词已紧邻摘要下方时无需处理（幂等）
        if ($keywordsIndex === null || $summaryIndex === null || $keywordsIndex === $summaryIndex + 1) {
            return;
        }

        $keywords = $fields[$keywordsIndex];
        array_splice($fields, $keywordsIndex, 1);

        $summaryIndex = null;
        foreach ($fields as $index => $field) {
            if (($field['key'] ?? '') === 'summary') {
                $summaryIndex = $index;
                break;
            }
        }
        if ($summaryIndex === null) {
            return;
        }

        array_splice($fields, $summaryIndex + 1, 0, [$keywords]);
        foreach ($fields as $index => $field) {
            $fields[$index]['order'] = $index;
        }

        $config['fields'] = $fields;
        DB::table('content_models')
            ->where('id', $modelId)
            ->update(['field_config' => json_encode($config)]);
    }
};