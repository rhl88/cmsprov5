<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;

class ActivationCode extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_activation_codes';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'code',
        'type',
        'status',
        'user_id',
        'expire_time',
        'generated_by',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'generated_by' => 'integer',
    ];
}
