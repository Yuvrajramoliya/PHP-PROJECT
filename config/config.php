<?php
// Global configuration: environment, error handling, timezone, session

// Helper to read env with default
function env(string $key, $default = null) {
	$value = getenv($key);
	return $value === false ? $default : $value;
}

// App environment
define('APP_ENV', env('APP_ENV', 'development'));
define('APP_DEBUG', filter_var(env('APP_DEBUG', APP_ENV !== 'production' ? 'true' : 'false'), FILTER_VALIDATE_BOOLEAN));

// Timezone
date_default_timezone_set(env('TIMEZONE', 'UTC'));

// Error reporting
if (APP_DEBUG) {
	ini_set('display_errors', '1');
	ini_set('display_startup_errors', '1');
	error_reporting(E_ALL);
} else {
	ini_set('display_errors', '0');
	ini_set('display_startup_errors', '0');
	// Log errors to file (ensure web server has write permission to this directory)
	ini_set('log_errors', '1');
	if (!is_dir(__DIR__ . '/../storage/logs')) {
		@mkdir(__DIR__ . '/../storage/logs', 0775, true);
	}
	ini_set('error_log', __DIR__ . '/../storage/logs/php-error.log');
	error_reporting(E_ALL & ~E_NOTICE & ~E_STRICT & ~E_DEPRECATED);
}

// Session configuration
$sessionName = env('SESSION_NAME', 'movie_booking_sess');
$sessionSecure = filter_var(env('SESSION_SECURE', 'false'), FILTER_VALIDATE_BOOLEAN);
$sessionHttpOnly = filter_var(env('SESSION_HTTP_ONLY', 'true'), FILTER_VALIDATE_BOOLEAN);
$sessionSameSite = env('SESSION_SAME_SITE', 'Lax'); // Lax, Strict, None

if (session_status() === PHP_SESSION_NONE) {
	$cookieParams = [
		'lifetime' => 60 * 60 * 3, // 3 hours
		'path' => '/',
		'domain' => '',
		'secure' => $sessionSecure,
		'httponly' => $sessionHttpOnly,
		'samesite' => $sessionSameSite,
	];
	if (PHP_VERSION_ID >= 70300) {
		session_set_cookie_params($cookieParams);
	} else {
		// Fallback for older PHP (no samesite support via array)
		session_set_cookie_params($cookieParams['lifetime'], $cookieParams['path'], $cookieParams['domain'], $cookieParams['secure'], $cookieParams['httponly']);
	}
	session_name($sessionName);
	session_start();
}

// Database settings
define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_PORT', (int) env('DB_PORT', '3306'));
define('DB_NAME', env('DB_NAME', 'movie_booking'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));
define('DB_CHARSET', env('DB_CHARSET', 'utf8mb4'));

// Base URL (used for asset links)
define('APP_URL', rtrim(env('APP_URL', ''), '/'));

// Utility: build asset URL
function asset(string $path): string {
	$base = APP_URL !== '' ? APP_URL : '';
	return $base . '/' . ltrim($path, '/');
}

// CSRF token helper
if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function csrf_token(): string {
	return $_SESSION['csrf_token'] ?? '';
}

?>

