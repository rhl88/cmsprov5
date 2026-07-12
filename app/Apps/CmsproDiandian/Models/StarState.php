<?php

namespace App\Apps\CmsproDiandian\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StarState extends BaseModel
{
    protected $table = 'app_cmspro_diandian_star_state';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'user_id',
        'star_data',
        'status',
    ];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
        'status' => 'integer',
    ];

    /**
     * 关联用户
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(GameUser::class, 'user_id');
    }

    /**
     * 获取解码后的星球数据
     */
    public function getDecodedStarData($default = null)
    {
        $decoded = json_decode($this->star_data, true);

        return $decoded ?? $default;
    }

    /**
     * 设置编码后的星球数据
     */
    public function setDecodedStarData(array $data): void
    {
        $this->star_data = json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
