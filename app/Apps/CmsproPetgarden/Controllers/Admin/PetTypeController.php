<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\PetStatusImage;
use App\Apps\CmsproPetgarden\Models\PetType;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PetTypeController extends Controller
{
    public function index(Request $request)
    {
        $query = PetType::with('statusImages');

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('keyword')) {
            $query->where('name', 'like', "%{$request->input('keyword')}%");
        }

        $query->orderBy('id');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'               => 'required|string|max:30',
            'default_image'      => 'nullable|string|max:255',
            'default_level'      => 'nullable|integer|min:1',
            'default_experience' => 'nullable|integer|min:0',
            'default_hunger'     => 'nullable|integer|min:0|max:100',
            'default_happiness'  => 'nullable|integer|min:0|max:100',
            'status'             => 'nullable|integer|in:0,1',
            'status_images'      => 'nullable|array',
            'status_images.*.status'   => 'required_with:status_images|string|max:30',
            'status_images.*.level'    => 'required_with:status_images|integer|min:1',
            'status_images.*.image_url' => 'required_with:status_images|string|max:255',
        ]);

        $statusImages = $data['status_images'] ?? [];
        unset($data['status_images']);

        $petType = PetType::create($data);

        foreach ($statusImages as $img) {
            PetStatusImage::create([
                'pet_type_id' => $petType->id,
                'status'      => $img['status'],
                'level'       => $img['level'],
                'image_url'   => $img['image_url'],
            ]);
        }

        $petType->load('statusImages');

        return response()->json(ApiResponse::success($petType, '创建成功'));
    }

    public function show(int $id)
    {
        $petType = PetType::with('statusImages')->find($id);
        if (!$petType) {
            return response()->json(ApiResponse::error(40401, '宠物类型不存在'));
        }
        return response()->json(ApiResponse::success($petType));
    }

    public function update(Request $request, int $id)
    {
        $petType = PetType::find($id);
        if (!$petType) {
            return response()->json(ApiResponse::error(40401, '宠物类型不存在'));
        }

        $data = $request->validate([
            'name'               => 'required|string|max:30',
            'default_image'      => 'nullable|string|max:255',
            'default_level'      => 'nullable|integer|min:1',
            'default_experience' => 'nullable|integer|min:0',
            'default_hunger'     => 'nullable|integer|min:0|max:100',
            'default_happiness'  => 'nullable|integer|min:0|max:100',
            'status'             => 'nullable|integer|in:0,1',
            'status_images'      => 'nullable|array',
            'status_images.*.id'        => 'nullable|integer',
            'status_images.*.status'    => 'required_with:status_images|string|max:30',
            'status_images.*.level'     => 'required_with:status_images|integer|min:1',
            'status_images.*.image_url' => 'required_with:status_images|string|max:255',
        ]);

        $statusImages = $data['status_images'] ?? [];
        unset($data['status_images']);

        $petType->update($data);

        // 同步状态图片：不在列表中的旧图片删除，存在的更新，新的创建
        $existingIds = collect($statusImages)->filter(fn($img) => !empty($img['id']))->pluck('id')->toArray();
        PetStatusImage::where('pet_type_id', $petType->id)
            ->whereNotIn('id', $existingIds)
            ->delete();

        foreach ($statusImages as $img) {
            if (!empty($img['id'])) {
                PetStatusImage::where('id', $img['id'])
                    ->where('pet_type_id', $petType->id)
                    ->update([
                        'status'    => $img['status'],
                        'level'     => $img['level'],
                        'image_url' => $img['image_url'],
                    ]);
            } else {
                PetStatusImage::create([
                    'pet_type_id' => $petType->id,
                    'status'      => $img['status'],
                    'level'       => $img['level'],
                    'image_url'   => $img['image_url'],
                ]);
            }
        }

        $petType->load('statusImages');

        return response()->json(ApiResponse::success($petType, '更新成功'));
    }

    public function destroy(int $id)
    {
        $petType = PetType::find($id);
        if (!$petType) {
            return response()->json(ApiResponse::error(40401, '宠物类型不存在'));
        }

        // 检查是否有宠物使用此类型
        if ($petType->pets()->exists()) {
            return response()->json(ApiResponse::error(40001, '该宠物类型下存在宠物，无法删除'));
        }

        $petType->statusImages()->delete();
        $petType->delete();

        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    public function updateStatus(Request $request, int $id)
    {
        $petType = PetType::find($id);
        if (!$petType) {
            return response()->json(ApiResponse::error(40401, '宠物类型不存在'));
        }

        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        $petType->update(['status' => $data['status']]);
        return response()->json(ApiResponse::success($petType, '状态更新成功'));
    }
}
