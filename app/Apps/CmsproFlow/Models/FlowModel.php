<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * 工作流 AI 模型配置
 *
 * user_id = 0 表示后台系统模型（全员可用）；user_id > 0 表示用户自配模型（仅本人可用）。
 * api_key 加密存储（Crypt），输出时脱敏（$hidden）。
 */
class FlowModel extends Model
{
    protected $table = 'app_cmspro_flow_models';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'user_id', 'name', 'provider', 'api_key', 'api_base', 'model',
        'max_tokens', 'temperature', 'is_default', 'status',
    ];

    protected $hidden = ['api_key'];

    protected $casts = [
        'user_id' => 'integer',
        'max_tokens' => 'integer',
        'temperature' => 'float',
        'is_default' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 是否为系统模型（后台配置，全员可用）
     */
    public function isSystem(): bool
    {
        return (int) $this->user_id === 0;
    }

    /**
     * 获取解密后的 API Key
     */
    public function getDecryptedApiKey(): ?string
    {
        if (empty($this->api_key)) {
            return null;
        }
        try {
            return Crypt::decryptString($this->api_key);
        } catch (\Throwable $e) {
            // 兼容历史明文数据
            return $this->api_key;
        }
    }

    /**
     * 设置加密的 API Key
     */
    public function setEncryptedApiKey(?string $value): void
    {
        $this->api_key = !empty($value) ? Crypt::encryptString($value) : null;
    }
}
