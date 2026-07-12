<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayProjectMember extends BaseModel
{
    protected $table = 'app_payment_project_members';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'project_id',
        'admin_user_id',
        'role',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(PayProject::class, 'project_id');
    }
}
