<?php
/**
 * 名医预约应用测试数据填充脚本
 * 使用方式：php artisan tinker --execute="require 'app/Apps/CmsproAppointment/seed_test_data.php';"
 */

use Illuminate\Support\Facades\DB;

echo "=== 开始填充测试数据 ===" . PHP_EOL;

// 1. 机构数据
$institutions = [
    ['name' => '广州康源医院', 'short_name' => '康源医院', 'type' => 1, 'level' => '三甲', 'province' => '广东', 'city' => '广州', 'district' => '天河区', 'region_code' => '440106', 'street_code' => null, 'address' => '天河路123号', 'phone' => '020-12345678', 'introduction' => '广州康源医院是一所集医疗、教学、科研为一体的大型综合性三级甲等医院。', 'is_featured' => 1, 'sort' => 0, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['name' => '北京协和医院', 'short_name' => '协和医院', 'type' => 1, 'level' => '三甲', 'province' => '北京', 'city' => '北京', 'district' => '东城区', 'region_code' => '110101', 'street_code' => null, 'address' => '帅府园1号', 'phone' => '010-69156699', 'introduction' => '北京协和医院是中国最著名的医院之一，集医疗、教学、科研于一体。', 'is_featured' => 1, 'sort' => 1, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['name' => '上海瑞金医院', 'short_name' => '瑞金医院', 'type' => 1, 'level' => '三甲', 'province' => '上海', 'city' => '上海', 'district' => '黄浦区', 'region_code' => '310101', 'street_code' => null, 'address' => '瑞金二路197号', 'phone' => '021-64370045', 'introduction' => '上海瑞金医院是一所百年名院，全国知名的三级甲等综合性医院。', 'is_featured' => 1, 'sort' => 2, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['name' => '天河区社区卫生服务中心', 'short_name' => '天河社区', 'type' => 5, 'level' => '未评级', 'province' => '广东', 'city' => '广州', 'district' => '天河区', 'region_code' => '440106', 'street_code' => null, 'address' => '体育西路88号', 'phone' => '020-87654321', 'introduction' => '天河区社区卫生服务中心提供基本公共卫生服务和基本医疗服务。', 'is_featured' => 0, 'sort' => 3, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['name' => '仁心中医诊所', 'short_name' => '仁心中医', 'type' => 10, 'level' => '未评级', 'province' => '广东', 'city' => '广州', 'district' => '越秀区', 'region_code' => '440104', 'street_code' => null, 'address' => '北京路66号', 'phone' => '020-88886666', 'introduction' => '仁心中医诊所由资深中医师创办，专注中医调理与养生。', 'is_featured' => 0, 'sort' => 4, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
];

foreach ($institutions as $inst) {
    $exists = DB::table('app_cmspro_appointment_institutions')->where('name', $inst['name'])->exists();
    if (!$exists) {
        DB::table('app_cmspro_appointment_institutions')->insert($inst);
    }
}
echo "机构数据填充完成" . PHP_EOL;

// 获取机构ID
$instIds = [];
$instRows = DB::table('app_cmspro_appointment_institutions')->get();
foreach ($instRows as $row) {
    $instIds[$row->name] = $row->id;
}

// 2. 科室数据
$departments = [
    // 康源医院科室
    ['institution_id' => $instIds['广州康源医院'] ?? 1, 'name' => '内科', 'parent_id' => 0, 'introduction' => '内科是医院最大的临床科室之一', 'consultation_fee_enabled' => 1, 'consultation_fee_default' => 30.00, 'consultation_fee_config' => json_encode([['start' => '08:00', 'end' => '12:00', 'fee' => 30], ['start' => '14:00', 'end' => '18:00', 'fee' => 50]]), 'sort' => 0, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['广州康源医院'] ?? 1, 'name' => '心血管内科', 'parent_id' => 0, 'introduction' => '心血管内科专注于心脏及血管疾病的诊治', 'consultation_fee_enabled' => 1, 'consultation_fee_default' => 50.00, 'consultation_fee_config' => json_encode([['start' => '08:00', 'end' => '12:00', 'fee' => 50], ['start' => '14:00', 'end' => '18:00', 'fee' => 80]]), 'sort' => 1, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['广州康源医院'] ?? 1, 'name' => '外科', 'parent_id' => 0, 'introduction' => '外科涵盖普外、骨外、泌尿外等亚专科', 'consultation_fee_enabled' => 1, 'consultation_fee_default' => 40.00, 'consultation_fee_config' => null, 'sort' => 2, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['广州康源医院'] ?? 1, 'name' => '妇产科', 'parent_id' => 0, 'introduction' => '妇产科提供妇科和产科的全方位服务', 'consultation_fee_enabled' => 0, 'consultation_fee_default' => 0, 'consultation_fee_config' => null, 'sort' => 3, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['广州康源医院'] ?? 1, 'name' => '儿科', 'parent_id' => 0, 'introduction' => '儿科专注于儿童疾病的诊治', 'consultation_fee_enabled' => 0, 'consultation_fee_default' => 0, 'consultation_fee_config' => null, 'sort' => 4, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['广州康源医院'] ?? 1, 'name' => '中医科', 'parent_id' => 0, 'introduction' => '中医科提供传统中医诊疗服务', 'consultation_fee_enabled' => 1, 'consultation_fee_default' => 35.00, 'consultation_fee_config' => null, 'sort' => 5, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    // 协和医院科室
    ['institution_id' => $instIds['北京协和医院'] ?? 2, 'name' => '内科', 'parent_id' => 0, 'introduction' => '协和内科', 'consultation_fee_enabled' => 1, 'consultation_fee_default' => 80.00, 'consultation_fee_config' => json_encode([['start' => '08:00', 'end' => '12:00', 'fee' => 80], ['start' => '14:00', 'end' => '17:00', 'fee' => 100]]), 'sort' => 0, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['北京协和医院'] ?? 2, 'name' => '神经内科', 'parent_id' => 0, 'introduction' => '协和神经内科', 'consultation_fee_enabled' => 1, 'consultation_fee_default' => 100.00, 'consultation_fee_config' => null, 'sort' => 1, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['北京协和医院'] ?? 2, 'name' => '骨科', 'parent_id' => 0, 'introduction' => '协和骨科', 'consultation_fee_enabled' => 1, 'consultation_fee_default' => 90.00, 'consultation_fee_config' => null, 'sort' => 2, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    // 瑞金医院科室
    ['institution_id' => $instIds['上海瑞金医院'] ?? 3, 'name' => '内分泌科', 'parent_id' => 0, 'introduction' => '瑞金内分泌科全国领先', 'consultation_fee_enabled' => 1, 'consultation_fee_default' => 70.00, 'consultation_fee_config' => null, 'sort' => 0, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['上海瑞金医院'] ?? 3, 'name' => '血液科', 'parent_id' => 0, 'introduction' => '瑞金血液科', 'consultation_fee_enabled' => 1, 'consultation_fee_default' => 70.00, 'consultation_fee_config' => null, 'sort' => 1, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
];

foreach ($departments as $dept) {
    $exists = DB::table('app_cmspro_appointment_departments')
        ->where('institution_id', $dept['institution_id'])
        ->where('name', $dept['name'])
        ->exists();
    if (!$exists) {
        DB::table('app_cmspro_appointment_departments')->insert($dept);
    }
}
echo "科室数据填充完成" . PHP_EOL;

// 获取科室ID
$deptIds = [];
$deptRows = DB::table('app_cmspro_appointment_departments')->get();
foreach ($deptRows as $row) {
    $key = $row->institution_id . '_' . $row->name;
    $deptIds[$key] = $row->id;
}

// 3. 医生数据
$doctors = [
    ['institution_id' => $instIds['广州康源医院'] ?? 1, 'name' => '张明华', 'code' => 'KY001', 'gender' => 1, 'title' => '主任医师', 'is_expert' => 1, 'specialty' => '心血管疾病、高血压、冠心病', 'introduction' => '张明华主任医师从医30年，擅长心血管疾病的诊治，曾获国家科技进步奖。', 'is_suspended' => 0, 'is_featured' => 1, 'sort' => 0, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['广州康源医院'] ?? 1, 'name' => '李秀芳', 'code' => 'KY002', 'gender' => 2, 'title' => '副主任医师', 'is_expert' => 1, 'specialty' => '妇产科、高危妊娠', 'introduction' => '李秀芳副主任医师擅长高危妊娠管理及妇科微创手术。', 'is_suspended' => 0, 'is_featured' => 1, 'sort' => 1, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['广州康源医院'] ?? 1, 'name' => '王建国', 'code' => 'KY003', 'gender' => 1, 'title' => '主治医师', 'is_expert' => 0, 'specialty' => '普外科、腹腔镜手术', 'introduction' => '王建国主治医师擅长腹腔镜微创手术。', 'is_suspended' => 0, 'is_featured' => 0, 'sort' => 2, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['广州康源医院'] ?? 1, 'name' => '陈晓燕', 'code' => 'KY004', 'gender' => 2, 'title' => '主任医师', 'is_expert' => 1, 'specialty' => '中医内科、脾胃调理', 'introduction' => '陈晓燕主任医师是广东省名中医，擅长脾胃病中医调理。', 'is_suspended' => 0, 'is_featured' => 1, 'sort' => 3, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['广州康源医院'] ?? 1, 'name' => '刘伟民', 'code' => 'KY005', 'gender' => 1, 'title' => '副主任医师', 'is_expert' => 0, 'specialty' => '儿科、新生儿疾病', 'introduction' => '刘伟民副主任医师擅长新生儿疾病诊治。', 'is_suspended' => 0, 'is_featured' => 0, 'sort' => 4, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['北京协和医院'] ?? 2, 'name' => '赵德明', 'code' => 'XH001', 'gender' => 1, 'title' => '主任医师', 'is_expert' => 1, 'specialty' => '神经内科、帕金森病', 'introduction' => '赵德明主任医师是国内神经内科权威专家。', 'is_suspended' => 0, 'is_featured' => 1, 'sort' => 0, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['北京协和医院'] ?? 2, 'name' => '孙丽华', 'code' => 'XH002', 'gender' => 2, 'title' => '主任医师', 'is_expert' => 1, 'specialty' => '骨科、关节置换', 'introduction' => '孙丽华主任医师擅长关节置换手术。', 'is_suspended' => 0, 'is_featured' => 1, 'sort' => 1, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['上海瑞金医院'] ?? 3, 'name' => '周文博', 'code' => 'RJ001', 'gender' => 1, 'title' => '主任医师', 'is_expert' => 1, 'specialty' => '内分泌疾病、糖尿病', 'introduction' => '周文博主任医师是国内内分泌领域知名专家。', 'is_suspended' => 0, 'is_featured' => 1, 'sort' => 0, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['institution_id' => $instIds['上海瑞金医院'] ?? 3, 'name' => '吴美玲', 'code' => 'RJ002', 'gender' => 2, 'title' => '副主任医师', 'is_expert' => 0, 'specialty' => '血液科、白血病', 'introduction' => '吴美玲副主任医师擅长白血病诊治。', 'is_suspended' => 0, 'is_featured' => 0, 'sort' => 1, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    // 停诊医生
    ['institution_id' => $instIds['广州康源医院'] ?? 1, 'name' => '黄志强', 'code' => 'KY006', 'gender' => 1, 'title' => '主任医师', 'is_expert' => 1, 'specialty' => '心血管介入', 'introduction' => '黄志强主任医师目前外出进修，暂停门诊。', 'is_suspended' => 1, 'suspend_reason' => '外出进修', 'suspend_start_date' => '2026-06-01', 'suspend_end_date' => '2026-09-01', 'is_featured' => 0, 'sort' => 5, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
];

foreach ($doctors as $doc) {
    $exists = DB::table('app_cmspro_appointment_doctors')
        ->where('institution_id', $doc['institution_id'])
        ->where('code', $doc['code'])
        ->exists();
    if (!$exists) {
        DB::table('app_cmspro_appointment_doctors')->insert($doc);
    }
}
echo "医生数据填充完成" . PHP_EOL;

// 获取医生ID
$doctorIds = [];
$doctorRows = DB::table('app_cmspro_appointment_doctors')->get();
foreach ($doctorRows as $row) {
    $doctorIds[$row->code] = $row->id;
}

// 4. 医生科室关联 + 出诊配置
$doctorDepts = [
    ['doctor_code' => 'KY001', 'dept_key' => ($instIds['广州康源医院'] ?? 1) . '_心血管内科', 'is_primary' => 1, 'consultation_fee' => 100.00, 'consultation_days' => [1, 2, 3, 4, 5], 'consultation_hours' => [['start' => '08:00', 'end' => '12:00', 'max_appointments' => 15], ['start' => '14:00', 'end' => '17:00', 'max_appointments' => 10]]],
    ['doctor_code' => 'KY001', 'dept_key' => ($instIds['广州康源医院'] ?? 1) . '_内科', 'is_primary' => 0, 'consultation_fee' => 80.00, 'consultation_days' => [6], 'consultation_hours' => [['start' => '08:00', 'end' => '12:00', 'max_appointments' => 10]]],
    ['doctor_code' => 'KY002', 'dept_key' => ($instIds['广州康源医院'] ?? 1) . '_妇产科', 'is_primary' => 1, 'consultation_fee' => 60.00, 'consultation_days' => [1, 3, 5], 'consultation_hours' => [['start' => '08:00', 'end' => '12:00', 'max_appointments' => 12], ['start' => '14:00', 'end' => '17:00', 'max_appointments' => 8]]],
    ['doctor_code' => 'KY003', 'dept_key' => ($instIds['广州康源医院'] ?? 1) . '_外科', 'is_primary' => 1, 'consultation_fee' => 40.00, 'consultation_days' => [1, 2, 4, 5], 'consultation_hours' => [['start' => '08:00', 'end' => '12:00', 'max_appointments' => 20]]],
    ['doctor_code' => 'KY004', 'dept_key' => ($instIds['广州康源医院'] ?? 1) . '_中医科', 'is_primary' => 1, 'consultation_fee' => 80.00, 'consultation_days' => [2, 4, 6], 'consultation_hours' => [['start' => '08:00', 'end' => '12:00', 'max_appointments' => 10], ['start' => '14:00', 'end' => '17:00', 'max_appointments' => 8]]],
    ['doctor_code' => 'KY005', 'dept_key' => ($instIds['广州康源医院'] ?? 1) . '_儿科', 'is_primary' => 1, 'consultation_fee' => 35.00, 'consultation_days' => [1, 2, 3, 4, 5], 'consultation_hours' => [['start' => '08:00', 'end' => '12:00', 'max_appointments' => 25]]],
    ['doctor_code' => 'XH001', 'dept_key' => ($instIds['北京协和医院'] ?? 2) . '_神经内科', 'is_primary' => 1, 'consultation_fee' => 200.00, 'consultation_days' => [2, 4], 'consultation_hours' => [['start' => '08:00', 'end' => '11:00', 'max_appointments' => 8]]],
    ['doctor_code' => 'XH002', 'dept_key' => ($instIds['北京协和医院'] ?? 2) . '_骨科', 'is_primary' => 1, 'consultation_fee' => 150.00, 'consultation_days' => [1, 3, 5], 'consultation_hours' => [['start' => '08:00', 'end' => '12:00', 'max_appointments' => 10]]],
    ['doctor_code' => 'RJ001', 'dept_key' => ($instIds['上海瑞金医院'] ?? 3) . '_内分泌科', 'is_primary' => 1, 'consultation_fee' => 180.00, 'consultation_days' => [1, 2, 4], 'consultation_hours' => [['start' => '08:00', 'end' => '12:00', 'max_appointments' => 12]]],
    ['doctor_code' => 'RJ002', 'dept_key' => ($instIds['上海瑞金医院'] ?? 3) . '_血液科', 'is_primary' => 1, 'consultation_fee' => 100.00, 'consultation_days' => [3, 5], 'consultation_hours' => [['start' => '14:00', 'end' => '17:00', 'max_appointments' => 8]]],
];

foreach ($doctorDepts as $dd) {
    $doctorId = $doctorIds[$dd['doctor_code']] ?? null;
    $deptId = $deptIds[$dd['dept_key']] ?? null;
    if (!$doctorId || !$deptId) {
        echo "跳过: doctor_code={$dd['doctor_code']}, dept_key={$dd['dept_key']}" . PHP_EOL;
        continue;
    }
    $exists = DB::table('app_cmspro_appointment_doctor_departments')
        ->where('doctor_id', $doctorId)
        ->where('department_id', $deptId)
        ->exists();
    if (!$exists) {
        DB::table('app_cmspro_appointment_doctor_departments')->insert([
            'doctor_id' => $doctorId,
            'department_id' => $deptId,
            'is_primary' => $dd['is_primary'],
            'consultation_fee' => $dd['consultation_fee'],
            'consultation_days' => json_encode($dd['consultation_days']),
            'consultation_hours' => json_encode($dd['consultation_hours']),
            'sort' => 0,
            'status' => 1,
            'create_time' => now(),
            'update_time' => now(),
        ]);
    }
}
echo "医生科室关联填充完成" . PHP_EOL;

// 5. 患者数据
$patients = [
    ['user_id' => 1, 'name' => '张三', 'gender' => 1, 'age' => 35, 'birthday' => '1991-03-15', 'phone' => '13800138001', 'id_card' => '440106199103150011', 'address' => '广州市天河区天河路1号', 'is_default' => 1, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['user_id' => 1, 'name' => '张小四', 'gender' => 2, 'age' => 8, 'birthday' => '2018-07-20', 'phone' => '', 'id_card' => '', 'address' => '广州市天河区天河路1号', 'is_default' => 0, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['user_id' => 2, 'name' => '李四', 'gender' => 1, 'age' => 52, 'birthday' => '1974-11-08', 'phone' => '13900139002', 'id_card' => '110101197411080022', 'address' => '北京市东城区帅府园2号', 'is_default' => 1, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
    ['user_id' => 3, 'name' => '王五', 'gender' => 1, 'age' => 45, 'birthday' => '1981-05-22', 'phone' => '13700137003', 'id_card' => '310101198105220033', 'address' => '上海市黄浦区瑞金二路3号', 'is_default' => 1, 'status' => 1, 'create_time' => now(), 'update_time' => now()],
];

foreach ($patients as $p) {
    $exists = DB::table('app_cmspro_appointment_patients')
        ->where('user_id', $p['user_id'])
        ->where('name', $p['name'])
        ->exists();
    if (!$exists) {
        DB::table('app_cmspro_appointment_patients')->insert($p);
    }
}
echo "患者数据填充完成" . PHP_EOL;

// 6. 预约数据（创建几条不同状态的预约）
$patientRows = DB::table('app_cmspro_appointment_patients')->get();
$patientIds = [];
foreach ($patientRows as $row) {
    $patientIds[$row->name] = $row->id;
}

$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$yesterday = date('Y-m-d', strtotime('-1 day'));

$appointments = [
    ['order_no' => 'APT' . date('Ymd') . '000001', 'patient_id' => $patientIds['张三'] ?? 1, 'user_id' => 1, 'institution_id' => $instIds['广州康源医院'] ?? 1, 'doctor_id' => $doctorIds['KY001'] ?? 1, 'department_id' => $deptIds[($instIds['广州康源医院'] ?? 1) . '_心血管内科'] ?? 1, 'appointment_date' => $tomorrow, 'time_slot_start' => '08:00', 'time_slot_end' => '12:00', 'consultation_fee' => 50.00, 'fee_source' => 'department_period', 'channel' => 'h5', 'source' => 1, 'consult_content' => '近期血压偏高，需调整用药', 'status' => 0, 'pay_status' => 0, 'create_time' => now(), 'update_time' => now()],
    ['order_no' => 'APT' . date('Ymd') . '000002', 'patient_id' => $patientIds['张三'] ?? 1, 'user_id' => 1, 'institution_id' => $instIds['广州康源医院'] ?? 1, 'doctor_id' => $doctorIds['KY004'] ?? 4, 'department_id' => $deptIds[($instIds['广州康源医院'] ?? 1) . '_中医科'] ?? 6, 'appointment_date' => $tomorrow, 'time_slot_start' => '14:00', 'time_slot_end' => '17:00', 'consultation_fee' => 35.00, 'fee_source' => 'department_default', 'channel' => 'web', 'source' => 1, 'consult_content' => '脾胃不适，需要中医调理', 'status' => 1, 'pay_status' => 0, 'confirmed_at' => now(), 'create_time' => now(), 'update_time' => now()],
    ['order_no' => 'APT' . date('Ymd') . '000003', 'patient_id' => $patientIds['李四'] ?? 2, 'user_id' => 2, 'institution_id' => $instIds['北京协和医院'] ?? 2, 'doctor_id' => $doctorIds['XH001'] ?? 6, 'department_id' => $deptIds[($instIds['北京协和医院'] ?? 2) . '_神经内科'] ?? 7, 'appointment_date' => $yesterday, 'time_slot_start' => '08:00', 'time_slot_end' => '11:00', 'consultation_fee' => 200.00, 'fee_source' => 'doctor_department', 'channel' => 'mini_program', 'source' => 1, 'consult_content' => '手部震颤，疑似帕金森', 'status' => 4, 'pay_status' => 2, 'paid_at' => date('Y-m-d H:i:s', strtotime('-1 day')), 'confirmed_at' => date('Y-m-d H:i:s', strtotime('-1 day')), 'create_time' => date('Y-m-d H:i:s', strtotime('-2 day')), 'update_time' => now()],
    ['order_no' => 'APT' . date('Ymd') . '000004', 'patient_id' => $patientIds['王五'] ?? 3, 'user_id' => 3, 'institution_id' => $instIds['上海瑞金医院'] ?? 3, 'doctor_id' => $doctorIds['RJ001'] ?? 8, 'department_id' => $deptIds[($instIds['上海瑞金医院'] ?? 3) . '_内分泌科'] ?? 9, 'appointment_date' => $today, 'time_slot_start' => '08:00', 'time_slot_end' => '12:00', 'consultation_fee' => 70.00, 'fee_source' => 'department_default', 'channel' => 'h5', 'source' => 1, 'consult_content' => '血糖控制不佳', 'status' => 1, 'pay_status' => 0, 'confirmed_at' => now(), 'create_time' => now(), 'update_time' => now()],
    ['order_no' => 'APT' . date('Ymd') . '000005', 'patient_id' => $patientIds['张三'] ?? 1, 'user_id' => 1, 'institution_id' => $instIds['广州康源医院'] ?? 1, 'doctor_id' => $doctorIds['KY002'] ?? 2, 'department_id' => $deptIds[($instIds['广州康源医院'] ?? 1) . '_妇产科'] ?? 4, 'appointment_date' => $yesterday, 'time_slot_start' => '08:00', 'time_slot_end' => '12:00', 'consultation_fee' => 60.00, 'fee_source' => 'doctor_department', 'channel' => 'manual', 'source' => 2, 'consult_content' => '产检', 'status' => 7, 'pay_status' => 0, 'cancelled_at' => date('Y-m-d H:i:s', strtotime('-1 day')), 'cancel_reason' => '临时有事', 'create_time' => date('Y-m-d H:i:s', strtotime('-3 day')), 'update_time' => now()],
];

foreach ($appointments as $apt) {
    $exists = DB::table('app_cmspro_appointment_appointments')
        ->where('order_no', $apt['order_no'])
        ->exists();
    if (!$exists) {
        DB::table('app_cmspro_appointment_appointments')->insert($apt);
    }
}
echo "预约数据填充完成" . PHP_EOL;

// 7. 预约日志
$logAppointments = DB::table('app_cmspro_appointment_appointments')->get();
foreach ($logAppointments as $apt) {
    $exists = DB::table('app_cmspro_appointment_logs')
        ->where('appointment_id', $apt->id)
        ->where('action', 'created')
        ->exists();
    if (!$exists) {
        DB::table('app_cmspro_appointment_logs')->insert([
            'appointment_id' => $apt->id,
            'action' => 'created',
            'old_status' => null,
            'new_status' => $apt->status,
            'operator_id' => $apt->user_id,
            'operator_type' => 'user',
            'remark' => '创建预约',
            'create_time' => $apt->create_time,
        ]);
    }
}
echo "预约日志填充完成" . PHP_EOL;

// 统计
echo PHP_EOL . "=== 数据统计 ===" . PHP_EOL;
echo "机构: " . DB::table('app_cmspro_appointment_institutions')->count() . PHP_EOL;
echo "科室: " . DB::table('app_cmspro_appointment_departments')->count() . PHP_EOL;
echo "医生: " . DB::table('app_cmspro_appointment_doctors')->count() . PHP_EOL;
echo "医生科室关联: " . DB::table('app_cmspro_appointment_doctor_departments')->count() . PHP_EOL;
echo "患者: " . DB::table('app_cmspro_appointment_patients')->count() . PHP_EOL;
echo "预约: " . DB::table('app_cmspro_appointment_appointments')->count() . PHP_EOL;
echo "预约日志: " . DB::table('app_cmspro_appointment_logs')->count() . PHP_EOL;
echo "疾病: " . DB::table('app_cmspro_appointment_diseases')->count() . PHP_EOL;

echo PHP_EOL . "=== 测试数据填充完成 ===" . PHP_EOL;
