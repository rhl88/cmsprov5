<?php

namespace App\Apps\CmsproAistock\Controllers\Admin;

use App\Apps\CmsproAistock\Models\AiProfile;
use App\Apps\CmsproAistock\Services\AiService;
use App\Apps\CmsproTaskmgr\Models\Task as TaskmgrTask;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * 系统配置控制器
 */
class ConfigController extends Controller
{
    public function index()
    {
        return view('aistock::Admin.config.index');
    }

    /**
     * 获取配置
     */
    public function show()
    {
        $configCodes = [
            'ai_provider',
            'ai_base_url',
            'ai_api_key',
            'ai_model',
            'ai_temperature',
            'pool_max_size',
            'alert_monitor_enabled',
            'data_retention_days',
            'auto_publish_summary',
        ];

        $configs = [];
        foreach ($configCodes as $code) {
            $fullCode = 'app_cmspro_aistock_' . $code;
            $value = DB::table('config_items')->where('code', $fullCode)->value('value');
            // API Key 脱敏显示
            if ($code === 'ai_api_key' && !empty($value)) {
                $value = str_repeat('*', max(0, strlen($value) - 4)) . substr($value, -4);
            }
            $configs[$code] = $value ?? '';
        }

        return response()->json(['code' => 0, 'message' => 'success', 'data' => $configs]);
    }

    /**
     * 更新配置
     */
    public function update(Request $request)
    {
        $configCodes = [
            'ai_provider',
            'ai_base_url',
            'ai_api_key',
            'ai_model',
            'ai_temperature',
            'pool_max_size',
            'alert_monitor_enabled',
            'data_retention_days',
            'auto_publish_summary',
        ];

        try {
            foreach ($configCodes as $code) {
                if (!$request->has($code)) {
                    continue;
                }

                $value = $request->input($code);
                // 脱敏的API Key不更新
                if ($code === 'ai_api_key' && is_string($value) && str_starts_with($value, '****')) {
                    continue;
                }

                $fullCode = 'app_cmspro_aistock_' . $code;
                DB::table('config_items')->updateOrInsert(
                    ['code' => $fullCode],
                    ['value' => $value, 'update_time' => now()]
                );
            }

            return response()->json(['code' => 0, 'message' => '保存成功']);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * 导入定时任务到任务管理应用
     */
    public function importTasks()
    {
        // 检查任务管理应用是否已安装
        if (!class_exists(TaskmgrTask::class)) {
            return response()->json(['code' => 400, 'message' => '任务管理应用未安装，请先安装 cmspro.taskmgr'], 400);
        }

        $tasks = [
            [
                'name' => 'AI选股-数据采集',
                'type' => TaskmgrTask::TYPE_ARTISAN,
                'command' => 'aistock:crawl',
                'cron_expression' => '*/5 * * * *',
                'status' => TaskmgrTask::STATUS_ENABLED,
                'without_overlapping' => 1,
                'timeout' => 300,
                'description' => '每5分钟检查各平台是否到达采集间隔，到达则执行数据采集',
            ],
            [
                'name' => 'AI选股-热点分析',
                'type' => TaskmgrTask::TYPE_ARTISAN,
                'command' => 'aistock:analyze-hot',
                'cron_expression' => '0 */2 * * *',
                'status' => TaskmgrTask::STATUS_ENABLED,
                'without_overlapping' => 1,
                'timeout' => 600,
                'description' => '每2小时对未分析的原始数据调用AI提取热点',
            ],
            [
                'name' => 'AI选股-个股池更新',
                'type' => TaskmgrTask::TYPE_ARTISAN,
                'command' => 'aistock:update-pool',
                'cron_expression' => '0 8 * * *',
                'status' => TaskmgrTask::STATUS_ENABLED,
                'without_overlapping' => 1,
                'timeout' => 600,
                'description' => '每日8:00根据今日热点AI推荐个股，更新个股池',
            ],
            [
                'name' => 'AI选股-异动监控',
                'type' => TaskmgrTask::TYPE_ARTISAN,
                'command' => 'aistock:monitor-alert',
                'cron_expression' => '*/5 9-11,13-15 * * 1-5',
                'status' => TaskmgrTask::STATUS_ENABLED,
                'without_overlapping' => 1,
                'timeout' => 300,
                'description' => '交易日9:25-11:35、12:55-15:05每5分钟监控个股池中个股的盘中异动',
            ],
            [
                'name' => 'AI选股-午盘总结',
                'type' => TaskmgrTask::TYPE_ARTISAN,
                'command' => 'aistock:daily-summary',
                'cron_expression' => '30 11 * * 1-5',
                'status' => TaskmgrTask::STATUS_ENABLED,
                'without_overlapping' => 1,
                'timeout' => 600,
                'description' => '交易日11:30 AI生成当日午盘分析报告',
            ],
            [
                'name' => 'AI选股-数据清理',
                'type' => TaskmgrTask::TYPE_ARTISAN,
                'command' => 'aistock:cleanup',
                'cron_expression' => '0 3 * * *',
                'status' => TaskmgrTask::STATUS_ENABLED,
                'without_overlapping' => 0,
                'timeout' => 300,
                'description' => '每日凌晨3:00清理过期原始数据和采集日志',
            ],
        ];

        $imported = 0;
        $skipped = 0;

        foreach ($tasks as $task) {
            $exists = TaskmgrTask::where('command', $task['command'])->exists();
            if ($exists) {
                $skipped++;
                continue;
            }

            TaskmgrTask::create($task);
            $imported++;
        }

        $message = sprintf('导入完成：新增 %d 个，跳过 %d 个（已存在）', $imported, $skipped);
        return response()->json(['code' => 0, 'message' => $message, 'data' => ['imported' => $imported, 'skipped' => $skipped]]);
    }

    /**
     * AI使用统计
     */
    public function aiUsageStats()
    {
        $days = (int) request('days', 30);
        return response()->json(['code' => 0, 'data' => AiService::getUsageStats($days)]);
    }

    // ==================== AI配置档案 CRUD ====================

    /**
     * 获取配置档案列表
     */
    public function profileList()
    {
        $profiles = AiProfile::orderByDesc('is_active')->orderByDesc('id')->get();
        // API Key 脱敏
        $profiles->each(function ($p) {
            if (!empty($p->api_key) && strlen($p->api_key) > 4) {
                $p->api_key_masked = str_repeat('*', max(0, strlen($p->api_key) - 4)) . substr($p->api_key, -4);
            } else {
                $p->api_key_masked = $p->api_key;
            }
        });
        return response()->json(['code' => 0, 'data' => $profiles]);
    }

    /**
     * 新增配置档案
     */
    public function profileStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'provider' => 'required|string|max:50',
            'base_url' => 'required|string|max:255',
            'api_key' => 'required|string|max:255',
            'model' => 'required|string|max:100',
            'temperature' => 'nullable|numeric|between:0,2',
        ]);

        // 检查是否已有激活配置，若无则自动激活
        $hasActive = AiProfile::where('is_active', 1)->exists();

        $profile = AiProfile::create([
            'name' => $validated['name'],
            'provider' => $validated['provider'],
            'base_url' => $validated['base_url'],
            'api_key' => $validated['api_key'],
            'model' => $validated['model'],
            'temperature' => (float) ($validated['temperature'] ?? 0.7),
            'is_active' => $hasActive ? 0 : 1,
            'status' => 1,
        ]);

        return response()->json(['code' => 0, 'message' => '保存成功', 'data' => ['id' => $profile->id]]);
    }

    /**
     * 更新配置档案
     */
    public function profileUpdate(Request $request, $id)
    {
        $profile = AiProfile::find($id);
        if (!$profile) {
            return response()->json(['code' => 404, 'message' => '配置不存在'], 404);
        }

        $validated = $request->validate([
            'name' => 'nullable|string|max:50',
            'provider' => 'nullable|string|max:50',
            'base_url' => 'nullable|string|max:255',
            'api_key' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:100',
            'temperature' => 'nullable|numeric|between:0,2',
        ]);

        // API Key 脱敏值不更新
        if (isset($validated['api_key']) && is_string($validated['api_key']) && str_starts_with($validated['api_key'], '****')) {
            unset($validated['api_key']);
        }

        foreach ($validated as $key => $value) {
            if ($value !== null) {
                if ($key === 'temperature') {
                    $profile->$key = (float) $value;
                } else {
                    $profile->$key = $value;
                }
            }
        }
        $profile->save();

        return response()->json(['code' => 0, 'message' => '更新成功']);
    }

    /**
     * 切换激活配置
     */
    public function profileActivate($id)
    {
        $profile = AiProfile::find($id);
        if (!$profile) {
            return response()->json(['code' => 404, 'message' => '配置不存在'], 404);
        }
        if ($profile->status !== 1) {
            return response()->json(['code' => 400, 'message' => '该配置已禁用，请先启用'], 400);
        }
        $profile->activate();
        return response()->json(['code' => 0, 'message' => '已切换为当前配置']);
    }

    /**
     * 删除配置档案（不允许删除正在使用的）
     */
    public function profileDestroy($id)
    {
        $profile = AiProfile::find($id);
        if (!$profile) {
            return response()->json(['code' => 404, 'message' => '配置不存在'], 404);
        }
        if ($profile->is_active === 1) {
            return response()->json(['code' => 400, 'message' => '不能删除当前正在使用的配置，请先切换到其他配置'], 400);
        }
        $profile->delete();
        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 启用/禁用配置
     */
    public function profileToggleStatus($id)
    {
        $profile = AiProfile::find($id);
        if (!$profile) {
            return response()->json(['code' => 404, 'message' => '配置不存在'], 404);
        }
        if ($profile->is_active === 1 && $profile->status === 1) {
            return response()->json(['code' => 400, 'message' => '不能禁用当前正在使用的配置'], 400);
        }
        $profile->update(['status' => $profile->status === 1 ? 0 : 1]);
        return response()->json(['code' => 0, 'message' => $profile->status === 1 ? '已启用' : '已禁用']);
    }
}
