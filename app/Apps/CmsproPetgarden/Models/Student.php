<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Student extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_students';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'user_id',
        'class_id',
        'name',
        'student_no',
        'gender',
        'birthday',
        'medals',
        'status',
    ];

    protected $casts = [
        'gender' => 'integer',
        'birthday' => 'date:Y-m-d',
        'medals' => 'integer',
        'status' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function classModel(): BelongsTo
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(ParentModel::class, 'app_cmspro_petgarden_parent_student', 'student_id', 'parent_id')
            ->withTimestamps(null, false);
    }
}
