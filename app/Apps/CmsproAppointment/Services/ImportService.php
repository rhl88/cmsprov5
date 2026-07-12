<?php

namespace App\Apps\CmsproAppointment\Services;

use App\Apps\CmsproAppointment\Models\Department;
use App\Apps\CmsproAppointment\Models\Doctor;
use App\Apps\CmsproAppointment\Models\DoctorDepartment;
use App\Apps\CmsproAppointment\Models\Institution;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ImportService
{
    /**
     * Excel导入机构
     *
     * 按名称去重，存在则跳过
     *
     * @param UploadedFile $file 上传的文件
     * @return array 导入结果
     */
    public function importInstitutions(UploadedFile $file): array
    {
        $rows = $this->readFile($file);
        if ($rows === false) {
            return ['success' => false, 'message' => '文件读取失败'];
        }

        if (empty($rows)) {
            return ['success' => false, 'message' => '文件内容为空'];
        }

        $successCount = 0;
        $skipCount = 0;
        $failList = [];

        // 表头映射
        $headerMap = $this->mapInstitutionHeaders($rows[0]);

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $rowNumber = $i + 1;

            try {
                $name = $this->getCellValue($row, $headerMap['name']);
                if (empty($name)) {
                    $failList[] = ['row' => $rowNumber, 'reason' => '机构名称不能为空'];
                    continue;
                }

                // 按名称去重
                $exists = Institution::where('name', $name)->exists();
                if ($exists) {
                    $skipCount++;
                    continue;
                }

                $type = $this->getCellValue($row, $headerMap['type']);
                if ($type === '' || $type === null) {
                    $type = 1;
                }

                $regionCode = $this->getCellValue($row, $headerMap['region_code']) ?: null;
                $streetCode = $this->getCellValue($row, $headerMap['street_code']) ?: null;

                $institutionData = [
                    'name' => $name,
                    'short_name' => $this->getCellValue($row, $headerMap['short_name']) ?: null,
                    'type' => intval($type),
                    'level' => $this->getCellValue($row, $headerMap['level']) ?: null,
                    'address' => $this->getCellValue($row, $headerMap['address']) ?: null,
                    'phone' => $this->getCellValue($row, $headerMap['phone']) ?: null,
                    'introduction' => $this->getCellValue($row, $headerMap['introduction']) ?: null,
                    'status' => 1,
                ];

                // 使用区划代码
                if ($regionCode) {
                    $institutionData['region_code'] = $regionCode;
                }
                if ($streetCode) {
                    $institutionData['street_code'] = $streetCode;
                }

                // 通过区划代码自动填充地区名称
                Institution::fillRegionNames($institutionData);

                Institution::create($institutionData);

                $successCount++;
            } catch (\Throwable $e) {
                Log::error('导入机构失败', ['row' => $rowNumber, 'error' => $e->getMessage()]);
                $failList[] = ['row' => $rowNumber, 'reason' => '导入异常：' . $e->getMessage()];
            }
        }

        return [
            'success' => true,
            'message' => '导入完成',
            'data' => [
                'success_count' => $successCount,
                'skip_count' => $skipCount,
                'fail_count' => count($failList),
                'fail_list' => $failList,
            ],
        ];
    }

    /**
     * Excel导入医生
     *
     * 按机构名称+医生姓名定位，自动关联科室
     *
     * @param UploadedFile $file 上传的文件
     * @return array 导入结果
     */
    public function importDoctors(UploadedFile $file): array
    {
        $rows = $this->readFile($file);
        if ($rows === false) {
            return ['success' => false, 'message' => '文件读取失败'];
        }

        if (empty($rows)) {
            return ['success' => false, 'message' => '文件内容为空'];
        }

        $successCount = 0;
        $skipCount = 0;
        $failList = [];

        $headerMap = $this->mapDoctorHeaders($rows[0]);

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $rowNumber = $i + 1;

            try {
                $institutionName = $this->getCellValue($row, $headerMap['institution_name']);
                $doctorName = $this->getCellValue($row, $headerMap['name']);

                if (empty($institutionName)) {
                    $failList[] = ['row' => $rowNumber, 'reason' => '所属机构不能为空'];
                    continue;
                }
                if (empty($doctorName)) {
                    $failList[] = ['row' => $rowNumber, 'reason' => '医生姓名不能为空'];
                    continue;
                }

                // 查找机构
                $institution = Institution::where('name', $institutionName)->first();
                if (!$institution) {
                    $failList[] = ['row' => $rowNumber, 'reason' => "机构「{$institutionName}」不存在"];
                    continue;
                }

                // 按机构+姓名去重
                $exists = Doctor::where('institution_id', $institution->id)
                    ->where('name', $doctorName)
                    ->exists();
                if ($exists) {
                    $skipCount++;
                    continue;
                }

                $departmentName = $this->getCellValue($row, $headerMap['department_name']);
                $departmentId = null;
                if (!empty($departmentName)) {
                    $department = Department::where('institution_id', $institution->id)
                        ->where('name', $departmentName)
                        ->first();
                    $departmentId = $department ? $department->id : null;
                }

                $isExpert = $this->getCellValue($row, $headerMap['is_expert']);
                $gender = $this->getCellValue($row, $headerMap['gender']);

                DB::transaction(function () use (
                    $institution, $doctorName, $departmentId, $isExpert, $gender, $row, $headerMap
                ) {
                    $doctor = Doctor::create([
                        'institution_id' => $institution->id,
                        'name' => $doctorName,
                        'code' => $this->getCellValue($row, $headerMap['code']) ?: null,
                        'gender' => $this->parseGender($gender),
                        'title' => $this->getCellValue($row, $headerMap['title']) ?: null,
                        'is_expert' => $this->parseBoolean($isExpert),
                        'specialty' => $this->getCellValue($row, $headerMap['specialty']) ?: null,
                        'introduction' => $this->getCellValue($row, $headerMap['introduction']) ?: null,
                        'status' => 1,
                    ]);

                    // 自动关联科室
                    if ($departmentId) {
                        DoctorDepartment::create([
                            'doctor_id' => $doctor->id,
                            'department_id' => $departmentId,
                            'is_primary' => 1,
                            'sort' => 0,
                            'status' => 1,
                        ]);
                    }
                });

                $successCount++;
            } catch (\Throwable $e) {
                Log::error('导入医生失败', ['row' => $rowNumber, 'error' => $e->getMessage()]);
                $failList[] = ['row' => $rowNumber, 'reason' => '导入异常：' . $e->getMessage()];
            }
        }

        return [
            'success' => true,
            'message' => '导入完成',
            'data' => [
                'success_count' => $successCount,
                'skip_count' => $skipCount,
                'fail_count' => count($failList),
                'fail_list' => $failList,
            ],
        ];
    }

    /**
     * Excel导入科室
     *
     * 按机构名称+科室名称去重
     *
     * @param UploadedFile $file 上传的文件
     * @return array 导入结果
     */
    public function importDepartments(UploadedFile $file): array
    {
        $rows = $this->readFile($file);
        if ($rows === false) {
            return ['success' => false, 'message' => '文件读取失败'];
        }

        if (empty($rows)) {
            return ['success' => false, 'message' => '文件内容为空'];
        }

        $successCount = 0;
        $skipCount = 0;
        $failList = [];

        $headerMap = $this->mapDepartmentHeaders($rows[0]);

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $rowNumber = $i + 1;

            try {
                $institutionName = $this->getCellValue($row, $headerMap['institution_name']);
                $departmentName = $this->getCellValue($row, $headerMap['name']);

                if (empty($institutionName)) {
                    $failList[] = ['row' => $rowNumber, 'reason' => '所属机构不能为空'];
                    continue;
                }
                if (empty($departmentName)) {
                    $failList[] = ['row' => $rowNumber, 'reason' => '科室名称不能为空'];
                    continue;
                }

                // 查找机构
                $institution = Institution::where('name', $institutionName)->first();
                if (!$institution) {
                    $failList[] = ['row' => $rowNumber, 'reason' => "机构「{$institutionName}」不存在"];
                    continue;
                }

                // 按机构+科室名称去重
                $exists = Department::where('institution_id', $institution->id)
                    ->where('name', $departmentName)
                    ->exists();
                if ($exists) {
                    $skipCount++;
                    continue;
                }

                $parentName = $this->getCellValue($row, $headerMap['parent_name']);
                $parentId = 0;
                if (!empty($parentName)) {
                    $parent = Department::where('institution_id', $institution->id)
                        ->where('name', $parentName)
                        ->first();
                    $parentId = $parent ? $parent->id : 0;
                }

                Department::create([
                    'institution_id' => $institution->id,
                    'name' => $departmentName,
                    'parent_id' => $parentId,
                    'introduction' => $this->getCellValue($row, $headerMap['introduction']) ?: null,
                    'sort' => intval($this->getCellValue($row, $headerMap['sort']) ?: 0),
                    'status' => 1,
                ]);

                $successCount++;
            } catch (\Throwable $e) {
                Log::error('导入科室失败', ['row' => $rowNumber, 'error' => $e->getMessage()]);
                $failList[] = ['row' => $rowNumber, 'reason' => '导入异常：' . $e->getMessage()];
            }
        }

        return [
            'success' => true,
            'message' => '导入完成',
            'data' => [
                'success_count' => $successCount,
                'skip_count' => $skipCount,
                'fail_count' => count($failList),
                'fail_list' => $failList,
            ],
        ];
    }

    /**
     * 下载机构导入模板
     *
     * @return string 临时文件路径
     */
    public function downloadInstitutionTemplate(): string
    {
        $headers = ['机构名称*', '简称', '类型', '等级', '区县区划代码', '街道区划代码', '地址', '电话', '简介'];
        return $this->generateCsvFile($headers, '机构导入模板');
    }

    /**
     * 下载医生导入模板
     *
     * @return string 临时文件路径
     */
    public function downloadDoctorTemplate(): string
    {
        $headers = ['所属机构*', '医生姓名*', '工号', '性别', '职称', '是否名医', '擅长', '科室名称', '简介'];
        return $this->generateCsvFile($headers, '医生导入模板');
    }

    /**
     * 读取上传文件内容
     *
     * 支持 xlsx/xls/csv 格式，优先使用 PhpSpreadsheet，不可用时回退 CSV
     *
     * @param UploadedFile $file 上传的文件
     * @return array|false 二维数组或false
     */
    private function readFile(UploadedFile $file): array|false
    {
        $extension = strtolower($file->getClientOriginalExtension());

        // 优先尝试 PhpSpreadsheet
        if (class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class) && in_array($extension, ['xlsx', 'xls'])) {
            return $this->readExcelFile($file);
        }

        // 回退到 CSV
        return $this->readCsvFile($file);
    }

    /**
     * 使用 PhpSpreadsheet 读取 Excel
     */
    private function readExcelFile(UploadedFile $file): array|false
    {
        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            // 将关联数组转为索引数组
            return array_map('array_values', $rows);
        } catch (\Throwable $e) {
            Log::error('Excel文件读取失败', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * 读取 CSV 文件
     */
    private function readCsvFile(UploadedFile $file): array|false
    {
        try {
            $path = $file->getRealPath();
            $handle = fopen($path, 'r');
            if ($handle === false) {
                return false;
            }

            $rows = [];
            while (($data = fgetcsv($handle)) !== false) {
                // 处理编码：CSV 文件可能是 GBK 编码
                $rows[] = array_map(function ($cell) {
                    $detected = mb_detect_encoding($cell, ['UTF-8', 'GBK', 'GB2312', 'BIG5'], true);
                    if ($detected && $detected !== 'UTF-8') {
                        return mb_convert_encoding($cell, 'UTF-8', $detected);
                    }
                    return $cell;
                }, $data);
            }
            fclose($handle);

            return $rows;
        } catch (\Throwable $e) {
            Log::error('CSV文件读取失败', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * 生成 CSV 模板文件
     *
     * @param array $headers 表头
     * @param string $fileName 文件名（不含扩展名）
     * @return string 临时文件路径
     */
    private function generateCsvFile(array $headers, string $fileName): string
    {
        $tempDir = sys_get_temp_dir();
        $path = $tempDir . DIRECTORY_SEPARATOR . $fileName . '.csv';

        $handle = fopen($path, 'w');
        // 写入 BOM 头，确保 Excel 打开时中文不乱码
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers);
        fclose($handle);

        return $path;
    }

    /**
     * 机构表头映射
     *
     * 将中文表头映射到列索引
     */
    private function mapInstitutionHeaders(array $headers): array
    {
        return $this->buildHeaderMap($headers, [
            'name' => ['机构名称', '名称'],
            'short_name' => ['简称', '短名称'],
            'type' => ['类型', '机构类型'],
            'level' => ['等级', '级别'],
            'region_code' => ['区县区划代码', '区划代码', '区域代码'],
            'street_code' => ['街道区划代码', '街道代码'],
            'address' => ['地址'],
            'phone' => ['电话', '联系电话'],
            'introduction' => ['简介', '介绍'],
        ]);
    }

    /**
     * 医生表头映射
     */
    private function mapDoctorHeaders(array $headers): array
    {
        return $this->buildHeaderMap($headers, [
            'institution_name' => ['所属机构', '机构名称', '机构'],
            'name' => ['医生姓名', '姓名', '医生'],
            'code' => ['工号', '编码'],
            'gender' => ['性别'],
            'title' => ['职称', '职务'],
            'is_expert' => ['是否名医', '名医'],
            'specialty' => ['擅长', '专长', '特长'],
            'department_name' => ['科室名称', '科室'],
            'introduction' => ['简介', '介绍'],
        ]);
    }

    /**
     * 科室表头映射
     */
    private function mapDepartmentHeaders(array $headers): array
    {
        return $this->buildHeaderMap($headers, [
            'institution_name' => ['所属机构', '机构名称', '机构'],
            'name' => ['科室名称', '名称'],
            'parent_name' => ['上级科室', '父科室'],
            'introduction' => ['简介', '介绍'],
            'sort' => ['排序', '序号'],
        ]);
    }

    /**
     * 构建表头映射
     *
     * 将中文表头名称匹配到列索引，支持带*号的必填标记
     */
    private function buildHeaderMap(array $headers, array $fieldMap): array
    {
        $result = [];
        foreach ($fieldMap as $field => $keywords) {
            $result[$field] = null;
            foreach ($headers as $index => $header) {
                $header = trim(str_replace('*', '', (string) $header));
                if (in_array($header, $keywords)) {
                    $result[$field] = $index;
                    break;
                }
            }
        }

        return $result;
    }

    /**
     * 获取单元格值
     */
    private function getCellValue(array $row, ?int $index): string
    {
        if ($index === null || !isset($row[$index])) {
            return '';
        }

        return trim((string) $row[$index]);
    }

    /**
     * 解析性别
     */
    private function parseGender(string $value): int
    {
        if ($value === '男' || $value === '1') {
            return 1;
        }
        if ($value === '女' || $value === '2') {
            return 2;
        }

        return 0;
    }

    /**
     * 解析布尔值
     */
    private function parseBoolean(string $value): int
    {
        if (in_array($value, ['是', '1', 'true', 'yes', 'Y'], true)) {
            return 1;
        }

        return 0;
    }
}
