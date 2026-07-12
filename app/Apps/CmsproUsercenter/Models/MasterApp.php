<?php

namespace App\Apps\CmsproUsercenter\Models;

use App\Models\BaseModel;
use Illuminate\Support\Str;

class MasterApp extends BaseModel
{
    protected $table = 'app_cmspro_usercenter_master_apps';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'app_id',
        'app_secret',
        'app_name',
        'site_url',
        'callback_url',
        'sync_callback_url',
        'allowed_scopes',
        'status',
        'last_sync_at',
    ];

    protected $hidden = ['app_secret'];

    protected $casts = [
        'status' => \App\Enums\Status::class,
    ];

    /**
     * 生成新的应用ID
     */
    public static function generateAppId(): string
    {
        return 'uc_' . Str::uuid()->toString();
    }

    /**
     * 生成新的应用密钥（明文，存储前需Crypt加密）
     */
    public static function generateAppSecret(): string
    {
        return Str::random(48);
    }

    /**
     * 获取解密后的密钥
     */
    public function getDecryptedSecret(): string
    {
        return decrypt($this->app_secret);
    }

    /**
     * 检查是否允许指定scope
     */
    public function hasScope(string $scope): bool
    {
        $allowed = explode(',', $this->allowed_scopes);
        return in_array($scope, $allowed);
    }
}
