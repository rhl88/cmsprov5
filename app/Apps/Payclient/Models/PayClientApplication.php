<?php

namespace App\Apps\Payclient\Models;

use App\Models\BaseModel;

class PayClientApplication extends BaseModel
{
    protected $table = 'app_payclient_applications';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'app_name',
        'app_description',
        'contact_name',
        'contact_email',
        'contact_phone',
        'notify_url',
        'callback_url',
        'apply_key',
        'apply_secret',
        'status',
        'server_project_id',
        'server_app_id',
        'server_app_secret',
        'review_remark',
    ];

    protected $casts = [
        'status' => 'integer',
        'server_project_id' => 'integer',
    ];

    protected $hidden = [
        'apply_secret',
        'server_app_secret',
    ];
}
