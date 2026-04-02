<?php

return [
    'subdomain'   => 'your_subdomain',       // субдомен аккаунта AmoCRM
    'access_token' => 'your_access_token',   // токен из Настройки → Интеграции → API

    'fields' => [
        'phone' => 0,   // ID поля "Телефон" контакта
        'email' => 0,   // ID поля "Email" контакта
    ],
    'create_contact' => true,
    'create_lead'    => true,
    'log_enabled'    => true,
    'log_path'       => __DIR__ . '/amo_log.txt',

    'dev_emails' => ['dev@example.com'],     // email для уведомлений об ошибках
    'site_name'  => 'example.com',
];