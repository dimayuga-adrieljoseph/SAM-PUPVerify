<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Identity & Deployment Metadata
    |--------------------------------------------------------------------------
    |
    | Used to verify consistent application versions across load-balanced
    | instances and identify which instance served a given API request.
    |
    */

    'version' => env('APP_VERSION', '1.0.0'),

    'instance_id' => env('APP_INSTANCE_ID', gethostname() ?: 'pupverify-app'),

    /*
    |--------------------------------------------------------------------------
    | Shared Storage Configuration
    |--------------------------------------------------------------------------
    |
    | Uploaded files (e.g., CSV result imports) should be written to shared
    | object storage (such as S3/R2/MinIO) in multi-instance deployments so
    | application servers remain completely stateless.
    |
    */

    'uploads_disk' => env('UPLOADS_DISK', env('FILESYSTEM_DISK', 'local')),

    'csv_import' => [
        'max_file_size_kb' => (int) env('CSV_IMPORT_MAX_KB', 20480),
        'chunk_size' => (int) env('CSV_IMPORT_CHUNK_SIZE', 250),
        'storage_directory' => env('CSV_IMPORT_DIRECTORY', 'imports/results'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis & Cache TTLs (Seconds)
    |--------------------------------------------------------------------------
    */

    'cache' => [
        'result_verification_ttl' => (int) env('CACHE_RESULT_TTL', 300),
        'result_not_found_ttl' => (int) env('CACHE_RESULT_NOT_FOUND_TTL', 15),
        'announcements_ttl' => (int) env('CACHE_ANNOUNCEMENTS_TTL', 300),
        'programs_ttl' => (int) env('CACHE_PROGRAMS_TTL', 600),
        'dashboard_stats_ttl' => (int) env('CACHE_DASHBOARD_TTL', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | API Rate Limits (Requests Per Minute)
    |--------------------------------------------------------------------------
    */

    'rate_limits' => [
        'results_check_per_ip' => (int) env('RATE_LIMIT_RESULTS_CHECK_IP', 15),
        'results_check_per_exam_no' => (int) env('RATE_LIMIT_RESULTS_CHECK_EXAM', 5),
        'auth_login_per_email' => (int) env('RATE_LIMIT_AUTH_LOGIN_EMAIL', 5),
        'auth_login_per_ip' => (int) env('RATE_LIMIT_AUTH_LOGIN_IP', 20),
        'public_api_per_ip' => (int) env('RATE_LIMIT_PUBLIC_API', 60),
        'admin_api_per_user' => (int) env('RATE_LIMIT_ADMIN_API', 120),
        'admin_import_per_user' => (int) env('RATE_LIMIT_ADMIN_IMPORT', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Token & Session Security
    |--------------------------------------------------------------------------
    */

    'auth' => [
        'token_expiration_minutes' => env('SANCTUM_EXPIRATION') !== null
            ? (int) env('SANCTUM_EXPIRATION')
            : 480,
    ],

];
