<?php

namespace App\Apps\Boxcode\Models;

use App\Models\User;
use App\Models\BaseModel;

class Developer extends BaseModel
{
    protected $table = 'app_boxcode_developers';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name', 'slug', 'avatar', 'bio', 'type', 'website', 'status', 'user_id',
    ];

    public function software()
    {
        return $this->hasMany(Software::class, 'developer_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }
}
