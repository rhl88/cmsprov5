<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pet extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_pets';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'student_id',
        'name',
        'type_id',
        'image',
        'level',
        'experience',
        'hunger',
        'happiness',
        'pet_source',
        'status',
    ];

    protected $casts = [
        'student_id' => 'integer',
        'type_id' => 'integer',
        'level' => 'integer',
        'experience' => 'integer',
        'hunger' => 'integer',
        'happiness' => 'integer',
        'status' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function petType(): BelongsTo
    {
        return $this->belongsTo(PetType::class, 'type_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(PetRecord::class, 'pet_id');
    }
}
