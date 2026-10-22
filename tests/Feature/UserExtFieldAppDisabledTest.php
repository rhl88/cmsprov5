<?php

namespace Tests\Feature;

use App\Enums\AppStatus;
use App\Models\AdminUser;
use App\Models\AppModel;
use App\Models\User;
use App\Models\UserExtField;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 前台用户：应用停用后扩展字段隔离测试
 *
 * 与 AdminUserExtFieldAppDisabledTest（后台用户版）对称，覆盖前台用户侧：
 * 1. 应用停用（非 ENABLED）后，其注册的扩展字段不再出现在前台用户表单与详情中；
 * 2. 应用停用期间编辑前台用户，不得改动该应用的扩展字段数据；
 * 3. 字段列表返回 app_name / app_enabled 派生属性，供来源列与状态开关置灰使用。
 *
 * 判定基准与框架保持一致：仅 AppStatus::ENABLED 视为启用，
 * INSTALLED / DISABLED 以及 apps 表无记录均视为未启用。
 *
 * 「扩展字段管理」弹窗刻意不传 scope，保留全量字段以便管理员清理残留。
 */
class UserExtFieldAppDisabledTest extends TestCase
{
    use RefreshDatabase;

    private const DEMO_APP_ID = 'cmspro.demo';

    private const CHILDREHAB_APP_ID = 'cmspro.childrehab';

    private AdminUser $super;

    private User $target;

    protected function setUp(): void
    {
        parent::setUp();

        // 后台超管：扩展字段管理接口需要管理员身份（首个 AdminUser 命中 id===1 超管分支）
        $this->super = $this->createAdmin('superadmin');
        $this->target = $this->createFrontUser('front01');
    }

    /**
     * 需求 1：应用停用时，表单数据源（scope=form）不返回该应用的扩展字段
     */
    public function test_form_scope_hides_fields_of_disabled_app(): void
    {
        $this->createApp(self::DEMO_APP_ID, AppStatus::DISABLED);
        $this->defineField('demo_tag', '示例标签', self::DEMO_APP_ID);
        $this->defineField('framework_note', '框架备注', null);

        $names = $this->fetchFieldNames('/api/admin/user-ext-fields?scope=form');

        $this->assertNotContains('demo_tag', $names);
        $this->assertContains('framework_note', $names);
    }

    /**
     * 需求 1 反向：应用启用时字段照常返回（主路径未被破坏）
     */
    public function test_form_scope_shows_fields_of_enabled_app(): void
    {
        $this->createApp(self::DEMO_APP_ID, AppStatus::ENABLED);
        $this->defineField('demo_tag', '示例标签', self::DEMO_APP_ID);

        $names = $this->fetchFieldNames('/api/admin/user-ext-fields?scope=form');

        $this->assertContains('demo_tag', $names);
    }

    /**
     * 字段管理弹窗不传 scope，仍能看到停用应用的字段，保留清理入口
     */
    public function test_manage_endpoint_returns_fields_of_disabled_app(): void
    {
        $this->createApp(self::DEMO_APP_ID, AppStatus::DISABLED);
        $this->defineField('demo_tag', '示例标签', self::DEMO_APP_ID);
        $this->defineField('framework_note', '框架备注', null);

        $names = $this->fetchFieldNames('/api/admin/user-ext-fields');

        $this->assertContains('demo_tag', $names);
        $this->assertContains('framework_note', $names);
    }

    /**
     * 仅「已安装」而未启用的应用，其字段同样不显示
     */
    public function test_form_scope_hides_fields_of_installed_but_not_enabled_app(): void
    {
        $this->createApp(self::DEMO_APP_ID, AppStatus::INSTALLED);
        $this->defineField('demo_tag', '示例标签', self::DEMO_APP_ID);

        $names = $this->fetchFieldNames('/api/admin/user-ext-fields?scope=form');

        $this->assertNotContains('demo_tag', $names);
    }

    /**
     * 需求 1：前台用户详情不返回停用应用的扩展字段值（历史数据仍留在库中）
     */
    public function test_show_omits_ext_data_of_disabled_app(): void
    {
        $this->createApp(self::DEMO_APP_ID, AppStatus::DISABLED);
        $demoField = $this->defineField('demo_tag', '示例标签', self::DEMO_APP_ID);
        $noteField = $this->defineField('framework_note', '框架备注', null);
        $this->seedExtData($demoField->id, 'D-1');
        $this->seedExtData($noteField->id, 'N-1');

        $response = $this->actingAs($this->super, 'admin')
            ->getJson("/api/admin/front-users/{$this->target->id}");

        $response->assertOk();
        $extFields = $response->json('data.ext_fields');
        $this->assertArrayNotHasKey('demo_tag', $extFields);
        $this->assertSame('N-1', $extFields['framework_note']);

        // 历史数据未被删除，重新启用应用后应可恢复
        $this->assertSame('D-1', $this->readExtData($demoField->id));
    }

    /**
     * 需求 2：停用期间编辑前台用户，不得改动该应用的扩展字段数据
     */
    public function test_update_keeps_ext_data_of_disabled_app_untouched(): void
    {
        $this->createApp(self::DEMO_APP_ID, AppStatus::DISABLED);
        $demoField = $this->defineField('demo_tag', '示例标签', self::DEMO_APP_ID);
        $noteField = $this->defineField('framework_note', '框架备注', null);
        $this->seedExtData($demoField->id, 'D-1');

        $response = $this->actingAs($this->super, 'admin')
            ->putJson("/api/admin/front-users/{$this->target->id}", [
                'ext_fields' => [
                    'demo_tag' => 'D-2',        // 停用应用的字段：应被忽略
                    'framework_note' => 'N-9',  // 框架自有字段：应正常写入
                ],
            ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        $this->assertSame('D-1', $this->readExtData($demoField->id));
        $this->assertSame('N-9', $this->readExtData($noteField->id));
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
        $this->defineField('child_tag', '儿康标签', self::CHILDREHAB_APP_ID);
        $this->defineField('demo_tag', '示例标签', self::DEMO_APP_ID);
        $this->defineField('framework_note', '框架备注', null);

        $response = $this->actingAs($this->super, 'admin')
            ->getJson('/api/admin/user-ext-fields');

        $response->assertOk();
        $response->assertJson(['code' => 0]);

        $fields = collect($response->json('data'))->keyBy('field_name');

        $this->assertSame('儿康管理系统', $fields['child_tag']['app_name']);
        $this->assertTrue($fields['child_tag']['app_enabled']);

        $this->assertSame('Demo示例应用', $fields['demo_tag']['app_name']);
        $this->assertFalse($fields['demo_tag']['app_enabled']);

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
        $this->defineField('demo_tag', '示例标签', self::DEMO_APP_ID);
        $this->defineField('child_tag', '儿康标签', self::CHILDREHAB_APP_ID);

        $names = $this->fetchFieldNames('/api/admin/user-ext-fields?scope=form');

        $this->assertNotContains('demo_tag', $names);
        $this->assertContains('child_tag', $names);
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
     * 创建前台用户
     */
    private function createFrontUser(string $username): User
    {
        return User::create([
            'username' => $username,
            'password' => Hash::make('123456'),
        ]);
    }

    /**
     * 创建后台超管账号
     */
    private function createAdmin(string $username): AdminUser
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
     * 定义前台用户扩展字段
     */
    private function defineField(
        string $fieldName,
        string $label,
        ?string $appId,
        string $type = 'text',
        array $options = []
    ): UserExtField {
        return UserExtField::create([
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
     * 预置目标前台用户的扩展字段值
     */
    private function seedExtData(int $fieldId, string $value): void
    {
        DB::table('user_ext_data')->insert([
            'user_id' => $this->target->id,
            'field_id' => $fieldId,
            'field_value' => $value,
            'create_time' => now(),
            'update_time' => now(),
        ]);
    }

    /**
     * 读取扩展数据表当前值
     */
    private function readExtData(int $fieldId): ?string
    {
        $row = DB::table('user_ext_data')
            ->where('user_id', $this->target->id)
            ->where('field_id', $fieldId)
            ->first();

        return $row->field_value ?? null;
    }
}
