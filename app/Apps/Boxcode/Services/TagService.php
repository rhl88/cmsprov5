<?php

namespace App\Apps\Boxcode\Services;

use App\Apps\Boxcode\Models\Tag;
use Illuminate\Support\Str;

class TagService
{
    public function getList(array $params = []): array
    {
        $query = Tag::query();

        if (isset($params['status'])) {
            $query->where('status', $params['status']);
        }

        $tags = $query->orderBy('id', 'desc')->get();
        $tags->each(function ($tag) {
            $tag->software_count = $tag->software()->count();
        });

        return ['code' => 0, 'msg' => 'success', 'data' => $tags];
    }

    public function create(array $data): array
    {
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        if (Tag::where('slug', $data['slug'])->exists()) {
            return ['code' => 40201, 'msg' => '标签标识已存在'];
        }

        $tag = Tag::create($data);
        return ['code' => 0, 'msg' => '创建成功', 'data' => $tag];
    }

    public function update(int $id, array $data): array
    {
        $tag = Tag::find($id);
        if (!$tag) {
            return ['code' => 40202, 'msg' => '标签不存在'];
        }

        if (isset($data['slug']) && $data['slug'] !== $tag->slug) {
            if (Tag::where('slug', $data['slug'])->exists()) {
                return ['code' => 40201, 'msg' => '标签标识已存在'];
            }
        }

        $tag->update($data);
        return ['code' => 0, 'msg' => '更新成功', 'data' => $tag];
    }

    public function destroy(int $id): array
    {
        $tag = Tag::find($id);
        if (!$tag) {
            return ['code' => 40202, 'msg' => '标签不存在'];
        }

        $tag->delete();
        return ['code' => 0, 'msg' => '删除成功'];
    }
}
