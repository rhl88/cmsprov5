<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use App\Services\HookManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class ConfigItemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = ConfigItem::with('group');

            if ($request->filled('group_id')) {
                $query->where('group_id', $request->input('group_id'));
            }

            if ($request->filled('keyword')) {
                $keyword = $request->input('keyword');
                $query->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                        ->orWhere('code', 'like', "%{$keyword}%");
                });
            }

            $items = $query->orderBy('sort', 'asc')->orderBy('id', 'asc')->get();

            return response()->json(ApiResponse::success($items));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, '获取配置项失败：'.$e->getMessage()));
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'group_id' => 'required|integer|exists:config_groups,id',
                'name' => 'required|string|max:50',
                'code' => 'required|string|max:50|unique:config_items,code',
                'type' => 'required|string|in:text,number,switch,select,textarea,image,password',
                'value' => 'nullable|string',
                'options' => 'nullable|array',
                'tips' => 'nullable|string|max:255',
                'sort' => 'nullable|integer',
            ]);

            $item = ConfigItem::create([
                'group_id' => $request->input('group_id'),
                'name' => $request->input('name'),
                'code' => $request->input('code'),
                'type' => $request->input('type'),
                'value' => $request->input('value', ''),
                'options' => $request->input('options'),
                'tips' => $request->input('tips'),
                'sort' => $request->input('sort', 0),
                'status' => 1,
            ]);

            // 配置项创建后触发钩子
            app(HookManager::class)->doAction('config.after_create', $item);

            return response()->json(ApiResponse::success($item, '创建配置项成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, '创建配置项失败：'.$e->getMessage()));
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $item = ConfigItem::find($id);

            if (! $item) {
                return response()->json(ApiResponse::error(40302, '配置项不存在'));
            }

            $group = ConfigGroup::find($item->group_id);
            $isSystem = $group && in_array($group->code, self::SYSTEM_CONFIG_CODES);

            $rules = [
                'name' => 'nullable|string|max:50',
                'value' => 'nullable|string',
                'options' => 'nullable|array',
                'tips' => 'nullable|string|max:255',
                'sort' => 'nullable|integer',
            ];
            if (!$isSystem) {
                $rules['group_id'] = 'nullable|integer|exists:config_groups,id';
                $rules['code'] = 'nullable|string|max:50|unique:config_items,code,'.$id;
                $rules['type'] = 'nullable|string|in:text,number,switch,select,textarea,image,password';
            }
            $request->validate($rules);

            if ($request->exists('value')) {
                $validationError = $this->securityConfigValueValidationError(
                    $item->code,
                    (string) $request->input('value', '')
                );
                if ($validationError !== null) {
                    return response()->json(ApiResponse::error(40201, $validationError));
                }
            }

            $updateData = array_filter([
                'name' => $request->input('name'),
                'value' => $request->input('value'),
                'options' => $request->input('options'),
                'tips' => $request->input('tips'),
                'sort' => $request->input('sort'),
            ], function ($v, $k) {
                return $v !== null || in_array($k, ['value', 'options', 'tips']);
            }, ARRAY_FILTER_USE_BOTH);

            if (!$isSystem) {
                $nonSystemData = array_filter([
                    'group_id' => $request->input('group_id'),
                    'code' => $request->input('code'),
                    'type' => $request->input('type'),
                ], fn ($v) => $v !== null);
                $updateData = array_merge($updateData, $nonSystemData);
            }

            $item->update($updateData);

            // 配置项更新后触发钩子
            app(HookManager::class)->doAction('config.after_update', $item);

            return response()->json(ApiResponse::success($item, '更新配置项成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, '更新配置项失败：'.$e->getMessage()));
        }
    }

    protected const SYSTEM_CONFIG_CODES = ['basic', 'upload', 'security', 'email'];

    public function destroy(int $id): JsonResponse
    {
        try {
            $item = ConfigItem::find($id);

            if (! $item) {
                return response()->json(ApiResponse::error(40302, '配置项不存在'));
            }

            $group = ConfigGroup::find($item->group_id);
            if ($group && in_array($group->code, self::SYSTEM_CONFIG_CODES)) {
                return response()->json(ApiResponse::error(40303, '系统内置配置项不允许删除'));
            }

            $item->delete();

            return response()->json(ApiResponse::success(null, '删除配置项成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, '删除配置项失败：'.$e->getMessage()));
        }
    }

    public function batch(Request $request): JsonResponse
    {
        try {
            $items = $request->input('items', []);

            if (empty($items)) {
                return response()->json(ApiResponse::error(40201, '没有需要更新的配置'));
            }

            $validationError = $this->securityConfigValidationError($items);
            if ($validationError !== null) {
                return response()->json(ApiResponse::error(40201, $validationError));
            }

            DB::beginTransaction();
            foreach ($items as $data) {
                if (! isset($data['id'])) {
                    continue;
                }

                ConfigItem::where('id', $data['id'])->update([
                    'value' => $data['value'] ?? '',
                ]);
            }
            DB::commit();

            Artisan::call('config:clear');

            // 批量更新配置后触发钩子
            app(HookManager::class)->doAction('config.after_batch_update', $items);

            return response()->json(ApiResponse::success(null, '保存配置成功'));
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(ApiResponse::error(50001, '批量更新失败：'.$e->getMessage()));
        }
    }

    private function securityConfigValidationError(array $items): ?string
    {
        $securityCodes = ['login_captcha', 'login_lock_attempts', 'login_lock_duration'];
        $itemIds = collect($items)->pluck('id')->filter()->all();
        $codesById = ConfigItem::whereIn('id', $itemIds)
            ->whereIn('code', $securityCodes)
            ->pluck('code', 'id');

        foreach ($items as $item) {
            $code = $codesById[$item['id'] ?? 0] ?? null;
            $value = (string) ($item['value'] ?? '');
            $validationError = $this->securityConfigValueValidationError($code, $value);

            if ($validationError !== null) {
                return $validationError;
            }
        }

        return null;
    }

    private function securityConfigValueValidationError(?string $code, string $value): ?string
    {
        if ($code === 'login_captcha' && ! in_array($value, ['0', '1'], true)) {
            return '登录验证码开关只能设置为开启或关闭';
        }

        if ($code === 'login_lock_attempts' && ! $this->integerInRange($value, 1, 100)) {
            return '登录失败锁定次数必须是1到100之间的整数';
        }

        if ($code === 'login_lock_duration' && ! $this->integerInRange($value, 1, 1440)) {
            return '登录锁定时长必须是1到1440之间的整数';
        }

        return null;
    }

    private function integerInRange(string $value, int $minimum, int $maximum): bool
    {
        return ctype_digit($value) && (int) $value >= $minimum && (int) $value <= $maximum;
    }
}
