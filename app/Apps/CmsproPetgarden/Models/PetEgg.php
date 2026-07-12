<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PetEgg extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_pet_eggs';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'student_id',
        'pet_type_id',
        'status',
        'tap_count',
        'selected',
        'hatched_pet_id',
    ];

    protected $casts = [
        'student_id' => 'integer',
        'pet_type_id' => 'integer',
        'tap_count' => 'integer',
        'selected' => 'integer',
        'hatched_pet_id' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function petType(): BelongsTo
    {
        return $this->belongsTo(PetType::class, 'pet_type_id');
    }

    public function hatchedPet(): HasOne
    {
        return $this->hasOne(Pet::class, 'id', 'hatched_pet_id');
    }
}
