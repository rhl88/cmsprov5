<?php

namespace App\Apps\CmsproDiandian\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Hash;

class GameUser extends BaseModel
{
    protected $table = 'app_cmspro_diandian_users';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'username',
        'password',
        'phone',
        'api_token',
        'last_login_time',
        'status',
    ];

    protected $hidden = [
        'password',
        'api_token',
    ];

    protected $casts = [
        'last_login_time' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
        'status' => 'integer',
    ];

    /**
     * 自动加密密码
     */
    public function setPasswordAttribute(string $value): void
    {
        $this->attributes['password'] = Hash::needsRehash($value) ? Hash::make($value) : $value;
    }

    /**
     * 验证密码
     */
    public function verifyPassword(string $password): bool
    {
        return Hash::check($password, $this->attributes['password']);
    }

    /**
     * 生成API Token
     */
    public function generateToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->api_token = $token;
        $this->save();

        return $token;
    }

    /**
     * 清除API Token
     */
    public function clearToken(): void
    {
        $this->api_token = null;
        $this->save();
    }

    /**
     * 关联游戏状态
     */
    public function gameState(): HasOne
    {
        return $this->hasOne(GameState::class, 'user_id');
    }

    /**
     * 关联星球状态
     */
    public function starState(): HasOne
    {
        return $this->hasOne(StarState::class, 'user_id');
    }

    /**
     * 关联分享记录（作为分享者）
     */
    public function sharedRecords(): HasMany
    {
        return $this->hasMany(ShareRecord::class, 'sharer_id');
    }
}
