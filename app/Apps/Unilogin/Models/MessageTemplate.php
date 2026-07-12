<?php

namespace App\Apps\Unilogin\Models;

use App\Models\BaseModel;

class MessageTemplate extends BaseModel
{
    protected $table = 'app_unilogin_message_templates';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'template_code',
        'template_name',
        'template_type',
        'subject',
        'content',
        'variables',
        'status',
    ];

    protected $casts = [
        'template_type' => 'integer',
        'variables' => 'array',
        'status' => 'integer',
    ];

    public function renderContent(array $vars): string
    {
        $content = $this->content;

        foreach ($vars as $key => $value) {
            $content = str_replace('{{' . $key . '}}', (string) $value, $content);
        }

        return $content;
    }
}
