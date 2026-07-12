<?php

namespace App\Apps\CmsproAidev\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class ModelConfig extends Model
{
    protected $table = 'app_cmspro_aidev_models';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name', 'provider', 'api_key', 'api_base', 'model',
        'max_tokens', 'temperature', 'supports_vision', 'supports_tools', 'is_default', 'status',
    ];

    protected $hidden = ['api_key'];

    protected $casts = [
        'max_tokens' => 'integer',
        'temperature' => 'float',
        'supports_vision' => 'integer',
        'supports_tools' => 'integer',
        'is_default' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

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
