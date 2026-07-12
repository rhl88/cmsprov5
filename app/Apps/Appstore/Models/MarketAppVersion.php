<?php

namespace App\Apps\Appstore\Models;

use App\Enums\Status;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketAppVersion extends BaseModel
{
    protected $table = 'app_appstore_versions';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'app_id',
        'version',
        'changelog',
        'package_path',
        'package_size',
        'package_sig',
        'php_require',
        'cmspro_require',
        'status',
    ];

    protected $casts = [
        'status' => Status::class,
    ];

    public function app(): BelongsTo
    {
        return $this->belongsTo(MarketApp::class, 'app_id', 'app_id');
    }
}
