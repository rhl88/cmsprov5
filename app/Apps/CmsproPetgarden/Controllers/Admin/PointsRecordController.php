<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\Points;
use App\Apps\CmsproPetgarden\Models\PointsRecord;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class PointsRecordController extends Controller
{
    public function index(Request $request)
    {
        $query = PointsRecord::with(['student']);

        if ($request->filled('student_id') && $request->input('student_id') !== '') {
            $query->where('student_id', $request->input('student_id'));
        }

        if ($request->filled('type') && $request->input('type') !== '') {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('source') && $request->input('source') !== '') {
            $query->where('source', $request->input('source'));
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('create_time', [$request->input('start_date'), $request->input('end_date') . ' 23:59:59']);
        }

        $query->orderBy('id', 'desc');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function show(int $id)
    {
        $record = PointsRecord::with(['student'])->find($id);
        if (!$record) {
            return response()->json(ApiResponse::error(40401, '记录不存在'));
        }
        return response()->json(ApiResponse::success($record));
    }

    /**
     * 手动调整积分
     */
    public function adjust(Request $request)
    {
        $data = $request->validate([
            'student_id'  => 'required|integer|exists:app_cmspro_petgarden_students,id',
            'type'        => 'required|string|in:add,reduce',
            'points'      => 'required|integer|min:1',
            'reason'      => 'required|string|max:200',
            'source'      => 'required|string|in:school,family',
        ]);

        DB::transaction(function () use ($data) {
            $pointsAccount = Points::where('student_id', $data['student_id'])
                ->where('source', $data['source'])
                ->lockForUpdate()
                ->first();

            if (!$pointsAccount) {
                $pointsAccount = Points::create([
                    'student_id' => $data['student_id'],
                    'points'     => 0,
                    'source'     => $data['source'],
                ]);
            }

            if ($data['type'] === 'add') {
                $pointsAccount->increment('points', $data['points']);
            } else {
                if ($pointsAccount->points < $data['points']) {
                    throw new \Exception('积分余额不足');
                }
                $pointsAccount->decrement('points', $data['points']);
            }

            PointsRecord::create([
                'student_id'  => $data['student_id'],
                'type'        => $data['type'],
                'points'      => $data['points'],
                'reason'      => $data['reason'],
                'operator_id' => auth()->id(),
                'source'      => $data['source'],
            ]);
        });

        return response()->json(ApiResponse::success(null, '积分调整成功'));
    }
}
