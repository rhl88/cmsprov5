<?php

namespace App\Apps\CmsproDiandian\Models;

use App\Models\BaseModel;

class GameConfig extends BaseModel
{
    protected $table = 'app_cmspro_diandian_game_config';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'config_key',
        'config_value',
        'status',
    ];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
        'status' => 'integer',
    ];

    /**
     * 获取解码后的配置值，支持点号取值
     */
    public function getDecodedValue(string $key = null, $default = null)
    {
        $decoded = json_decode($this->config_value, true);

        if ($key === null) {
            return $decoded ?? $default;
        }

        $segments = explode('.', $key);
        $value = $decoded;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * 设置编码后的配置值
     */
    public function setDecodedValue(array $value): void
    {
        $this->config_value = json_encode($value, JSON_UNESCAPED_UNICODE);
    }

    /**
     * 按key查找配置
     */
    public static function findByKey(string $key): ?self
    {
        return static::where('config_key', $key)->first();
    }

    /**
     * 按key获取配置值
     */
    public static function getValue(string $key, $default = null)
    {
        $config = static::findByKey($key);

        if ($config === null) {
            return $default;
        }

        return $config->getDecodedValue(null, $default);
    }

    /**
     * 按key设置配置值，存在则更新，不存在则创建
     */
    public static function setValue(string $key, array $value): self
    {
        $config = static::findByKey($key);

        if ($config) {
            $config->setDecodedValue($value);
            $config->save();
        } else {
            $config = static::create([
                'config_key' => $key,
                'config_value' => json_encode($value, JSON_UNESCAPED_UNICODE),
            ]);
        }

        return $config;
    }
}
