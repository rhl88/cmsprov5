<?php

namespace Tests\Feature\Services;

use App\Models\AdminMenu;
use App\Services\MenuService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuServiceBatchMoveTest extends TestCase
{
    use RefreshDatabase;

    private MenuService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(MenuService::class);
    }

    /**
     * 构造测试菜单树：目标 T（顶级）、A（顶级，含子 B、孙 C）
     */
    private function makeTree(): array
    {
        $target = AdminMenu::create(['name' => '目标菜单', 'type' => 1]);
        $parent = AdminMenu::create(['name' => '上级菜单A', 'type' => 1]);
        $child = AdminMenu::create(['name' => '子菜单B', 'type' => 2, 'parent_id' => $parent->id]);
        $grand = AdminMenu::create(['name' => '孙菜单C', 'type' => 2, 'parent_id' => $child->id]);

        return [$target, $parent, $child, $grand];
    }

    public function test_勾选父节点级联子孙整体移动时不拍平(): void
    {
        [$target, $parent, $child, $grand] = $this->makeTree();

        // 模拟前端 treeTable 级联勾选：ids 含父节点及其全部子孙
        $result = $this->service->batchMove([$parent->id, $child->id, $grand->id], $target->id);

        $this->assertSame(0, $result['code']);
        $this->assertSame($target->id, AdminMenu::find($parent->id)->parent_id, '父节点应移动到目标父级');
        $this->assertSame($parent->id, AdminMenu::find($child->id)->parent_id, '子节点应跟随父节点，不被拍平到目标层级');
        $this->assertSame($child->id, AdminMenu::find($grand->id)->parent_id, '孙节点应保持原有层级');
    }

    public function test_移动叶子节点到目标父级(): void
    {
        [$target, , $child] = $this->makeTree();

        $result = $this->service->batchMove([$child->id], $target->id);

        $this->assertSame(0, $result['code']);
        $this->assertSame($target->id, AdminMenu::find($child->id)->parent_id);
    }

    public function test_移动叶子节点到顶级(): void
    {
        [, , , $grand] = $this->makeTree();

        $result = $this->service->batchMove([$grand->id], 0);

        $this->assertSame(0, $result['code']);
        $this->assertSame(0, AdminMenu::find($grand->id)->parent_id);
    }

    public function test_不能移动到自身子树下(): void
    {
        [, $parent, $child] = $this->makeTree();

        $result = $this->service->batchMove([$parent->id], $child->id);

        $this->assertSame(40303, $result['code']);
        $this->assertSame(0, AdminMenu::find($parent->id)->parent_id, '校验失败时父节点层级不应变化');
    }

    /**
     * 构造应用菜单树：目标 T（顶级）、应用根 R（app_id 标记，含子叶子 C1、C2）
     */
    private function makeAppTree(string $appId = 'demo.webos'): array
    {
        $target = AdminMenu::create(['name' => '目标菜单', 'type' => 1]);
        $root = AdminMenu::create(['name' => '应用根菜单', 'type' => 1, 'app_id' => $appId]);
        $leaf1 = AdminMenu::create(['name' => '应用叶子一', 'type' => 2, 'parent_id' => $root->id, 'app_id' => $appId]);
        $leaf2 = AdminMenu::create(['name' => '应用叶子二', 'type' => 2, 'parent_id' => $root->id, 'app_id' => $appId]);

        return [$target, $root, $leaf1, $leaf2];
    }

    public function test_应用散叶子集合升级为整体移动应用根(): void
    {
        [$target, $root, $leaf1, $leaf2] = $this->makeAppTree();

        // 模拟旧版前端把叶子自身 id 记为 app_node_id 后收集到的散叶子 ids
        $result = $this->service->batchMove([$leaf1->id, $leaf2->id], $target->id);

        $this->assertSame(0, $result['code']);
        $this->assertSame($target->id, AdminMenu::find($root->id)->parent_id, '应升级为移动应用根节点');
        $this->assertSame($root->id, AdminMenu::find($leaf1->id)->parent_id, '叶子应随根节点整体移动，不被拍平');
        $this->assertSame($root->id, AdminMenu::find($leaf2->id)->parent_id, '叶子应随根节点整体移动，不被拍平');
    }

    public function test_应用叶子集合含目录节点时不升级(): void
    {
        $appId = 'demo.webos';
        $target = AdminMenu::create(['name' => '目标菜单', 'type' => 1]);
        $root = AdminMenu::create(['name' => '应用根菜单', 'type' => 1, 'app_id' => $appId]);
        $folder = AdminMenu::create(['name' => '应用子目录', 'type' => 1, 'parent_id' => $root->id, 'app_id' => $appId]);
        $leaf = AdminMenu::create(['name' => '目录下叶子', 'type' => 2, 'parent_id' => $folder->id, 'app_id' => $appId]);

        // 后台 treeTable 级联勾选形态（ids 含目录及其子孙）：保持原行为，只移顶层目录
        $result = $this->service->batchMove([$folder->id, $leaf->id], $target->id);

        $this->assertSame(0, $result['code']);
        $this->assertSame($target->id, AdminMenu::find($folder->id)->parent_id, '目录应移动到目标父级');
        $this->assertSame($folder->id, AdminMenu::find($leaf->id)->parent_id, '叶子应随目录整体移动');
        $this->assertSame(0, AdminMenu::find($root->id)->parent_id, '应用根不应被连带移动');
    }

    public function test_跨应用叶子集合不升级(): void
    {
        $target = AdminMenu::create(['name' => '目标菜单', 'type' => 1]);
        $rootA = AdminMenu::create(['name' => '应用A根', 'type' => 1, 'app_id' => 'a.webos']);
        $leafA = AdminMenu::create(['name' => '应用A叶子', 'type' => 2, 'parent_id' => $rootA->id, 'app_id' => 'a.webos']);
        $rootB = AdminMenu::create(['name' => '应用B根', 'type' => 1, 'app_id' => 'b.webos']);
        $leafB = AdminMenu::create(['name' => '应用B叶子', 'type' => 2, 'parent_id' => $rootB->id, 'app_id' => 'b.webos']);

        $result = $this->service->batchMove([$leafA->id, $leafB->id], $target->id);

        $this->assertSame(0, $result['code']);
        $this->assertSame($target->id, AdminMenu::find($leafA->id)->parent_id, '跨应用集合应保持逐个移动');
        $this->assertSame($target->id, AdminMenu::find($leafB->id)->parent_id, '跨应用集合应保持逐个移动');
        $this->assertSame(0, AdminMenu::find($rootA->id)->parent_id, '应用A根不应被连带移动');
        $this->assertSame(0, AdminMenu::find($rootB->id)->parent_id, '应用B根不应被连带移动');
    }

    public function test_无应用标记叶子集合不升级(): void
    {
        $target = AdminMenu::create(['name' => '目标菜单', 'type' => 1]);
        $parent = AdminMenu::create(['name' => '普通目录', 'type' => 1]);
        $leaf1 = AdminMenu::create(['name' => '叶子一', 'type' => 2, 'parent_id' => $parent->id]);
        $leaf2 = AdminMenu::create(['name' => '叶子二', 'type' => 2, 'parent_id' => $parent->id]);

        $result = $this->service->batchMove([$leaf1->id, $leaf2->id], $target->id);

        $this->assertSame(0, $result['code']);
        $this->assertSame($target->id, AdminMenu::find($leaf1->id)->parent_id);
        $this->assertSame($target->id, AdminMenu::find($leaf2->id)->parent_id);
        $this->assertSame(0, AdminMenu::find($parent->id)->parent_id, '无应用标记时目录不应被连带移动');
    }
}
