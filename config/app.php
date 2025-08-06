<?php
/**
 * Application Configuration
 * 
 * This file contains the general configuration for the application.
 */

return [
    // Application information
    'name' => 'Architect Portfolio CMS',
    'version' => '1.0.0',
    
    // Base URL (without trailing slash)
    'url' => 'http://localhost',
    
    // Environment (dev, prod)
    'environment' => 'dev',
    
    // Debug mode (enables detailed error messages)
    'debug' => true,
    
    // Security settings
    'security' => [
        // Key used for encryption and token generation (change this in production!)
        'key' => 'change_this_to_a_random_string_in_production',
        
        // Token lifetime in seconds (24 hours)
        'token_lifetime' => 86400,
        
        // CSRF protection
        'csrf_protection' => true,
        
        // Session settings
        'session' => [
            'name' => 'architect_cms_session',
            'lifetime' => 7200, // 2 hours
            'secure' => false, // Set to true in production with HTTPS
            'http_only' => true,
            'same_site' => 'Lax', // Strict, Lax, or None
        ],
    ],
    
    // Email configuration
    'email' => [
        // Prefer SMTP_* variables (Phase 2.2) but fall back to MAIL_* variables
        'from_name' => getenv('SMTP_FROM_NAME') ?: getenv('MAIL_FROM_NAME') ?: 'Architect Portfolio CMS',
        'from_email' => getenv('SMTP_FROM_EMAIL') ?: getenv('MAIL_FROM_ADDRESS') ?: 'noreply@example.com',
        'smtp' => [
            'host' => getenv('SMTP_HOST') ?: getenv('MAIL_HOST') ?: 'localhost',
            'port' => getenv('SMTP_PORT') ?: getenv('MAIL_PORT') ?: 25,
            'encryption' => getenv('SMTP_ENCRYPTION') ?: getenv('MAIL_ENCRYPTION') ?: 'off', // tls, ssl, or off
            'username' => getenv('SMTP_USERNAME') ?: getenv('MAIL_USERNAME') ?: '',
            'password' => getenv('SMTP_PASSWORD') ?: getenv('MAIL_PASSWORD') ?: '',
        ],
        // Debug mode for email (only in development)
        'debug' => getenv('APP_ENV') === 'dev',
    ],
    
    // File upload settings
    'uploads' => [
        'max_size' => 10 * 1024 * 1024, // 10MB
        'allowed_types' => [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
        ],
        'image_resize' => [
            'enabled' => true,
            'max_width' => 2000,
            'max_height' => 2000,
            'quality' => 85,
        ],
        'convert_to_webp' => true,
        'create_thumbnails' => true,
        'thumbnail_sizes' => [
            'small' => ['width' => 300, 'height' => 300],
            'medium' => ['width' => 600, 'height' => 600],
        ],
    ],
    
    // Logging configuration
    'logging' => [
        'enabled' => true,
        'level' => 'debug', // debug, info, notice, warning, error, critical, alert, emergency
        'file' => __DIR__ . '/../logs/app.log',
        'error_file' => __DIR__ . '/../logs/errors.log',
    ],
    
    // Cache settings
    'cache' => [
        'enabled' => true,
        'directory' => __DIR__ . '/../data/cache',
        'lifetime' => 3600, // 1 hour
    ],
    
    // Timezone
    'timezone' => 'Europe/Paris',
    
    // Locale
    'locale' => 'fr_FR',
];