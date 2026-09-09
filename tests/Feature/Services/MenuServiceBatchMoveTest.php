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
}
