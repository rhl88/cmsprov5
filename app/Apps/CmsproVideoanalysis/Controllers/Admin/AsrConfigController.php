<?php

namespace App\Apps\CmsproVideoanalysis\Controllers\Admin;

use App\Apps\CmsproVideoanalysis\Models\AsrConfig;
use App\Apps\CmsproVideoanalysis\Services\AsrService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * ASR 配置控制器
 *
 * 提供独立配置页，可视化修改 ASR 参数、切换模型、查看运行状态，
 * 配置持久化到 app_cmspro_videoanalysis_asr_configs 表并同步到 Python 服务。
 */
class AsrConfigController extends Controller
{
    /**
     * 可选模型列表
     */
    protected array $modelList = ['tiny', 'base', 'small', 'medium', 'large-v3'];

    /**
     * ASR 配置页面
     */
    public function index(AsrService $asrService)
    {
        $dbConfig = AsrConfig::getSingleton();
        $runningConfig = $asrService->getRunningConfig();
        $status = $asrService->getStatus();

        return view('cmspro.videoanalysis::Admin.asr.index', [
            'dbConfig'      => $dbConfig,
            'runningConfig' => $runningConfig ?: [],
            'status'        => $status ?: [],
            'modelList'     => $this->modelList,
        ]);
    }

    /**
     * 获取当前配置（API）
     */
    public function show()
    {
        $config = AsrConfig::getSingleton();
        return response()->json([
            'code'    => 0,
            'message' => 'success',
            'data'    => $config,
        ]);
    }

    /**
     * 保存配置并同步到 Python 服务
     */
    public function save(Request $request)
    {
        $data = $request->validate([
            'api_url'    => 'required|string|max:500',
            'model_name' => 'required|string|max:50',
            'vad_filter' => 'nullable|boolean',
            'beam_size'  => 'required|integer|min:1|max:10',
            'language'   => 'required|string|max:10',
            'timeout'    => 'required|integer|min:10|max:3600',
        ]);

        $config = AsrConfig::getSingleton();
        $oldModel = $config->model_name;

        $config->update([
            'api_url'    => $data['api_url'],
            'model_name' => $data['model_name'],
            'vad_filter' => !empty($data['vad_filter']),
            'beam_size'  => (int) $data['beam_size'],
            'language'   => $data['language'],
            'timeout'    => (int) $data['timeout'],
        ]);

        // 重新构建 AsrService 实例，确保用最新的 api_url 做同步
        $asrService = app(AsrService::class);
        $syncMessages = [];

        $paramResult = $asrService->updateParam([
            'vad_filter' => !empty($data['vad_filter']),
            'beam_size'  => (int) $data['beam_size'],
        ]);
        $syncMessages[] = $paramResult ? '推理参数已同步' : '推理参数同步失败（服务不可达）';

        if ($oldModel !== $data['model_name']) {
            $modelResult = $asrService->switchModel($data['model_name']);
            $syncMessages[] = $modelResult ? '模型已切换' : '模型切换失败（服务不可达）';
        }

        return response()->json([
            'code'    => 0,
            'message' => '配置已保存，' . implode('；', $syncMessages),
            'data'    => $config->fresh(),
        ]);
    }

    /**
     * 获取 Python 服务实时状态
     */
    public function status(AsrService $asrService)
    {
        $status = $asrService->getStatus();
        if (!$status) {
            return response()->json([
                'code'    => 1,
                'message' => 'ASR服务不可达',
                'data'    => null,
            ]);
        }
        return response()->json([
            'code'    => 0,
            'message' => 'success',
            'data'    => $status,
        ]);
    }

    /**
     * 测试连接
     */
    public function test(AsrService $asrService)
    {
        $status = $asrService->getStatus();
        if (!$status) {
            return response()->json([
                'code'    => 1,
                'message' => '连接失败，ASR服务不可达',
                'data'    => null,
            ]);
        }
        return response()->json([
            'code'    => 0,
            'message' => '连接成功',
            'data'    => $status,
        ]);
    }
}
