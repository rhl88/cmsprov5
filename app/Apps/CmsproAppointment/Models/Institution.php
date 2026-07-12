<?php

namespace App\Apps\CmsproAppointment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Institution extends BaseModel
{
    protected $table = 'app_cmspro_appointment_institutions';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name', 'short_name', 'type', 'level', 'province', 'city', 'district',
        'region_code', 'street_code',
        'address', 'longitude', 'latitude', 'phone', 'logo', 'images',
        'introduction', 'is_featured', 'sort', 'status',
    ];

    protected $appends = ['region_name'];

    protected $casts = [
        'type' => 'integer',
        'longitude' => 'float',
        'latitude' => 'float',
        'is_featured' => 'integer',
        'sort' => 'integer',
        'status' => 'integer',
        'images' => 'array',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class, 'institution_id');
    }

    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class, 'institution_id');
    }

    /**
     * 获取完整地区名称（省市区街道拼接）
     */
    public function getRegionNameAttribute(): string
    {
        $parts = array_filter([$this->province, $this->city, $this->district]);
        return implode('', $parts);
    }

    /**
     * 通过区划代码自动填充省市区名称
     */
    public static function fillRegionNames(array &$data): void
    {
        if (!class_exists(\App\Apps\CmsproRegion\Services\RegionService::class)) {
            return;
        }

        $regionService = app(\App\Apps\CmsproRegion\Services\RegionService::class);

        // 优先使用 street_code 解析完整路径
        $code = $data['street_code'] ?? ($data['region_code'] ?? null);
        if ($code) {
            $path = $regionService->getPath($code);
            if ($path && $path->isNotEmpty()) {
                $hasCity = false;
                foreach ($path as $region) {
                    if ($region->level == 1) {
                        $data['province'] = $region->name;
                    } elseif ($region->level == 2) {
                        $data['city'] = $region->name;
                        $hasCity = true;
                    } elseif ($region->level == 3) {
                        $data['district'] = $region->name;
                    }
                }
                // 直辖市：省级下直接是区县，city与province相同
                if (!$hasCity && isset($data['province'])) {
                    $data['city'] = $data['province'];
                }
            }
        }
    }
}
