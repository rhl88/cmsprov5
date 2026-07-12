<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PetStatusImage extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_pet_status_images';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'pet_type_id',
        'status',
        'level',
        'image_url',
    ];

    protected $casts = [
        'pet_type_id' => 'integer',
        'level' => 'integer',
    ];

    public function petType(): BelongsTo
    {
        return $this->belongsTo(PetType::class, 'pet_type_id');
    }
}
