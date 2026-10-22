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
 * 后台用户扩展字段「应用未安装」降级测试
 *
 * 背景：框架服务 UserExtFieldService::getAdminUserExtData() 与
 * UserService::syncHospitalBindings() 依赖 CmsproChildrehab 应用提供的
 * AdminUserHospital 模型及其关联表。当该应用未安装（模型类缺失）
 * 或迁移未执行（数据表缺失）时，用户详情接口 GET /api/admin/users/{id}
 * 与更新接口 PUT /api/admin/users/{id} 必须正常返回，不得抛 500。
 *
 * 测试库为 sqlite 内存库，仅执行框架迁移，
 * app_cmspro_childrehab_admin_user_hospitals 表默认不存在，
 * 天然复现「关联表缺失」这一失败模式；
 * 「模型类缺失」分支无法在测试中 mock（本地应用已安装），需部署环境实测。
 */
class AdminUserExtFieldFallbackTest extends TestCase
{
    use RefreshDatabase;

    /** 医院绑定关联表真实表名（见 AdminUserHospital::$table） */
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
     * 未定义任何扩展字段时，详情接口应正常返回空的 ext_fields
     *
     * 回归点：修复前 getAdminUserExtData() 无条件查询医院关联表，
     * 即便没有任何扩展字段定义也会因表缺失而 500。
     */
    public function test_show_returns_empty_ext_fields_when_no_field_defined(): void
    {
        $response = $this->actingAs($this->super, 'admin')
            ->getJson("/api/admin/users/{$this->target->id}");

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        $response->assertJsonPath('data.id', $this->target->id);
        $response->assertJsonPath('data.ext_fields', []);
    }

    /**
     * 定义了 hospital_id 多选字段但关联表缺失时，应降级为空数组
     */
    public function test_show_falls_back_to_empty_hospital_ids_when_table_missing(): void
    {
        $this->defineHospitalField();

        $response = $this->actingAs($this->super, 'admin')
            ->getJson("/api/admin/users/{$this->target->id}");

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        $response->assertJsonPath('data.ext_fields.hospital_id', []);
    }

    /**
     * 关联表存在且有绑定数据时，正常读取（验证降级逻辑未破坏主路径）
     */
    public function test_show_reads_hospital_ids_when_table_exists(): void
    {
        $this->defineHospitalField();
        $this->createHospitalTable();
        $this->bindHospitals($this->target->id, [10, 20]);

        $response = $this->actingAs($this->super, 'admin')
            ->getJson("/api/admin/users/{$this->target->id}");

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        // 服务层统一转为字符串数组
        $response->assertJsonPath('data.ext_fields.hospital_id', ['10', '20']);
    }

    /**
     * 其他扩展字段不受医院关联表缺失影响
     */
    public function test_show_returns_other_ext_fields_when_hospital_table_missing(): void
    {
        $this->defineHospitalField();
        $staffNoField = AdminUserExtField::create([
            'field_name' => 'staff_no',
            'field_label' => '工号',
            'field_type' => 'text',
            'app_id' => 'cmspro.childrehab',
            'sort' => 2,
            'status' => 1,
        ]);
        DB::table('admin_user_ext_data')->insert([
            'admin_user_id' => $this->target->id,
            'field_id' => $staffNoField->id,
            'field_value' => 'SN-001',
            'create_time' => now(),
            'update_time' => now(),
        ]);

        $response = $this->actingAs($this->super, 'admin')
            ->getJson("/api/admin/users/{$this->target->id}");

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        $response->assertJsonPath('data.ext_fields.hospital_id', []);
        $response->assertJsonPath('data.ext_fields.staff_no', 'SN-001');
    }

    /**
     * 用户不存在时返回业务错误码，而非 500
     */
    public function test_show_returns_business_error_when_user_missing(): void
    {
        $response = $this->actingAs($this->super, 'admin')
            ->getJson('/api/admin/users/999999');

        $response->assertJson(['code' => 40302]);
    }

    /**
     * 更新接口携带 hospital_id 但关联表缺失时，应静默跳过同步而非 500
     */
    public function test_update_skips_hospital_sync_when_table_missing(): void
    {
        $this->defineHospitalField();

        $response = $this->actingAs($this->super, 'admin')
            ->putJson("/api/admin/users/{$this->target->id}", [
                'name' => '医生一号',
                'ext_fields' => ['hospital_id' => [10, 20]],
            ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);
        $this->assertEquals('医生一号', $this->target->refresh()->name);
    }

    /**
     * 关联表存在时，更新接口应正确写入医院绑定（验证主路径未被破坏）
     */
    public function test_update_syncs_hospital_bindings_when_table_exists(): void
    {
        $this->defineHospitalField();
        $this->createHospitalTable();
        $this->bindHospitals($this->target->id, [99]);

        $response = $this->actingAs($this->super, 'admin')
            ->putJson("/api/admin/users/{$this->target->id}", [
                'name' => '医生一号',
                'ext_fields' => ['hospital_id' => [10, 20]],
            ]);

        $response->assertOk();
        $response->assertJson(['code' => 0]);

        $bound = DB::table(self::HOSPITAL_TABLE)
            ->where('admin_user_id', $this->target->id)
            ->orderBy('hospital_id')
            ->pluck('hospital_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->assertEquals([10, 20], $bound);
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
     * 定义 hospital_id 多选扩展字段（与应用安装的字段定义一致）
     *
     * 同时确保 apps 表中存在该应用的「已启用」记录：扩展字段的可见性与
     * 可写性均以所属应用已启用为前提（见 UserExtFieldService::filterByEnabledApp
     * 与 UserService::isHospitalFieldAppEnabled），本测试只关注关联表缺失的降级，
     * 故须把这一前提显式建立起来。
     */
    private function defineHospitalField(): AdminUserExtField
    {
        AppModel::firstOrCreate(
            ['app_id' => 'cmspro.childrehab'],
            ['name' => '儿童康复应用', 'status' => AppStatus::ENABLED]
        );

        return AdminUserExtField::create([
            'field_name' => 'hospital_id',
            'field_label' => '所属医院',
            'field_type' => 'select',
            'field_options' => ['multiple' => true, 'options' => []],
            'app_id' => 'cmspro.childrehab',
            'sort' => 1,
            'status' => 1,
        ]);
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
     * 写入医院绑定记录
     *
     * @param int $adminUserId
     * @param int[] $hospitalIds
     */
    private function bindHospitals(int $adminUserId, array $hospitalIds): void
    {
        $rows = [];
        foreach ($hospitalIds as $hospitalId) {
            $rows[] = [
                'admin_user_id' => $adminUserId,
                'hospital_id' => $hospitalId,
                'create_time' => now(),
                'update_time' => now(),
            ];
        }

        DB::table(self::HOSPITAL_TABLE)->insert($rows);
    }
}
