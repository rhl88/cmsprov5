<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Git 工作树隔离 API 测试（v2.11.0）
 * 使用临时 Git 仓库（app/Apps/CmsproGitTestTmp）覆盖：
 * 状态查询（当前分支/分支列表）、新建分支并切换、切回原分支、
 * 非法分支名拦截（命令注入防护）、非 Git 仓库项目拒绝
 */
class GitWorktreeApiTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;

    private int $projectId;

    /** 临时应用目录（含 .git 仓库），tearDown 递归清理 */
    private string $tempAppDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->register(\App\Apps\CmsproAidev\ServiceProvider::class);
        $this->createTables();

        $this->admin = AdminUser::create([
            'username' => 'gitwork_' . uniqid(),
            'password' => bcrypt('123456'),
            'status' => 1,
        ]);

        // 构造临时 Git 仓库应用目录（清理可能的历史残留后重建）
        $this->tempAppDir = base_path('app/Apps/CmsproGitTestTmp');
        $this->removeDir($this->tempAppDir);
        mkdir($this->tempAppDir, 0755, true);
        $this->execShell('git init -b master');
        if (!is_dir($this->tempAppDir . DIRECTORY_SEPARATOR . '.git')) {
            // 旧版 git 不支持 -b 参数：回退默认分支初始化
            $this->execShell('git init');
        }
        $this->execShell('git -c user.email=aidev@test.local -c user.name=AidevTest commit --allow-empty -m init');
        fwrite(STDERR, "SETUP_LOG: " . json_encode(@file_get_contents($this->tempAppDir . '/.git/logs/HEAD')) . "\n");
        fwrite(STDERR, "SETUP_REFS: " . json_encode(@scandir($this->tempAppDir . '/.git/refs/heads')) . "\n");

        $this->projectId = (int) \DB::table('app_cmspro_aidev_projects')->insertGetId([
            'name' => 'Git隔离测试项目',
            'app_id' => 'cmspro.git_test_tmp',
            'status' => 1,
            'create_time' => now(),
            'update_time' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->tempAppDir);
        parent::tearDown();
    }

    public function test_git_status_reports_current_branch(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/git/status?project_id=' . $this->projectId);

        $response->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.is_repo', true)
            ->assertJsonPath('data.detached', false);

        $current = (string) $response->json('data.current_branch');
        $this->assertNotSame('', $current, '应能读取当前分支名');
        $this->assertContains($current, $response->json('data.branches'), '分支列表应包含当前分支');
        $this->assertSame(0, $response->json('data.dirty_count'), '空提交仓库工作区应干净');
    }

    public function test_git_create_branch_and_checkout_back(): void
    {
        // 新建并切换到新分支
        $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/git/branch', [
                'project_id' => $this->projectId,
                'branch' => 'feat/isolation-test',
            ])->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.current_branch', 'feat/isolation-test');

        fwrite(STDERR, "REF_IMMEDIATE: " . json_encode(@file_get_contents($this->tempAppDir . '/.git/refs/heads/feat/isolation-test')) . "\n");
        usleep(1000000);
        fwrite(STDERR, "REF_AFTER_1S: " . json_encode(@file_get_contents($this->tempAppDir . '/.git/refs/heads/feat/isolation-test')) . "\n");
        fwrite(STDERR, "FEAT_DIR_1S: " . json_encode(@scandir($this->tempAppDir . '/.git/refs/heads/feat')) . "\n");

        $status = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/git/status?project_id=' . $this->projectId);
        fwrite(STDERR, "\nSTATUS_RESPONSE: " . $status->getContent() . "\n");
        fwrite(STDERR, "GIT_DIR_EXISTS: " . var_export(is_dir($this->tempAppDir . '/.git'), true) . "\n");
        fwrite(STDERR, "GIT_FILES: " . json_encode(@scandir($this->tempAppDir . '/.git')) . "\n");
        fwrite(STDERR, "HEAD_CONTENT: " . json_encode(@file_get_contents($this->tempAppDir . '/.git/HEAD')) . "\n");
        fwrite(STDERR, "REFS_DIR: " . json_encode(@scandir($this->tempAppDir . '/.git/refs/heads')) . "\n");
        fwrite(STDERR, "FEAT_DIR: " . json_encode(@scandir($this->tempAppDir . '/.git/refs/heads/feat')) . "\n");
        fwrite(STDERR, "BRANCH_FILE: " . json_encode(@file_get_contents($this->tempAppDir . '/.git/refs/heads/feat/isolation-test')) . "\n");
        fwrite(STDERR, "RAW_REVPARSE: " . json_encode(shell_exec('cd ' . escapeshellarg($this->tempAppDir) . ' && git rev-parse --abbrev-ref HEAD 2>&1')) . "\n");
        $this->assertSame('feat/isolation-test', $status->json('data.current_branch'));
        $this->assertContains('feat/isolation-test', $status->json('data.branches'));

        // 切回初始分支（从分支列表动态取，规避 master/main 默认值差异）
        $branches = $status->json('data.branches');
        $original = $branches[0] === 'feat/isolation-test' ? $branches[1] : $branches[0];

        $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/git/checkout', [
                'project_id' => $this->projectId,
                'branch' => $original,
            ])->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.current_branch', $original);
    }

    public function test_git_rejects_invalid_branch_names(): void
    {
        // 含命令注入字符：GitService 白名单校验直接拦截
        $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/git/branch', [
                'project_id' => $this->projectId,
                'branch' => 'bad;rm -rf',
            ])->assertOk()->assertJsonPath('code', 400);

        // 以 . 开头（../ 路径穿越形态）：git ref 规则拦截
        $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/git/checkout', [
                'project_id' => $this->projectId,
                'branch' => '../evil',
            ])->assertOk()->assertJsonPath('code', 400);

        // 双点分段：git check-ref-format 拦截
        $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/git/branch', [
                'project_id' => $this->projectId,
                'branch' => 'bad..name',
            ])->assertOk()->assertJsonPath('code', 400);
    }

    public function test_git_status_rejects_project_without_repo(): void
    {
        $blankId = (int) \DB::table('app_cmspro_aidev_projects')->insertGetId([
            'name' => '无仓库项目',
            'app_id' => '',
            'status' => 1,
            'create_time' => now(),
            'update_time' => now(),
        ]);

        $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/git/status?project_id=' . $blankId)
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.is_repo', false);
    }

    public function test_git_validates_required_params(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/git/status')
            ->assertStatus(422);

        $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/git/checkout', [
                'project_id' => $this->projectId,
            ])->assertStatus(422);
    }


    /**
     * 在临时应用目录内执行 shell 命令（cwd 固定为 tempAppDir）
     */
    private function execShell(string $cmd): void
    {
        $full = 'cd ' . escapeshellarg($this->tempAppDir) . ' && ' . $cmd . ' 2>&1';
        shell_exec($full);
    }

    /**
     * 递归删除目录（.git 对象文件带只读属性，删除前统一放开权限）
     */
    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            @chmod($item->getPathname(), 0777);
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($dir);
    }

    protected function createTables(): void
    {
        if (!Schema::hasTable('app_cmspro_aidev_projects')) {
            Schema::create('app_cmspro_aidev_projects', function ($table) {
                $table->increments('id');
                $table->string('name', 100);
                $table->string('app_id', 100)->default('');
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }
}