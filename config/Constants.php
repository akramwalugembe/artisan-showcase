<?php
/**
 * Application Constants
 */

// Base paths
define('APP_ROOT', dirname(dirname(__FILE__)));
define('APP_NAME', 'Digital Artisan Showcase Platform');

// Session configuration
define('SESSION_NAME', 'artisan_showcase_session');
define('SESSION_LIFETIME', 86400); // 24 hours
define('SESSION_PATH', '/');
define('SESSION_DOMAIN', '');
define('SESSION_SECURE', false);
define('SESSION_HTTPONLY', true);

// Security
define('PASSWORD_ALGO', PASSWORD_BCRYPT);
define('PASSWORD_OPTIONS', ['cost' => 12]);

// File uploads
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif']);