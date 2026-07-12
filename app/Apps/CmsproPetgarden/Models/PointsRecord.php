<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointsRecord extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_points_records';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = null;

    protected $fillable = [
        'student_id',
        'type',
        'points',
        'reason',
        'operator_id',
        'source',
    ];

    protected $casts = [
        'student_id' => 'integer',
        'points' => 'integer',
        'operator_id' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
