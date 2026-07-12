<?php

namespace App\Apps\CmsproPetgarden\Services;

use App\Apps\CmsproPetgarden\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * 学生服务
 * 封装学生CRUD、导出、导入等业务逻辑
 */
class StudentService
{
    /**
     * 班级学生列表
     *
     * @param int $classId 班级ID
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getStudentsByClass(int $classId)
    {
        return Student::with(['classModel', 'parents'])
            ->where('class_id', $classId)
            ->orderBy('id', 'desc')
            ->get();
    }

    /**
     * 学生详情
     *
     * @param int $id 学生ID
     * @return Student|null
     */
    public function getStudentDetail(int $id): ?Student
    {
        return Student::with(['classModel', 'parents', 'user'])->find($id);
    }

    /**
     * 添加学生
     *
     * @param array $data 学生数据
     * @return Student
     */
    public function addStudent(array $data): Student
    {
        return Student::create($data);
    }

    /**
     * 更新学生
     *
     * @param int $id 学生ID
     * @param array $data 更新数据
     * @return Student
     * @throws \Exception
     */
    public function updateStudent(int $id, array $data): Student
    {
        $student = Student::find($id);
        if (!$student) {
            throw new \Exception('学生不存在');
        }

        $student->update($data);
        return $student->fresh();
    }

    /**
     * 删除学生
     *
     * @param int $id 学生ID
     * @return bool
     * @throws \Exception
     */
    public function deleteStudent(int $id): bool
    {
        $student = Student::find($id);
        if (!$student) {
            throw new \Exception('学生不存在');
        }

        return $student->delete();
    }

    /**
     * 导出CSV
     *
     * @param int $classId 班级ID
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function exportStudents(int $classId)
    {
        $students = $this->getStudentsByClass($classId);

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="students_' . $classId . '_' . date('YmdHis') . '.csv"',
        ];

        $callback = function () use ($students) {
            $output = fopen('php://output', 'w');
            // BOM 解决中文乱码
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($output, ['ID', '姓名', '学号', '性别', '勋章数', '状态', '创建时间']);

            foreach ($students as $student) {
                $genderMap = [0 => '未知', 1 => '男', 2 => '女'];
                $statusMap = [0 => '禁用', 1 => '启用'];
                fputcsv($output, [
                    $student->id,
                    $student->name,
                    $student->student_no ?? '-',
                    $genderMap[$student->gender] ?? '未知',
                    $student->medals ?? 0,
                    $statusMap[$student->status] ?? '未知',
                    $student->create_time,
                ]);
            }
            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * 批量导入学生
     *
     * @param int $classId 班级ID
     * @param array $data 学生数据数组，每项包含 name, student_no, gender 等
     * @return array 导入结果
     */
    public function importStudents(int $classId, array $data): array
    {
        $successCount = 0;
        $failedCount = 0;
        $errors = [];

        DB::transaction(function () use ($classId, $data, &$successCount, &$failedCount, &$errors) {
            foreach ($data as $index => $item) {
                try {
                    $studentData = [
                        'class_id' => $classId,
                        'name' => $item['name'] ?? '',
                        'student_no' => $item['student_no'] ?? null,
                        'gender' => $item['gender'] ?? 0,
                        'status' => 1,
                    ];

                    if (empty($studentData['name'])) {
                        $failedCount++;
                        $errors[] = "第" . ($index + 1) . "行：学生姓名为空";
                        continue;
                    }

                    Student::create($studentData);
                    $successCount++;
                } catch (\Exception $e) {
                    $failedCount++;
                    $errors[] = "第" . ($index + 1) . "行：" . $e->getMessage();
                }
            }
        });

        return [
            'success_count' => $successCount,
            'failed_count' => $failedCount,
            'errors' => $errors,
        ];
    }
}
