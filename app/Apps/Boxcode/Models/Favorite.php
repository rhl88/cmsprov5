<?php

namespace App\Apps\Boxcode\Models;

use App\Models\User;
use App\Models\BaseModel;

class Favorite extends BaseModel
{
    protected $table = 'app_boxcode_favorites';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = [
        'software_id', 'user_id',
    ];

    public function software()
    {
        return $this->belongsTo(Software::class, 'software_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
