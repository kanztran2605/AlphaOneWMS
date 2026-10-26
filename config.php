<?php
// Cấu hình dùng chung; đặt mật khẩu DB bằng biến môi trường, không đặt trong View.
defined('ALPHAONE') || exit;
return [
    'db_host' => getenv('ALPHAONE_DB_HOST') ?: '127.0.0.1',
    'db_port' => (int) (getenv('ALPHAONE_DB_PORT') ?: 3306),
    'db_user' => getenv('ALPHAONE_DB_USER') ?: 'root',
    'db_password' => getenv('ALPHAONE_DB_PASSWORD') !== false ? getenv('ALPHAONE_DB_PASSWORD') : '',
    'db_name' => 'alphaone',
    'logo' => 'image/logo/logo-alphaone.png',
    'favicon' => 'image/logo/favicon.ico',
    'welcome' => 'image/background/background1.png',
];
