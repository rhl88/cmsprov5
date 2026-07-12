<?php

namespace App\Apps\CmsproPetgarden\Services;

use App\Apps\CmsproPetgarden\Models\Backpack;
use App\Apps\CmsproPetgarden\Models\Pet;
use App\Apps\CmsproPetgarden\Models\PetRecord;
use App\Apps\CmsproPetgarden\Models\ShopCategory;
use App\Apps\CmsproPetgarden\Models\ShopItem;
use App\Apps\CmsproPetgarden\Models\ShopRecord;
use Illuminate\Support\Facades\DB;

/**
 * 商店服务
 * 封装商品CRUD、购买、发放、分类管理等业务逻辑
 */
class ShopService
{
    public function __construct(
        private PointsService $pointsService,
        private BackpackService $backpackService
    ) {}

    /**
     * 获取商品列表（分页）
     *
     * @param string $source 来源：school/family
     * @param int|null $creatorId 创建人ID
     * @param int|null $categoryId 分类ID
     * @param string|null $status 状态筛选
     * @param int $perPage 每页条数
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getItems(string $source, ?int $creatorId = null, ?int $categoryId = null, ?string $status = null, int $perPage = 20)
    {
        $query = ShopItem::with('category')->where('source', $source);

        if ($creatorId !== null) {
            $query->where('creator_id', $creatorId);
        }

        if ($categoryId !== null) {
            $query->where('category_id', $categoryId);
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }

    /**
     * 获取上架商品列表
     *
     * @param string $source 来源
     * @param int|null $creatorId 创建人ID
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAvailableItems(string $source, ?int $creatorId = null)
    {
        $query = ShopItem::where('source', $source)->where('status', 'available');

        if ($creatorId !== null) {
            $query->where('creator_id', $creatorId);
        }

        return $query->orderByDesc('id')->get();
    }

    /**
     * 获取商品详情
     *
     * @param int $id 商品ID
     * @return ShopItem|null
     */
    public function getItem(int $id): ?ShopItem
    {
        return ShopItem::with('category')->find($id);
    }

    /**
     * 创建商品
     *
     * @param array $data 商品数据
     * @return ShopItem
     */
    public function createItem(array $data): ShopItem
    {
        return ShopItem::create($data);
    }

    /**
     * 更新商品
     *
     * @param int $id 商品ID
     * @param array $data 更新数据
     * @return ShopItem
     */
    public function updateItem(int $id, array $data): ShopItem
    {
        $item = ShopItem::findOrFail($id);
        $item->update($data);

        return $item->fresh();
    }

    /**
     * 删除商品
     *
     * @param int $id 商品ID
     * @return bool
     */
    public function deleteItem(int $id): bool
    {
        $item = ShopItem::findOrFail($id);

        return $item->delete();
    }

    /**
     * 切换商品上架/下架状态
     *
     * @param int $id 商品ID
     * @return ShopItem
     */
    public function toggleItemStatus(int $id): ShopItem
    {
        $item = ShopItem::findOrFail($id);
        $item->status = $item->status === 'available' ? 'unavailable' : 'available';
        $item->save();

        return $item->fresh();
    }

    /**
     * 购买商品（事务：扣积分+减库存+记录+宠物用品更新宠物属性）
     *
     * @param int $studentId 学生ID
     * @param int $itemId 商品ID
     * @param int $quantity 购买数量
     * @param string $source 来源：school/family
     * @return ShopRecord
     * @throws \Exception
     */
    public function purchase(int $studentId, int $itemId, int $quantity, string $source): ShopRecord
    {
        return DB::transaction(function () use ($studentId, $itemId, $quantity, $source) {
            $item = ShopItem::lockForUpdate()->find($itemId);

            if (!$item) {
                throw new \Exception('商品不存在');
            }

            if ($item->status !== 'available') {
                throw new \Exception('商品已下架');
            }

            if ($item->source !== $source) {
                throw new \Exception('商品来源不匹配');
            }

            // 检查库存（-1表示无限库存）
            if ($item->stock != -1 && $item->stock < $quantity) {
                throw new \Exception('商品库存不足');
            }

            $totalPrice = $item->price * $quantity;

            // 扣除积分
            $this->pointsService->reducePoints(
                $studentId,
                $totalPrice,
                "购买商品：{$item->name}",
                null,
                $source
            );

            // 减库存
            if ($item->stock != -1) {
                $item->stock -= $quantity;
                $item->save();
            }

            // 记录购买
            $record = ShopRecord::create([
                'student_id' => $studentId,
                'item_id' => $itemId,
                'quantity' => $quantity,
                'total_price' => $totalPrice,
            ]);

            // 宠物用品：直接更新宠物属性
            if ($item->is_pet_supplies) {
                $this->applyPetSuppliesEffect($studentId, $item, $quantity, $source);
            } else {
                // 非宠物用品：放入背包
                $this->backpackService->addItem($studentId, $itemId, $quantity);
            }

            return $record;
        });
    }

    /**
     * 发放商品到学生背包（老师/家长发放）
     *
     * @param int $studentId 学生ID
     * @param int $itemId 商品ID
     * @param int $quantity 数量
     * @return Backpack
     */
    public function grantItem(int $studentId, int $itemId, int $quantity): Backpack
    {
        return DB::transaction(function () use ($studentId, $itemId, $quantity) {
            $item = ShopItem::lockForUpdate()->find($itemId);

            if (!$item) {
                throw new \Exception('商品不存在');
            }

            // 减库存
            if ($item->stock != -1) {
                if ($item->stock < $quantity) {
                    throw new \Exception('商品库存不足');
                }
                $item->stock -= $quantity;
                $item->save();
            }

            // 记录发放
            ShopRecord::create([
                'student_id' => $studentId,
                'item_id' => $itemId,
                'quantity' => $quantity,
                'total_price' => 0,
            ]);

            // 宠物用品：直接更新宠物属性
            if ($item->is_pet_supplies) {
                $this->applyPetSuppliesEffect($studentId, $item, $quantity, $item->source);
            } else {
                // 非宠物用品：放入背包
                $this->backpackService->addItem($studentId, $itemId, $quantity);
            }

            return Backpack::where('student_id', $studentId)
                ->where('item_id', $itemId)
                ->first() ?? new Backpack(['student_id' => $studentId, 'item_id' => $itemId, 'quantity' => 0]);
        });
    }

    /**
     * 应用宠物用品效果
     * 宠物用品购买/发放后直接影响宠物属性
     *
     * @param int $studentId 学生ID
     * @param ShopItem $item 商品
     * @param int $quantity 数量
     * @param string $source 来源
     */
    private function applyPetSuppliesEffect(int $studentId, ShopItem $item, int $quantity, string $source): void
    {
        $petSource = $source === 'school' ? 'teacher' : 'student';
        $pets = Pet::where('student_id', $studentId)
            ->where('pet_source', $petSource)
            ->get();

        $totalMoodIncrease = $item->mood_increase * $quantity;
        $totalHungerIncrease = $item->hunger_increase * $quantity;

        if ($pets->isEmpty()) {
            // 无宠物，存入背包
            $this->backpackService->addItem($studentId, $item->id, $quantity);
            return;
        }

        $petCount = $pets->count();
        $perPetMood = (int) floor($totalMoodIncrease / $petCount);
        $perPetHunger = (int) floor($totalHungerIncrease / $petCount);
        $moodRemainder = $totalMoodIncrease % $petCount;
        $hungerRemainder = $totalHungerIncrease % $petCount;
        $hasOverflow = false;

        foreach ($pets as $index => $pet) {
            $currentMood = $perPetMood + ($index < $moodRemainder ? 1 : 0);
            $currentHunger = $perPetHunger + ($index < $hungerRemainder ? 1 : 0);

            $newHappiness = $pet->happiness + $currentMood;
            $newHunger = $pet->hunger + $currentHunger;

            if ($newHappiness > 100 || $newHunger > 100) {
                $hasOverflow = true;
            }

            $pet->happiness = min(100, $newHappiness);
            $pet->hunger = min(100, $newHunger);
            $pet->save();

            // 记录宠物成长
            $moodChange = $currentMood > 0 ? "+{$currentMood}" : (string) $currentMood;
            $hungerChange = $currentHunger > 0 ? "+{$currentHunger}" : (string) $currentHunger;
            PetRecord::create([
                'pet_id' => $pet->id,
                'type' => 'item_used',
                'content' => "使用宠物用品：{$item->name} × {$quantity}，心情{$moodChange}，食物{$hungerChange}",
            ]);
        }

        // 溢出部分存入背包
        if ($hasOverflow) {
            $this->backpackService->addItem($studentId, $item->id, 1);
        }
    }

    /**
     * 获取购买记录（分页）
     *
     * @param string $source 来源
     * @param int|null $creatorId 创建人ID（筛选该创建人的商品记录）
     * @param int|null $studentId 学生ID
     * @param int $perPage 每页条数
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getRecords(string $source, ?int $creatorId = null, ?int $studentId = null, int $perPage = 20)
    {
        $query = ShopRecord::with(['student', 'item'])
            ->whereHas('item', function ($q) use ($source, $creatorId) {
                $q->where('source', $source);
                if ($creatorId !== null) {
                    $q->where('creator_id', $creatorId);
                }
            });

        if ($studentId !== null) {
            $query->where('student_id', $studentId);
        }

        return $query->orderByDesc('create_time')->paginate($perPage);
    }

    /**
     * 获取分类列表
     *
     * @param int|null $creatorId 创建人ID
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getCategories(?int $creatorId = null)
    {
        $query = ShopCategory::query();

        if ($creatorId !== null) {
            $query->where('creator_id', $creatorId);
        }

        return $query->orderByDesc('id')->get();
    }

    /**
     * 按来源获取分类列表（学生端用，通过商品的source筛选）
     *
     * @param string $source 来源：school/family
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getCategoriesBySource(string $source)
    {
        return ShopCategory::whereHas('items', function ($q) use ($source) {
            $q->where('source', $source);
        })->orderByDesc('id')->get();
    }

    /**
     * 创建分类
     *
     * @param array $data 分类数据
     * @return ShopCategory
     */
    public function createCategory(array $data): ShopCategory
    {
        return ShopCategory::create($data);
    }

    /**
     * 更新分类
     *
     * @param int $id 分类ID
     * @param array $data 更新数据
     * @return ShopCategory
     */
    public function updateCategory(int $id, array $data): ShopCategory
    {
        $category = ShopCategory::findOrFail($id);
        $category->update($data);

        return $category->fresh();
    }

    /**
     * 删除分类
     *
     * @param int $id 分类ID
     * @return bool
     */
    public function deleteCategory(int $id): bool
    {
        $category = ShopCategory::findOrFail($id);

        // 将该分类下的商品分类置空
        ShopItem::where('category_id', $id)->update(['category_id' => null]);

        return $category->delete();
    }
}
