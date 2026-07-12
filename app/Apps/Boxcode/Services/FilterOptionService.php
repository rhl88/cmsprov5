<?php

namespace App\Apps\Boxcode\Services;

use App\Apps\Boxcode\Models\FilterOption;

class FilterOptionService
{
    public function getList(array $params = []): array
    {
        $query = FilterOption::query();

        if (!empty($params['group'])) {
            $query->where('group', $params['group']);
        }

        if (!empty($params['platform'])) {
            $query->where(function ($q) use ($params) {
                $q->where('platform', $params['platform'])
                  ->orWhereNull('platform');
            });
        }

        if (isset($params['status'])) {
            $query->where('status', $params['status']);
        }

        $options = $query->orderBy('sort_order')->orderBy('id')->get();

        return ['code' => 0, 'msg' => 'success', 'data' => $options];
    }

    public function getByGroup(): array
    {
        $options = FilterOption::where('status', 1)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('group');

        return ['code' => 0, 'msg' => 'success', 'data' => $options];
    }

    public function create(array $data): array
    {
        if (FilterOption::where('slug', $data['slug'])->where('group', $data['group'])->exists()) {
            return ['code' => 40401, 'msg' => '该分组下标识已存在'];
        }

        $option = FilterOption::create($data);
        return ['code' => 0, 'msg' => '创建成功', 'data' => $option];
    }

    public function update(int $id, array $data): array
    {
        $option = FilterOption::find($id);
        if (!$option) {
            return ['code' => 40402, 'msg' => '筛选选项不存在'];
        }

        $option->update($data);
        return ['code' => 0, 'msg' => '更新成功', 'data' => $option];
    }

    public function destroy(int $id): array
    {
        $option = FilterOption::find($id);
        if (!$option) {
            return ['code' => 40402, 'msg' => '筛选选项不存在'];
        }

        $option->delete();
        return ['code' => 0, 'msg' => '删除成功'];
    }
}
