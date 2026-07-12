<?php

namespace App\Apps\Unilogin\Models;

use App\Models\BaseModel;
use Illuminate\Support\Facades\Crypt;

class AuthApp extends BaseModel
{
    protected $table = 'app_unilogin_apps';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'app_code',
        'app_name',
        'app_secret',
        'app_type',
        'redirect_uris',
        'allowed_grants',
        'scope',
        'access_token_ttl',
        'refresh_token_ttl',
        'logo',
        'description',
        'front_channel_logout_uri',
        'webhook_url',
        'webhook_secret',
        'status',
        'reject_reason',
    ];

    protected $casts = [
        'redirect_uris' => 'array',
        'app_type' => 'integer',
        'access_token_ttl' => 'integer',
        'refresh_token_ttl' => 'integer',
        'status' => 'integer',
    ];

    protected $hidden = [
        'app_secret',
        'webhook_secret',
    ];

    public function getAppSecretAttribute($value): ?string
    {
        return $value ? Crypt::decryptString($value) : null;
    }

    public function setAppSecretAttribute($value): void
    {
        $this->attributes['app_secret'] = $value ? Crypt::encryptString($value) : null;
    }
}
