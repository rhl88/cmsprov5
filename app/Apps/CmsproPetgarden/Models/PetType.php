<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PetType extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_pet_types';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name',
        'default_image',
        'default_level',
        'default_experience',
        'default_hunger',
        'default_happiness',
        'status',
    ];

    protected $casts = [
        'default_level' => 'integer',
        'default_experience' => 'integer',
        'default_hunger' => 'integer',
        'default_happiness' => 'integer',
        'status' => 'integer',
    ];

    public function pets(): HasMany
    {
        return $this->hasMany(Pet::class, 'type_id');
    }

    public function statusImages(): HasMany
    {
        return $this->hasMany(PetStatusImage::class, 'pet_type_id');
    }

    public function eggs(): HasMany
    {
        return $this->hasMany(PetEgg::class, 'pet_type_id');
    }
}
