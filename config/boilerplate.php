<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Laravel Boilerplate Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains configuration options for the Laravel Boilerplate.
    | You can customize these settings to match your project requirements.
    |
    */

    'name' => env('BOILERPLATE_NAME', 'Laravel Boilerplate'),
    'version' => '1.0.0',
    'description' => 'A comprehensive Laravel boilerplate with clean architecture',

    /*
    |--------------------------------------------------------------------------
    | Features Configuration
    |--------------------------------------------------------------------------
    */
    'features' => [
        'authentication' => true,
        'authorization' => true,
        'user_management' => true,
        'staff_management' => true,
        'messaging' => true,
        'notifications' => true,
        'file_uploads' => true,
        'export_functionality' => true,
        'global_search' => true,
        'api_endpoints' => true,
        'multi_language' => false,
        'audit_logs' => false,
        'two_factor_auth' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Modules Configuration
    |--------------------------------------------------------------------------
    */
    'modules' => [
        'users' => [
            'enabled' => true,
            'model' => App\Models\User::class,
            'controller' => App\Http\Controllers\Admin\UserController::class,
            'service' => App\Services\UserService::class,
            'permissions' => ['view users', 'create users', 'update users', 'delete users'],
        ],
        'staff' => [
            'enabled' => true,
            'model' => App\Models\Staff::class,
            'controller' => App\Http\Controllers\Admin\StaffController::class,
            'service' => App\Services\StaffService::class,
            'permissions' => ['view staff', 'create staff', 'update staff', 'delete staff'],
        ],
        'roles' => [
            'enabled' => true,
            'model' => Spatie\Permission\Models\Role::class,
            'controller' => App\Http\Controllers\Admin\RoleController::class,
            'service' => App\Services\RoleService::class,
            'permissions' => ['view roles', 'create roles', 'update roles', 'delete roles'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | API Configuration
    |--------------------------------------------------------------------------
    */
    'api' => [
        'version' => 'v1',
        'prefix' => 'api',
        'rate_limiting' => [
            'enabled' => true,
            'attempts' => 60,
            'decay_minutes' => 1,
        ],
        'authentication' => [
            'driver' => 'sanctum',
            'token_expiration' => null, // null = never expires
        ],
        'documentation' => [
            'enabled' => true,
            'title' => 'Laravel Boilerplate API',
            'description' => 'API documentation for Laravel Boilerplate',
            'version' => '1.0.0',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Frontend Configuration
    |--------------------------------------------------------------------------
    */
    'frontend' => [
        'framework' => 'vue3',
        'routing' => 'inertia',
        'styling' => 'tailwindcss',
        'ui_library' => 'custom',
        'build_tool' => 'vite',
        'typescript' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Performance Configuration
    |--------------------------------------------------------------------------
    */
    'performance' => [
        'caching' => [
            'enabled' => true,
            'driver' => env('CACHE_DRIVER', 'redis'),
            'ttl' => [
                'default' => 600, // 10 minutes
                'long' => 3600, // 1 hour
                'short' => 300, // 5 minutes
            ],
        ],
        'optimization' => [
            'eager_loading' => true,
            'query_optimization' => true,
            'response_compression' => true,
            'asset_optimization' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Configuration
    |--------------------------------------------------------------------------
    */
    'security' => [
        'password_rules' => [
            'min_length' => 8,
            'require_uppercase' => true,
            'require_lowercase' => true,
            'require_numbers' => true,
            'require_special_chars' => false,
        ],
        'session' => [
            'lifetime' => 120, // minutes
            'encrypt' => true,
        ],
        'csrf_protection' => true,
        'xss_protection' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | File Upload Configuration
    |--------------------------------------------------------------------------
    */
    'uploads' => [
        'disk' => env('FILESYSTEM_DISK', 'public'),
        'max_file_size' => 2048, // KB
        'allowed_images' => ['jpeg', 'jpg', 'png', 'gif'],
        'allowed_documents' => ['pdf', 'doc', 'docx', 'xlsx', 'csv'],
        'paths' => [
            'avatars' => 'images/avatars',
            'staff_photos' => 'images/staff',
            'documents' => 'documents',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Notification Configuration
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        'channels' => ['database', 'mail'],
        'mail' => [
            'enabled' => true,
            'queue' => true,
        ],
        'database' => [
            'enabled' => true,
            'cleanup_days' => 30,
        ],
        'real_time' => [
            'enabled' => false,
            'driver' => 'pusher', // pusher, ably, etc.
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Export Configuration
    |--------------------------------------------------------------------------
    */
    'export' => [
        'formats' => ['csv', 'pdf', 'excel'],
        'default_format' => 'csv',
        'pdf' => [
            'library' => 'dompdf',
            'paper_size' => 'A4',
            'orientation' => 'portrait',
        ],
        'csv' => [
            'delimiter' => ',',
            'enclosure' => '"',
            'escape' => '\\',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Localization Configuration
    |--------------------------------------------------------------------------
    */
    'localization' => [
        'enabled' => false,
        'default_locale' => 'en',
        'supported_locales' => ['en', 'es', 'fr', 'de'],
        'fallback_locale' => 'en',
    ],

    /*
    |--------------------------------------------------------------------------
    | Development Configuration
    |--------------------------------------------------------------------------
    */
    'development' => [
        'debug_mode' => env('APP_DEBUG', false),
        'profiling' => [
            'enabled' => env('APP_DEBUG', false),
            'query_log' => true,
        ],
        'testing' => [
            'database' => 'testing',
            'parallel' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Deployment Configuration
    |--------------------------------------------------------------------------
    */
    'deployment' => [
        'environment' => env('APP_ENV', 'production'),
        'maintenance_mode' => [
            'enabled' => false,
            'message' => 'We are currently performing scheduled maintenance.',
        ],
        'health_checks' => [
            'database' => true,
            'cache' => true,
            'storage' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Third Party Integrations
    |--------------------------------------------------------------------------
    */
    'integrations' => [
        'analytics' => [
            'google_analytics' => env('GOOGLE_ANALYTICS_ID'),
        ],
        'monitoring' => [
            'sentry' => env('SENTRY_LARAVEL_DSN'),
        ],
        'payments' => [
            'stripe' => [
                'enabled' => false,
                'key' => env('STRIPE_KEY'),
                'secret' => env('STRIPE_SECRET'),
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Theme Configuration
    |--------------------------------------------------------------------------
    */
    'theme' => [
        'default' => 'light',
        'available' => ['light', 'dark'],
        'colors' => [
            'primary' => '#3B82F6',
            'secondary' => '#64748B',
            'success' => '#10B981',
            'warning' => '#F59E0B',
            'danger' => '#EF4444',
            'info' => '#06B6D4',
        ],
    ],
];