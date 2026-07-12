<?php

namespace App\Apps\Boxcode\Models;

use App\Models\BaseModel;

class SoftwareTag extends BaseModel
{
    protected $table = 'app_boxcode_software_tag';

    public $timestamps = false;

    protected $fillable = [
        'software_id', 'tag_id',
    ];
}
