<?php

namespace App\Apps\Appstore\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

class MarketDeveloper extends Authenticatable
{
    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
    protected $table = 'app_appstore_developers';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'username',
        'email',
        'password',
        'real_name',
        'phone',
        'company',
        'url',
        'avatar',
        'status',
        'balance',
        'last_login_time',
        'total_earnings', 'total_withdrawn',
        'withdraw_account_type', 'withdraw_account_name', 'withdraw_account_no',
        'withdraw_bank_name', 'withdraw_bank_branch',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'withdraw_account_no',
    ];

    protected $casts = [
        'status' => 'integer',
        'balance' => 'decimal:2',
        'total_earnings' => 'decimal:2',
        'total_withdrawn' => 'decimal:2',
        'last_login_time' => 'datetime:Y-m-d H:i:s',
    ];

    public function getRememberTokenName(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void
    {
    }

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function apps(): HasMany
    {
        return $this->hasMany(MarketApp::class, 'developer_id');
    }

    public function setPasswordAttribute($value): void
    {
        $this->attributes['password'] = Hash::needsRehash($value) ? Hash::make($value) : $value;
    }

    public function isActive(): bool
    {
        return $this->status === 1;
    }

    public function getAuthPassword(): string
    {
        return $this->password;
    }
}
