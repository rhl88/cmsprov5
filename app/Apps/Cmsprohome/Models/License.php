<?php

namespace App\Apps\Cmsprohome\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;

/**
 * 授权管理模型
 *
 * 用于管理 CmsPro 系统的域名授权记录，
 * 支持按域名查询、有效期校验等操作。
 */
class License extends BaseModel
{
    /**
     * 关联的数据表
     */
    protected $table = 'licenses';

    /**
     * 可批量赋值的字段
     */
    protected $fillable = [
        'domain',
        'license_type',
        'customer_name',
        'authorized_at',
        'expires_at',
        'status',
        'remark',
    ];

    /**
     * 属性类型转换
     *
     * 日期字段统一使用 Y-m-d H:i:s 格式输出，
     * 符合项目编码规范要求。
     */
    protected $casts = [
        'authorized_at' => 'datetime:Y-m-d H:i:s',
        'expires_at' => 'datetime:Y-m-d H:i:s',
        'status' => 'integer',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 查询有效授权
     *
     * 条件：状态为启用且未过期
     * 用于前台 API 校验域名授权是否有效。
     *
     * @param Builder $query 查询构建器
     * @return Builder
     */
    public function scopeValid(Builder $query): Builder
    {
        return $query->where('status', 1)
            ->where('expires_at', '>', now());
    }

    /**
     * 按域名查询授权
     *
     * 根据指定域名精确匹配授权记录。
     *
     * @param Builder $query  查询构建器
     * @param string  $domain 域名字符串
     * @return Builder
     */
    public function scopeByDomain(Builder $query, string $domain): Builder
    {
        return $query->where('domain', $domain);
    }
}
