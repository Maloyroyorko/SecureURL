<?php
declare(strict_types=1);
// Credit: Maloy Roy Orko - Web Security Insights
return [
    'base_url' => getenv('SHORT_BASE_URL') ?: '',
    'db_host' => getenv('SHORT_DB_HOST') ?: 'localhost',
    'db_name' => getenv('SHORT_DB_NAME') ?: '',
    'db_user' => getenv('SHORT_DB_USER') ?: '',
    'db_password' => getenv('SHORT_DB_PASSWORD') ?: '',
    'app_key' => getenv('SHORT_APP_KEY') ?: '',
    'setup_hash' => getenv('SHORT_SETUP_HASH') ?: '',
    'local_development' => false,
];
