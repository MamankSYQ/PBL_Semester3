<?php

function env_value(string $key, string $default = ''): string {
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

return [
    'db_host' => env_value('DB_HOST', '127.0.0.1'),
    'db_port' => env_value('DB_PORT', '5432'),
    'db_name' => env_value('DB_NAME', 'washup'),
    'db_user' => env_value('DB_USER', 'postgres'),
    'db_pass' => env_value('DB_PASSWORD', ''),
    'db_sslmode' => env_value('DB_SSLMODE', 'prefer'),
    'timezone' => 'Asia/Jakarta',
    'SMTP_HOST' => env_value('SMTP_HOST'),
    'SMTP_PORT' => env_value('SMTP_PORT', '587'),
    'SMTP_USER' => env_value('SMTP_USER'),
    'SMTP_PASS' => env_value('SMTP_PASS'),
    'MAIL_FROM_EMAIL' => env_value('MAIL_FROM_EMAIL'),
    'MAIL_FROM_NAME' => env_value('MAIL_FROM_NAME', 'WASHUP - Maju Bersama Car Wash 2'),
];
