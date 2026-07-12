<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\PetLevel;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PetLevelController extends Controller
{
    public function index(Request $request)
    {
        $query = PetLevel::query();

        $query->orderBy('level');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'level'   => 'required|integer|min:1|unique:app_cmspro_petgarden_pet_levels,level',
            'min_exp' => 'required|integer|min:0',
            'max_exp' => 'required|integer|min:0|gte:min_exp',
        ]);

        $petLevel = PetLevel::create($data);
        return response()->json(ApiResponse::success($petLevel, '创建成功'));
    }

    public function show(int $id)
    {
        $petLevel = PetLevel::find($id);
        if (!$petLevel) {
            return response()->json(ApiResponse::error(40401, '等级配置不存在'));
        }
        return response()->json(ApiResponse::success($petLevel));
    }

    public function update(Request $request, int $id)
    {
        $petLevel = PetLevel::find($id);
        if (!$petLevel) {
            return response()->json(ApiResponse::error(40401, '等级配置不存在'));
        }

        $data = $request->validate([
            'level'   => 'required|integer|min:1|unique:app_cmspro_petgarden_pet_levels,level,' . $id,
            'min_exp' => 'required|integer|min:0',
            'max_exp' => 'required|integer|min:0|gte:min_exp',
        ]);

        $petLevel->update($data);
        return response()->json(ApiResponse::success($petLevel, '更新成功'));
    }

    public function destroy(int $id)
    {
        $petLevel = PetLevel::find($id);
        if (!$petLevel) {
            return response()->json(ApiResponse::error(40401, '等级配置不存在'));
        }

        $petLevel->delete();
        return response()->json(ApiResponse::success(null, '删除成功'));
    }
}
