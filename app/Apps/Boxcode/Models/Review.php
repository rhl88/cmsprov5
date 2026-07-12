<?php

namespace App\Apps\Boxcode\Models;

use App\Models\User;
use App\Models\BaseModel;

class Review extends BaseModel
{
    protected $table = 'app_boxcode_reviews';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'software_id', 'user_id', 'user_name', 'rating', 'content',
    ];

    protected $casts = [
        'rating' => 'integer',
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
