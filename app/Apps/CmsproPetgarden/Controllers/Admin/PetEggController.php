<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\PetEgg;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PetEggController extends Controller
{
    public function index(Request $request)
    {
        $query = PetEgg::with(['student', 'petType']);

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('student_id') && $request->input('student_id') !== '') {
            $query->where('student_id', $request->input('student_id'));
        }

        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->whereHas('student', function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%");
            });
        }

        $query->orderBy('id', 'desc');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id'  => 'required|integer|exists:app_cmspro_petgarden_students,id',
            'pet_type_id' => 'required|integer|exists:app_cmspro_petgarden_pet_types,id',
            'status'      => 'nullable|string|in:unhatched,hatched',
            'tap_count'   => 'nullable|integer|min:0',
            'selected'    => 'nullable|integer|in:0,1',
        ]);

        $egg = PetEgg::create($data);
        return response()->json(ApiResponse::success($egg, '创建成功'));
    }

    public function show(int $id)
    {
        $egg = PetEgg::with(['student', 'petType', 'hatchedPet'])->find($id);
        if (!$egg) {
            return response()->json(ApiResponse::error(40401, '宠物蛋不存在'));
        }
        return response()->json(ApiResponse::success($egg));
    }

    public function destroy(int $id)
    {
        $egg = PetEgg::find($id);
        if (!$egg) {
            return response()->json(ApiResponse::error(40401, '宠物蛋不存在'));
        }

        $egg->delete();
        return response()->json(ApiResponse::success(null, '删除成功'));
    }
}
