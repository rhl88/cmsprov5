<?php

namespace App\Apps\Boxcode\Models;

use App\Models\User;
use App\Models\BaseModel;

class Software extends BaseModel
{
    protected $table = 'app_boxcode_software';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name', 'slug', 'icon', 'summary', 'description', 'platform',
        'category_id', 'developer_id', 'has_source_code', 'open_source_license',
        'homepage', 'demo_url', 'video_url', 'status', 'screenshots',
        'download_count', 'source_download_count', 'rating', 'rating_count',
        'favorite_count', 'featured', 'submitter_id', 'review_note', 'reviewed_at',
    ];

    protected $casts = [
        'screenshots' => 'array',
        'has_source_code' => 'integer',
        'featured' => 'integer',
        'download_count' => 'integer',
        'source_download_count' => 'integer',
        'rating_count' => 'integer',
        'favorite_count' => 'integer',
        'rating' => 'float',
        'reviewed_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function developer()
    {
        return $this->belongsTo(Developer::class, 'developer_id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'app_boxcode_software_tag', 'software_id', 'tag_id');
    }

    public function filterOptions()
    {
        return $this->belongsToMany(FilterOption::class, 'app_boxcode_software_filter_option', 'software_id', 'filter_option_id');
    }

    public function versions()
    {
        return $this->hasMany(Version::class, 'software_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'software_id');
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class, 'software_id');
    }

    public function downloadLogs()
    {
        return $this->hasMany(DownloadLog::class, 'software_id');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'software_id');
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitter_id');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeFeatured($query)
    {
        return $query->where('featured', 1);
    }

    public function scopeByPlatform($query, string $platform)
    {
        return $query->where('platform', $platform);
    }
}
