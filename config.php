<?php
declare(strict_types=1);
// Credit: Maloy Roy Orko - Web Security Insights
// Set environment variables or edit fallback values privately; never commit secrets.
return [
    'base_url' => getenv('SHORT_BASE_URL') ?: '',
    'db_host' => getenv('SHORT_DB_HOST') ?: 'localhost',
    'db_name' => getenv('SHORT_DB_NAME') ?: '',
    'db_user' => getenv('SHORT_DB_USER') ?: '',
    'db_password' => getenv('SHORT_DB_PASSWORD') ?: '',
    'app_key' => getenv('SHORT_APP_KEY') ?: '', // 64 hex chars from random_bytes(32)
    'setup_hash' => getenv('SHORT_SETUP_HASH') ?: '', // SHA-256 of random setup token
    'local_development' => false, // loopback only; never enable on hosting
];
