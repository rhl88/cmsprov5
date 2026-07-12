<?php

namespace App\Apps\CmsproVideoanalysis\Models;

use App\Models\BaseModel;

/**
 * ASR 语音识别配置模型
 */
class AsrConfig extends BaseModel
{
    protected $table = 'app_cmspro_videoanalysis_asr_configs';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'api_url',
        'model_name',
        'vad_filter',
        'beam_size',
        'language',
        'timeout',
        'status',
    ];

    protected $casts = [
        'vad_filter' => 'boolean',
        'beam_size'  => 'integer',
        'timeout'    => 'integer',
        'status'     => 'integer',
    ];

    /**
     * 获取单行配置（id=1），不存在则按默认值创建
     */
    public static function getSingleton(): static
    {
        return static::firstOrCreate(
            ['id' => 1],
            [
                'api_url'    => 'http://127.0.0.1:8000',
                'model_name' => 'medium',
                'vad_filter' => true,
                'beam_size'  => 5,
                'language'   => 'zh',
                'timeout'    => 300,
                'status'     => 1,
            ]
        );
    }
}
