<?php

namespace Tests\Feature;

use App\Enums\AppStatus;
use App\Models\AdminUser;
use App\Models\AdminUserExtField;
use App\Models\AppModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * 应用停用后扩展字段隔离测试
 *
 * 覆盖两条需求：
 * 1. 应用停用（非 ENABLED）后，其注册的扩展字段不再出现在用户表单与用户详情中；
 * 2. 应用停用期间编辑用户，不得改动该应用的扩展字段数据（含医院绑定关联表）。
 *
 * 判定基准与框架保持一致：仅 AppStatus::ENABLED 视为启用，
 * INSTALLED / DISABLED 以及 apps 表无记录均视为未启用。
 *
 * 「扩展字段管理」弹窗刻意不传 scope，保留全量字段以便管理员清理残留。
 */
class AdminUserExtFieldAppDisabledTest extends TestCase
{
    use RefreshDatabase;

    private const DEMO_APP_ID = 'cmspro.demo';

    private const CHILDREHAB_APP_ID = 'cmspro.childrehab';

    private const HOSPITAL_TABLE = 'app_cmspro_childrehab_admin_user_hospitals';

    private AdminUser $super;

    private AdminUser $target;

    protected function setUp(): void
    {
        parent::setUp();

        // 首个创建的 AdminUser 取得 id=1，命中 UserService::isSuperPrivileged 的 id===1 分支
        $this->super = $this->createUser('superadmin');
        $this->target = $this->createUser('doctor01');
    }

    /**
     * 需求 1：应用停用时，表单数据源不返回该应用的扩展字段
     */
    public function test_form_scope_hides_fields_of_disabled_app(): void
    {
        $this->createApp(self::DEMO_APP_ID, AppStatus::DISABLED);
        $this->defineField('demo_no', '示例工号', self::DEMO_APP_ID);
        $this->defineField('framework_note', '框架备注', null);

        $names = $this->fetchFieldNames('/api/admin/admin-user-ext-fields?scope=form');

        $this->assertNotContains('demo_no', $names);
        $this->assertContains('framework_note', $names);
    }

    /**
     * 需求 1 反向：应用启用时字段照常返回（主路径未被破坏）
     */
    public function test_form_scope_shows_fields_of_enabled_app(): void
    {
        $this->createApp(self::DEMO_APP_ID, AppStatus::ENABLED);
        $this->defineField('demo_no', '示例工号', self::DEMO_APP_ID);

        $names = $this->fetchFieldNames('/api/admin/admin-user-ext-fields?scope=form');

        $this->assertContains('demo_no', $names);
    }

    /**
     * 字段管理弹窗不传 scope，仍能看到停用应用的字段，保留清理入口
     */
    public function test_manage_endpoint_returns_fields_of_disabled_app(): void
    {
        $this->createApp(self::DEMO_APP_ID, AppStatus::DISABLED);
        $this->defineField('demo_no', '示例工号', self::DEMO_APP_ID);
        $this->defineField('framework_note', '框架备注', null);

        $names = $this->fetchFieldNames('/api/admin/admin-user-ext-fields');

        $this->assertContains('demo_no', $names);
        $this->assertContains('framework_note', $names);
    }

    /**
     * 仅「已安装」而未启用的应用，其字段同样不显示
     */
    public function test_form_scope_hides_fields_of_installed_but_not_enabled_app(): void
    {
        $this->createApp(self::DEMO_APP_ID, AppStatus::INSTALLED);
        $this->defineField('demo_no', '示例工号', self::DEMO_APP_ID);

        $names = $this->fetchFieldNames('/api/admin/admin-user-ext-fields?scope=form');

        $this->assertNotContains('demo_no', $names);
    }

    /**
     * 需求 1：用户详情不返回停用应用的扩展字段值（历史数据仍留在库中）
     */
    public function test_show_omits_ext_data_of_disabled_app(): void
    {
        $this->createApp(self::DEMO_APP_ID, AppStatus::DISABLED);
        $demoField = $this->defineField('demo_no', '示例工号', self::DEMO_APP_ID);
        $noteField = $this->defineField('framework_note', '框架备注', null);
        $this->seedExtData($demoField->id, 'D-1');
        $this->seedExtData($noteField->id, 'N-1');

        $response = $this->actingAs($this->super, 'admin')
            ->getJson("/api/admin/users/{$this->target->id}");

        $response->assertOk();
        $extFields = $response->json('data.ext_fields');
        $this->assertArrayNotHasKey('demo_no', $extFields);
        $this->assertSame('N-1', $extFields['framework_note']);

        // 历史数据未被删除，重新启用应用后应可恢复
        $this->assertSame('D-1', $this->readExtData($demoField->id));
    }

    /**
     * 需求 2：停用期间编辑用户，不得改动该应用的扩展字段数据
     */
    public function test_update_keeps_ext_data_of_disabled_app_untouched(): void
    {
        $this->createApp(self::DEMO_APP_ID, AppStatus::DISABLED);
        $demoField = $this->defineField('demo_no', '示例工号', self::DEMO_APP_ID);
        $noteField = $this->defineField('framework_note', '框架备注', null);
        $this->seedExtData($demoField->id, 'D-1');

        $response = $this->actingAs($this->super, 'admin')
            ->putJson("/api/admin/users/{$this->target->id}", [
                'name' => '医生一号',
                'ext_fields' => [
                    'demo_no' => 'D-2',          // 停用应用的字段：应被忽略
                    'framework_note' => 'N-9',   // 框架自有字段：应正常写入
                ],
            ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        $this->assertSame('D-1', $this->readExtData($demoField->id));
        $this->assertSame('N-9', $this->readExtData($noteField->id));
    }

    /**
     * 需求 2：停用期间编辑用户，不得改动该应用的医院绑定关联表
     */
    public function test_update_keeps_hospital_bindings_untouched_when_app_disabled(): void
    {
        $this->createApp(self::CHILDREHAB_APP_ID, AppStatus::DISABLED);
        $hospitalField = $this->defineField('hospital_id', '所属医院', self::CHILDREHAB_APP_ID, 'select', [
            'multiple' => true,
            'options' => [],
        ]);
        $this->createHospitalTable();
        $this->bindHospitals([99]);

        $response = $this->actingAs($this->super, 'admin')
            ->putJson("/api/admin/users/{$this->target->id}", [
                'name' => '医生一号',
                'ext_fields' => ['hospital_id' => [10, 20]],
            ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);

        // 关联表旧绑定原样保留，未被 delete + insert 覆盖
        $bound = DB::table(self::HOSPITAL_TABLE)
            ->where('admin_user_id', $this->target->id)
            ->pluck('hospital_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $this->assertSame([99], $bound);

        // 扩展数据表同样不写入
        $this->assertNull($this->readExtData($hospitalField->id));
    }

    /**
     * 需求 1（来源列）：字段列表返回所属应用名称与启用标记
     *
     * 应用添加的字段返回 apps.name；后台管理账号手动添加的字段（app_id 为空）返回 null，
     * 由前端渲染为「后台添加」。app_enabled 供前端决定状态开关是否置灰。
     */
    public function test_list_returns_app_name_and_enabled_flag(): void
    {
        $this->createApp(self::CHILDREHAB_APP_ID, AppStatus::ENABLED, '儿康管理系统');
        $this->createApp(self::DEMO_APP_ID, AppStatus::DISABLED, 'Demo示例应用');
        $this->defineField('staff_no', '工号', self::CHILDREHAB_APP_ID);
        $this->defineField('demo_no', '示例工号', self::DEMO_APP_ID);
        $this->defineField('framework_note', '框架备注', null);

        $response = $this->actingAs($this->super, 'admin')
            ->getJson('/api/admin/admin-user-ext-fields');

        $response->assertOk();
        $response->assertJson(['code' => 0]);

        $fields = collect($response->json('data'))->keyBy('field_name');

        $this->assertSame('儿康管理系统', $fields['staff_no']['app_name']);
        $this->assertTrue($fields['staff_no']['app_enabled']);

        $this->assertSame('Demo示例应用', $fields['demo_no']['app_name']);
        $this->assertFalse($fields['demo_no']['app_enabled']);

        $this->assertNull($fields['framework_note']['app_name']);
        $this->assertTrue($fields['framework_note']['app_enabled']);
    }

    /**
     * 需求 3（多应用共存）：一个应用停用不得影响另一个启用应用的字段显示
     */
    public function test_form_scope_returns_enabled_app_fields_when_another_app_disabled(): void
    {
        $this->createApp(self::DEMO_APP_ID, AppStatus::DISABLED, 'Demo示例应用');
        $this->createApp(self::CHILDREHAB_APP_ID, AppStatus::ENABLED, '儿康管理系统');
        $this->defineField('demo_no', '示例工号', self::DEMO_APP_ID);
        $this->defineField('staff_no', '工号', self::CHILDREHAB_APP_ID);
        $this->defineField('hospital_id', '所属医院', self::CHILDREHAB_APP_ID, 'select');

        $names = $this->fetchFieldNames('/api/admin/admin-user-ext-fields?scope=form');

        $this->assertNotContains('demo_no', $names);
        $this->assertContains('staff_no', $names);
        $this->assertContains('hospital_id', $names);
    }

    /**
     * 请求字段列表接口并取出 field_name 集合
     *
     * @return string[]
     */
    private function fetchFieldNames(string $url): array
    {
        $response = $this->actingAs($this->super, 'admin')->getJson($url);
        $response->assertOk();
        $response->assertJson(['code' => 0]);

        return collect($response->json('data'))->pluck('field_name')->all();
    }

    /**
     * 创建后台用户
     */
    private function createUser(string $username): AdminUser
    {
        return AdminUser::create([
            'username' => $username,
            'password' => Hash::make('123456'),
            'name' => $username,
        ]);
    }

    /**
     * 写入应用记录
     *
     * @param string|null $name 应用名称，缺省时按 app_id 拼接，便于断言来源列文案
     */
    private function createApp(string $appId, AppStatus $status, ?string $name = null): AppModel
    {
        return AppModel::create([
            'app_id' => $appId,
            'name' => $name ?? '测试应用 ' . $appId,
            'status' => $status,
        ]);
    }

    /**
     * 定义扩展字段
     */
    private function defineField(
        string $fieldName,
        string $label,
        ?string $appId,
        string $type = 'text',
        array $options = []
    ): AdminUserExtField {
        return AdminUserExtField::create([
            'field_name' => $fieldName,
            'field_label' => $label,
            'field_type' => $type,
            'field_options' => $options,
            'app_id' => $appId,
            'sort' => 1,
            'status' => 1,
        ]);
    }

    /**
     * 预置目标用户的扩展字段值
     */
    private function seedExtData(int $fieldId, string $value): void
    {
        DB::table('admin_user_ext_data')->insert([
            'admin_user_id' => $this->target->id,
            'field_id' => $fieldId,
            'field_value' => $value,
            'create_time' => now(),
            'update_time' => now(),
        ]);
    }

    /**
     * 读取目标用户的扩展字段值
     */
    private function readExtData(int $fieldId): ?string
    {
        $value = DB::table('admin_user_ext_data')
            ->where('admin_user_id', $this->target->id)
            ->where('field_id', $fieldId)
            ->value('field_value');

        return $value === null ? null : (string) $value;
    }

    /**
     * 在测试库中临时创建应用关联表，模拟「应用已安装」的数据表状态
     */
    private function createHospitalTable(): void
    {
        Schema::create(self::HOSPITAL_TABLE, function ($table) {
            $table->id();
            $table->unsignedBigInteger('admin_user_id');
            $table->unsignedBigInteger('hospital_id');
            $table->timestamp('create_time')->nullable();
            $table->timestamp('update_time')->nullable();
        });
    }

    /**
     * 写入目标用户的医院绑定记录
     *
     * @param int[] $hospitalIds
     */
    private function bindHospitals(array $hospitalIds): void
    {
        $rows = [];
        foreach ($hospitalIds as $hospitalId) {
            $rows[] = [
                'admin_user_id' => $this->target->id,
                'hospital_id' => $hospitalId,
                'create_time' => now(),
                'update_time' => now(),
            ];
        }

        DB::table(self::HOSPITAL_TABLE)->insert($rows);
    }
}
