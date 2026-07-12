<?php

return [
    // 执行驱动：local（本地 PHP 进程执行）/ go_service（通过 CmsPro 本地服务执行）
    'execution_driver' => env('CMSPRO_TASKMGR_DRIVER', 'local'),

    // 调用本地服务时的 app_id 标识
    'app_id' => 'cmspro.taskmgr',
];
