<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\Pet;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PetController extends Controller
{
    public function index(Request $request)
    {
        $query = Pet::with(['student', 'petType']);

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('pet_source') && $request->input('pet_source') !== '') {
            $query->where('pet_source', $request->input('pet_source'));
        }

        if ($request->filled('type_id') && $request->input('type_id') !== '') {
            $query->where('type_id', $request->input('type_id'));
        }

        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhereHas('student', function ($sq) use ($keyword) {
                      $sq->where('name', 'like', "%{$keyword}%");
                  });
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
            'student_id' => 'required|integer|exists:app_cmspro_petgarden_students,id',
            'name'       => 'required|string|max:50',
            'type_id'    => 'required|integer|exists:app_cmspro_petgarden_pet_types,id',
            'image'      => 'nullable|string|max:500',
            'level'      => 'nullable|integer|min:1',
            'experience' => 'nullable|integer|min:0',
            'hunger'     => 'nullable|integer|min:0|max:100',
            'happiness'  => 'nullable|integer|min:0|max:100',
            'pet_source' => 'required|string|in:school,family',
            'status'     => 'nullable|integer|in:0,1',
        ]);

        $pet = Pet::create($data);
        return response()->json(ApiResponse::success($pet, '创建成功'));
    }

    public function show(int $id)
    {
        $pet = Pet::with(['student', 'petType', 'petRecords'])->find($id);
        if (!$pet) {
            return response()->json(ApiResponse::error(40401, '宠物不存在'));
        }
        return response()->json(ApiResponse::success($pet));
    }

    public function update(Request $request, int $id)
    {
        $pet = Pet::find($id);
        if (!$pet) {
            return response()->json(ApiResponse::error(40401, '宠物不存在'));
        }

        $data = $request->validate([
            'student_id' => 'sometimes|integer|exists:app_cmspro_petgarden_students,id',
            'name'       => 'sometimes|string|max:50',
            'type_id'    => 'sometimes|integer|exists:app_cmspro_petgarden_pet_types,id',
            'image'      => 'nullable|string|max:500',
            'level'      => 'nullable|integer|min:1',
            'experience' => 'nullable|integer|min:0',
            'hunger'     => 'nullable|integer|min:0|max:100',
            'happiness'  => 'nullable|integer|min:0|max:100',
            'pet_source' => 'sometimes|string|in:school,family',
            'status'     => 'nullable|integer|in:0,1',
        ]);

        $pet->update($data);
        return response()->json(ApiResponse::success($pet, '更新成功'));
    }

    public function destroy(int $id)
    {
        $pet = Pet::find($id);
        if (!$pet) {
            return response()->json(ApiResponse::error(40401, '宠物不存在'));
        }

        $pet->delete();
        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    public function updateStatus(Request $request, int $id)
    {
        $pet = Pet::find($id);
        if (!$pet) {
            return response()->json(ApiResponse::error(40401, '宠物不存在'));
        }

        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        $pet->update(['status' => $data['status']]);
        return response()->json(ApiResponse::success($pet, '状态更新成功'));
    }
}
