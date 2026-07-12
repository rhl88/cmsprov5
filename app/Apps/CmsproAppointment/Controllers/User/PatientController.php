<?php

namespace App\Apps\CmsproAppointment\Controllers\User;

use App\Apps\CmsproAppointment\Models\Patient;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class PatientController extends Controller
{
    /**
     * 就诊人列表
     */
    public function index()
    {
        $patients = Patient::where('user_id', auth()->id())
            ->where('status', 1)
            ->orderBy('is_default', 'desc')
            ->orderBy('create_time', 'desc')
            ->get();

        return response()->json(ApiResponse::success($patients));
    }

    /**
     * 就诊人详情
     */
    public function show($id)
    {
        $patient = Patient::where('user_id', auth()->id())
            ->where('status', 1)
            ->find($id);

        if (!$patient) {
            return response()->json(ApiResponse::error(404, '就诊人不存在'));
        }

        return response()->json(ApiResponse::success($patient));
    }

    /**
     * 新增就诊人
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'gender' => 'required|integer|in:0,1,2',
            'age' => 'nullable|integer|min:0|max:200',
            'birthday' => 'nullable|date',
            'phone' => 'required|string|max:20',
            'id_card' => 'nullable|string|max:18',
            'address' => 'nullable|string|max:200',
            'medical_card_no' => 'nullable|string|max:50',
        ]);

        $userId = auth()->id();

        // 限制就诊人数量
        $count = Patient::where('user_id', $userId)->where('status', 1)->count();
        if ($count >= 10) {
            return response()->json(ApiResponse::error(400, '最多添加10个就诊人'));
        }

        try {
            DB::beginTransaction();

            $patient = Patient::create([
                'user_id' => $userId,
                'name' => $validated['name'],
                'gender' => $validated['gender'],
                'age' => $validated['age'] ?? null,
                'birthday' => $validated['birthday'] ?? null,
                'phone' => $validated['phone'],
                'id_card' => $validated['id_card'] ?? '',
                'address' => $validated['address'] ?? '',
                'medical_card_no' => $validated['medical_card_no'] ?? '',
                'is_default' => $count === 0 ? 1 : 0,
                'status' => 1,
            ]);

            DB::commit();

            return response()->json(ApiResponse::success($patient, '就诊人添加成功'));
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(ApiResponse::error(500, '添加失败：' . $e->getMessage()));
        }
    }

    /**
     * 更新就诊人
     */
    public function update(Request $request, $id)
    {
        $patient = Patient::where('user_id', auth()->id())
            ->where('status', 1)
            ->find($id);

        if (!$patient) {
            return response()->json(ApiResponse::error(404, '就诊人不存在'));
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:50',
            'gender' => 'sometimes|integer|in:0,1,2',
            'age' => 'nullable|integer|min:0|max:200',
            'birthday' => 'nullable|date',
            'phone' => 'sometimes|string|max:20',
            'id_card' => 'nullable|string|max:18',
            'address' => 'nullable|string|max:200',
            'medical_card_no' => 'nullable|string|max:50',
        ]);

        $patient->update($validated);

        return response()->json(ApiResponse::success($patient, '就诊人更新成功'));
    }

    /**
     * 删除就诊人
     */
    public function destroy($id)
    {
        $patient = Patient::where('user_id', auth()->id())
            ->where('status', 1)
            ->find($id);

        if (!$patient) {
            return response()->json(ApiResponse::error(404, '就诊人不存在'));
        }

        $patient->update(['status' => 0]);

        return response()->json(ApiResponse::success(null, '就诊人已删除'));
    }

    /**
     * 设置默认就诊人
     */
    public function setDefault($id)
    {
        $patient = Patient::where('user_id', auth()->id())
            ->where('status', 1)
            ->find($id);

        if (!$patient) {
            return response()->json(ApiResponse::error(404, '就诊人不存在'));
        }

        try {
            DB::beginTransaction();

            // 取消当前默认
            Patient::where('user_id', auth()->id())
                ->where('is_default', 1)
                ->update(['is_default' => 0]);

            // 设置新默认
            $patient->update(['is_default' => 1]);

            DB::commit();

            return response()->json(ApiResponse::success(null, '默认就诊人设置成功'));
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(ApiResponse::error(500, '设置失败：' . $e->getMessage()));
        }
    }
}
