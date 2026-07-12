<?php

namespace App\Apps\CmsproAiproxy\Controllers\Admin;

use App\Apps\CmsproAiproxy\Services\AbilityService;
use App\Apps\CmsproAiproxy\Services\ChannelService;
use App\Apps\CmsproAiproxy\Services\CircuitBreakerService;
use App\Apps\CmsproAiproxy\Models\Channel;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ChannelController extends Controller
{
    protected $service;

    public function __construct(ChannelService $service) { $this->service = $service; }

    public function index(Request $request) { return response()->json($this->service->getList($request->all())); }
    public function show(int $id) { return response()->json($this->service->find($id)); }
    public function models(int $id) { return response()->json($this->service->getModels($id)); }
    public function store(Request $request) { return response()->json($this->service->create($request->all())); }
    public function update(Request $request, int $id) { return response()->json($this->service->update($id, $request->all())); }
    public function destroy(int $id) { return response()->json($this->service->delete($id)); }
    public function updateStatus(Request $request, int $id) { return response()->json($this->service->updateStatus($id, $request->input('status', 0))); }
    public function testConnection(int $id) { return response()->json($this->service->testConnection($id)); }

    public function fixAbilities()
    {
        $abilityService = app(AbilityService::class);
        [$success, $fail] = $abilityService->fixAbilities();
        return response()->json(ApiResponse::success([
            'success_count' => $success,
            'fail_count' => $fail,
        ]));
    }

    public function disable(int $id)
    {
        $channel = Channel::find($id);
        if (!$channel) {
            return response()->json(ApiResponse::error(50002, '渠道不存在'));
        }
        app(CircuitBreakerService::class)->disableChannel($channel, '手动禁用');
        return response()->json(ApiResponse::success());
    }

    public function enable(int $id)
    {
        $channel = Channel::find($id);
        if (!$channel) {
            return response()->json(ApiResponse::error(50002, '渠道不存在'));
        }
        app(CircuitBreakerService::class)->enableChannel($channel);
        return response()->json(ApiResponse::success());
    }
}
