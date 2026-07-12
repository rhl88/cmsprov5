<?php

namespace App\Apps\Unilogin\Models;

use App\Models\BaseModel;
use Illuminate\Support\Facades\Crypt;

class Channel extends BaseModel
{
    protected $table = 'app_unilogin_channels';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'channel_code',
        'channel_name',
        'channel_type',
        'client_id',
        'client_secret',
        'authorize_url',
        'token_url',
        'userinfo_url',
        'scope',
        'redirect_uri',
        'extra_config',
        'icon',
        'sort_order',
        'status',
    ];

    protected $casts = [
        'extra_config' => 'array',
        'status' => 'integer',
        'sort_order' => 'integer',
    ];

    protected $hidden = [
        'client_secret',
    ];

    public function getClientSecretAttribute($value): ?string
    {
        return $value ? Crypt::decryptString($value) : null;
    }

    public function setClientSecretAttribute($value): void
    {
        $this->attributes['client_secret'] = $value ? Crypt::encryptString($value) : null;
    }
}
