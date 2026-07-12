<?php

return [
    'name' => '家园共育宠物园',

    // 基础设置
    'basic' => [
        'enabled' => true,
    ],

    // 宠物设置
    'pet' => [
        'max_pets_per_student' => 3,
        'hunger_decay_rate' => 1,
        'happiness_decay_rate' => 1,
    ],

    // 彩蛋设置
    'egg' => [
        'max_eggs_per_day' => 5,
        'discovery_points' => 10,
    ],

    // 积分设置
    'points' => [
        'feeding_points' => 5,
        'interaction_points' => 3,
        'daily_limit' => 100,
    ],
];
