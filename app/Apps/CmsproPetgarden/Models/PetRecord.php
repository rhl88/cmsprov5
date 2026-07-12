<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PetRecord extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_pet_records';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = null;

    protected $fillable = [
        'pet_id',
        'type',
        'content',
    ];

    protected $casts = [
        'pet_id' => 'integer',
    ];

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class, 'pet_id');
    }
}
