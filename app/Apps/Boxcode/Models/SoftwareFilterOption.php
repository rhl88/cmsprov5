<?php

namespace App\Apps\Boxcode\Models;

use App\Models\BaseModel;

class SoftwareFilterOption extends BaseModel
{
    protected $table = 'app_boxcode_software_filter_option';

    public $timestamps = false;

    protected $fillable = [
        'software_id', 'filter_option_id',
    ];
}
