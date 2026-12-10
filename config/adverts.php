<?php

use App\Enums\ServiceType;

return [
    'timezone' => 'Asia/Almaty',
    'login_attempts' => 4,
    'login_lock_seconds' => 5 * 60,
    'tariffs' => [
        ServiceType::Top->value => ['days' => 1, 'price' => '300.00'],
        ServiceType::Urgent->value => ['days' => 7, 'price' => '1000.00'],
        ServiceType::Badge->value => ['days' => 14, 'price' => '1500.00'],
    ],
];
