<?php

namespace App\Apps\CmsproAppointment\Services;

use App\Apps\CmsproAppointment\Models\Doctor;
use App\Apps\CmsproAppointment\Models\DoctorDepartment;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\DB;

class DoctorService
{
    public function getList(array $params): array
    {
        $query = Doctor::with(['institution', 'doctorDepartments.department']);

        if (isset($params['institution_id']) && $params['institution_id'] !== '') {
            $query->where('institution_id', $params['institution_id']);
        }

        if (isset($params['is_expert']) && $params['is_expert'] !== '') {
            $query->where('is_expert', $params['is_expert']);
        }

        if (isset($params['is_featured']) && $params['is_featured'] !== '') {
            $query->where('is_featured', $params['is_featured']);
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        if (isset($params['keyword']) && $params['keyword'] !== '') {
            $keyword = $params['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('code', 'like', "%{$keyword}%");
            });
        }

        $query->orderBy('sort')->orderBy('id', 'desc');

        $perPage = $params['per_page'] ?? 20;
        $items = $query->paginate($perPage);

        $items->through(function ($doctor) {
            return $this->formatDoctor($doctor);
        });

        return ApiResponse::paginate($items);
    }

    public function getAll(): array
    {
        return Doctor::where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->toArray();
    }

    public function store(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $departmentIds = $data['department_ids'] ?? [];
            unset($data['department_ids']);

            $doctor = Doctor::create($data);

            if (!empty($departmentIds)) {
                $this->syncDoctorDepartments($doctor->id, $departmentIds);
            }

            return ApiResponse::success($this->formatDoctor($doctor->load('doctorDepartments.department')), '创建成功');
        });
    }

    public function show(int $id): array
    {
        $doctor = Doctor::with(['institution', 'doctorDepartments.department'])->find($id);
        if (!$doctor) {
            return ApiResponse::error(40401, '医生不存在');
        }
        return ApiResponse::success($this->formatDoctor($doctor));
    }

    public function update(int $id, array $data): array
    {
        $doctor = Doctor::find($id);
        if (!$doctor) {
            return ApiResponse::error(40401, '医生不存在');
        }

        return DB::transaction(function () use ($doctor, $data) {
            $departmentIds = $data['department_ids'] ?? null;
            unset($data['department_ids']);

            $doctor->update($data);

            if ($departmentIds !== null) {
                DoctorDepartment::where('doctor_id', $doctor->id)->delete();
                if (!empty($departmentIds)) {
                    $this->syncDoctorDepartments($doctor->id, $departmentIds);
                }
            }

            return ApiResponse::success($this->formatDoctor($doctor->load('doctorDepartments.department')), '更新成功');
        });
    }

    public function destroy(int $id): array
    {
        $doctor = Doctor::find($id);
        if (!$doctor) {
            return ApiResponse::error(40401, '医生不存在');
        }

        if ($doctor->schedules()->exists()) {
            return ApiResponse::error(40002, '该医生存在排班记录，无法删除');
        }

        return DB::transaction(function () use ($doctor) {
            DoctorDepartment::where('doctor_id', $doctor->id)->delete();
            $doctor->delete();
            return ApiResponse::success(null, '删除成功');
        });
    }

    public function updateStatus(int $id, int $status): array
    {
        $doctor = Doctor::find($id);
        if (!$doctor) {
            return ApiResponse::error(40401, '医生不存在');
        }

        $doctor->update(['status' => $status]);
        return ApiResponse::success($doctor, '状态更新成功');
    }

    public function syncDepartments(int $id, array $departmentIds): array
    {
        $doctor = Doctor::find($id);
        if (!$doctor) {
            return ApiResponse::error(40401, '医生不存在');
        }

        return DB::transaction(function () use ($doctor, $departmentIds) {
            DoctorDepartment::where('doctor_id', $doctor->id)->delete();
            if (!empty($departmentIds)) {
                $this->syncDoctorDepartments($doctor->id, $departmentIds);
            }
            return ApiResponse::success(null, '科室关联更新成功');
        });
    }

    /**
     * 获取医生出诊设置
     */
    public function getConsultationSettings(int $id): array
    {
        $doctor = Doctor::with('doctorDepartments.department')->find($id);
        if (!$doctor) {
            return ApiResponse::error(40401, '医生不存在');
        }

        $settings = $doctor->doctorDepartments->map(function ($dd) {
            return [
                'id' => $dd->id,
                'department_id' => $dd->department_id,
                'department_name' => $dd->department ? $dd->department->name : '',
                'is_primary' => $dd->is_primary,
                'consultation_fee' => $dd->consultation_fee,
                'consultation_days' => $dd->consultation_days,
                'consultation_hours' => $dd->consultation_hours,
                'status' => $dd->status,
            ];
        });

        return ApiResponse::success([
            'doctor_id' => $doctor->id,
            'doctor_name' => $doctor->name,
            'is_suspended' => $doctor->is_suspended,
            'suspend_reason' => $doctor->suspend_reason,
            'suspend_start_date' => $doctor->suspend_start_date,
            'suspend_end_date' => $doctor->suspend_end_date,
            'settings' => $settings,
        ]);
    }

    /**
     * 更新医生出诊设置
     */
    public function updateConsultationSettings(int $id, array $data): array
    {
        $doctor = Doctor::find($id);
        if (!$doctor) {
            return ApiResponse::error(40401, '医生不存在');
        }

        return DB::transaction(function () use ($doctor, $data) {
            // 更新停诊信息
            if (isset($data['is_suspended'])) {
                $doctor->update([
                    'is_suspended' => $data['is_suspended'],
                    'suspend_reason' => $data['suspend_reason'] ?? null,
                    'suspend_start_date' => $data['suspend_start_date'] ?? null,
                    'suspend_end_date' => $data['suspend_end_date'] ?? null,
                ]);
            }

            // 更新各科室出诊设置
            if (isset($data['settings']) && is_array($data['settings'])) {
                foreach ($data['settings'] as $item) {
                    $dd = DoctorDepartment::where('doctor_id', $doctor->id)
                        ->where('id', $item['id'] ?? 0)
                        ->first();
                    if ($dd) {
                        $dd->update([
                            'consultation_fee' => $item['consultation_fee'] ?? $dd->consultation_fee,
                            'consultation_days' => $item['consultation_days'] ?? $dd->consultation_days,
                            'consultation_hours' => $item['consultation_hours'] ?? $dd->consultation_hours,
                            'status' => $item['status'] ?? $dd->status,
                        ]);
                    }
                }
            }

            return ApiResponse::success(null, '出诊设置更新成功');
        });
    }

    protected function syncDoctorDepartments(int $doctorId, array $departmentIds): void
    {
        $data = [];
        foreach ($departmentIds as $index => $deptId) {
            $data[] = [
                'doctor_id' => $doctorId,
                'department_id' => $deptId,
                'is_primary' => $index === 0 ? 1 : 0,
                'sort' => $index,
                'status' => 1,
                'create_time' => now(),
                'update_time' => now(),
            ];
        }
        DoctorDepartment::insert($data);
    }

    protected function formatDoctor(Doctor $doctor): array
    {
        $departments = [];
        foreach ($doctor->doctorDepartments as $dd) {
            $departments[] = [
                'id' => $dd->id,
                'department_id' => $dd->department_id,
                'department_name' => $dd->department ? $dd->department->name : '',
                'is_primary' => $dd->is_primary,
                'consultation_fee' => $dd->consultation_fee,
            ];
        }

        return [
            'id' => $doctor->id,
            'institution_id' => $doctor->institution_id,
            'institution_name' => $doctor->institution ? $doctor->institution->name : '',
            'name' => $doctor->name,
            'code' => $doctor->code,
            'avatar' => $doctor->avatar,
            'gender' => $doctor->gender,
            'title' => $doctor->title,
            'is_expert' => $doctor->is_expert,
            'specialty' => $doctor->specialty,
            'introduction' => $doctor->introduction,
            'is_featured' => $doctor->is_featured,
            'is_suspended' => $doctor->is_suspended,
            'sort' => $doctor->sort,
            'status' => $doctor->status,
            'departments' => $departments,
            'create_time' => $doctor->create_time ? $doctor->create_time->format('Y-m-d H:i:s') : null,
            'update_time' => $doctor->update_time ? $doctor->update_time->format('Y-m-d H:i:s') : null,
        ];
    }
}
