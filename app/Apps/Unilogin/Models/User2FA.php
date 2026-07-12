<?php

namespace App\Apps\Unilogin\Models;

use App\Models\BaseModel;
use Illuminate\Support\Facades\Crypt;

class User2FA extends BaseModel
{
    protected $table = 'app_unilogin_user_2fa';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'user_id',
        'secret',
        'enabled',
        'backup_codes',
    ];

    protected $casts = [
        'enabled' => 'integer',
        'user_id' => 'integer',
    ];

    protected $hidden = [
        'secret',
        'backup_codes',
    ];

    public function getSecretAttribute($value): ?string
    {
        return $value ? Crypt::decryptString($value) : null;
    }

    public function setSecretAttribute($value): void
    {
        $this->attributes['secret'] = $value ? Crypt::encryptString($value) : null;
    }

    public function getBackupCodesAttribute($value): ?string
    {
        return $value ? Crypt::decryptString($value) : null;
    }

    public function setBackupCodesAttribute($value): void
    {
        $this->attributes['backup_codes'] = $value ? Crypt::encryptString($value) : null;
    }
}
