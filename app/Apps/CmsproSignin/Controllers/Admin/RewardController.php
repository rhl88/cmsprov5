<?php

namespace App\Apps\CmsproSignin\Controllers\Admin;

use App\Apps\CmsproSignin\Services\RewardService;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class RewardController extends Controller
{
    protected $service;

    public function __construct(RewardService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->service->getList($request->all())
        );
    }

    public function all()
    {
        return response()->json(
            ApiResponse::success($this->service->getAll())
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'day' => 'required|integer|min:1',
            'points' => 'required|integer|min:0',
            'points_type_id' => 'nullable|integer',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        return response()->json($this->service->store($data));
    }

    public function show(int $id)
    {
        return response()->json($this->service->show($id));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'day' => 'required|integer|min:1',
            'points' => 'required|integer|min:0',
            'points_type_id' => 'nullable|integer',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        return response()->json($this->service->update($id, $data));
    }

    public function destroy(int $id)
    {
        return response()->json($this->service->destroy($id));
    }

    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        return response()->json($this->service->updateStatus($id, $data['status']));
    }

    /**
     * 获取签到配置
     */
    public function getConfig()
    {
        $pointsTypeId = ConfigItem::where('code', 'app_cmspro_signin_points_type_id')->value('value');

        return response()->json(ApiResponse::success([
            'points_type_id' => $pointsTypeId ? (int) $pointsTypeId : 0,
        ]));
    }

    /**
     * 保存签到配置
     */
    public function saveConfig(Request $request)
    {
        $data = $request->validate([
            'points_type_id' => 'required|integer|min:0',
        ]);

        $code = 'app_cmspro_signin_points_type_id';

        // 查找签到设置的配置组
        $group = ConfigGroup::where('code', 'app_cmspro_signin_signin_settings')->first();
        $groupId = $group ? $group->id : 0;

        ConfigItem::updateOrCreate(
            ['code' => $code],
            [
                'group_id' => $groupId,
                'name' => '签到积分类型',
                'value' => (string) $data['points_type_id'],
                'type' => 'number',
                'sort' => 99,
                'status' => 1,
            ]
        );

        return response()->json(ApiResponse::success(null, '配置保存成功'));
    }
}
