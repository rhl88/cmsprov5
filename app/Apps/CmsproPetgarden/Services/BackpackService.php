<?php

namespace App\Apps\CmsproPetgarden\Services;

use App\Apps\CmsproPetgarden\Models\Backpack;
use App\Apps\CmsproPetgarden\Models\Pet;
use App\Apps\CmsproPetgarden\Models\PetRecord;
use App\Apps\CmsproPetgarden\Models\ShopItem;
use Illuminate\Support\Facades\DB;

/**
 * 背包服务
 * 封装背包物品查看、使用、添加、移除等业务逻辑
 */
class BackpackService
{
    /**
     * 获取学生背包列表
     *
     * @param int $studentId 学生ID
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getBackpack(int $studentId)
    {
        return Backpack::with('item')->where('student_id', $studentId)->orderByDesc('id')->get();
    }

    /**
     * 使用物品（更新宠物属性+记录日志）
     *
     * @param int $studentId 学生ID
     * @param int $itemId 物品ID
     * @param int $petId 宠物ID
     * @return Backpack
     * @throws \Exception
     */
    public function useItem(int $studentId, int $itemId, int $petId): Backpack
    {
        return DB::transaction(function () use ($studentId, $itemId, $petId) {
            $backpack = Backpack::where('student_id', $studentId)
                ->where('item_id', $itemId)
                ->lockForUpdate()
                ->first();

            if (!$backpack || $backpack->quantity <= 0) {
                throw new \Exception('背包中没有该物品');
            }

            $item = ShopItem::find($itemId);
            if (!$item) {
                throw new \Exception('物品不存在');
            }

            $pet = Pet::where('id', $petId)
                ->where('student_id', $studentId)
                ->first();

            if (!$pet) {
                throw new \Exception('宠物不存在或不属于该学生');
            }

            // 更新宠物属性
            if ($item->mood_increase > 0) {
                $pet->happiness = min(100, $pet->happiness + $item->mood_increase);
            }
            if ($item->hunger_increase > 0) {
                $pet->hunger = min(100, $pet->hunger + $item->hunger_increase);
            }
            $pet->save();

            // 记录宠物成长
            $moodChange = $item->mood_increase > 0 ? "+{$item->mood_increase}" : '0';
            $hungerChange = $item->hunger_increase > 0 ? "+{$item->hunger_increase}" : '0';
            PetRecord::create([
                'pet_id' => $pet->id,
                'type' => 'item_used',
                'content' => "使用物品：{$item->name}，心情{$moodChange}，食物{$hungerChange}",
            ]);

            // 减少背包数量
            $backpack->quantity -= 1;
            if ($backpack->quantity <= 0) {
                $backpack->delete();
            } else {
                $backpack->save();
            }

            return $backpack;
        });
    }

    /**
     * 添加物品到背包
     *
     * @param int $studentId 学生ID
     * @param int $itemId 物品ID
     * @param int $quantity 数量
     * @return Backpack
     */
    public function addItem(int $studentId, int $itemId, int $quantity): Backpack
    {
        return DB::transaction(function () use ($studentId, $itemId, $quantity) {
            $backpack = Backpack::where('student_id', $studentId)
                ->where('item_id', $itemId)
                ->lockForUpdate()
                ->first();

            if ($backpack) {
                $backpack->quantity += $quantity;
                $backpack->save();
            } else {
                $backpack = Backpack::create([
                    'student_id' => $studentId,
                    'item_id' => $itemId,
                    'quantity' => $quantity,
                ]);
            }

            return $backpack;
        });
    }

    /**
     * 移除背包物品
     *
     * @param int $studentId 学生ID
     * @param int $itemId 物品ID
     * @param int $quantity 数量
     * @return bool
     * @throws \Exception
     */
    public function removeItem(int $studentId, int $itemId, int $quantity): bool
    {
        return DB::transaction(function () use ($studentId, $itemId, $quantity) {
            $backpack = Backpack::where('student_id', $studentId)
                ->where('item_id', $itemId)
                ->lockForUpdate()
                ->first();

            if (!$backpack) {
                throw new \Exception('背包中没有该物品');
            }

            if ($backpack->quantity < $quantity) {
                throw new \Exception('物品数量不足');
            }

            $backpack->quantity -= $quantity;
            if ($backpack->quantity <= 0) {
                $backpack->delete();
            } else {
                $backpack->save();
            }

            return true;
        });
    }
}
