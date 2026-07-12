<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Backpack extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_backpacks';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'student_id',
        'item_id',
        'quantity',
    ];

    protected $casts = [
        'student_id' => 'integer',
        'item_id' => 'integer',
        'quantity' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ShopItem::class, 'item_id');
    }
}
