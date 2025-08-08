<?php
/**
 * General Helper Functions
 */

// Load constants first
require_once __DIR__ . '/Constants.php';

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params(
        SESSION_LIFETIME,
        SESSION_PATH,
        SESSION_DOMAIN,
        SESSION_SECURE,
        SESSION_HTTPONLY
    );
    session_start();
}

// Autoload classes
spl_autoload_register(function ($class_name) {
    $paths = [
        'Admin',
        'Artisan',
        'Customer',
        'Config'
    ];
    
    foreach ($paths as $path) {
        $file = APP_ROOT . "/{$path}/{$class_name}.php";
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// CSRF protection
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// File upload helper
function uploadFile($file, $targetDir) {
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    $fileName = uniqid() . '_' . basename($file['name']);
    $targetPath = $targetDir . '/' . $fileName;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return $fileName;
    }
    
    return false;
}

// Redirect helper
function redirect($url) {
    header("Location: {$url}");
    exit();
}

// Sanitize input
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Flash messages
function flash($name, $message = '', $class = 'alert alert-success') {
    if (!empty($message)) {
        $_SESSION[$name] = [
            'message' => $message,
            'class' => $class
        ];
    } elseif (!empty($_SESSION[$name])) {
        $flash = $_SESSION[$name];
        unset($_SESSION[$name]);
        return $flash;
    }
    return null;
}

/**
 * Calculate average rating from reviews
 */
function calculateAverageRating($reviews) {
    if (empty($reviews)) return 0;
    $total = 0;
    foreach ($reviews as $review) {
        $total += $review['rating'];
    }
    return $total / count($reviews);
}

/**
 * Shorten text with ellipsis
 */
function shortenText($text, $length = 100) {
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . '...';
}

/**
 * Display time ago
 */
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff/60) . ' min ago';
    if ($diff < 86400) return floor($diff/3600) . ' hours ago';
    if ($diff < 604800) return floor($diff/86400) . ' days ago';
    return date('M j, Y', $time);
}