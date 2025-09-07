<?php
require_once __DIR__ . '/../config/database.php';

// Ensure auxiliary tables exist for auth
function auth_bootstrap(): void {
	// remember_me_tokens: stores selector/validator hash pairs
	$sql = "CREATE TABLE IF NOT EXISTS remember_me_tokens (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		user_id BIGINT UNSIGNED NOT NULL,
		selector CHAR(12) NOT NULL,
		validator_hash CHAR(64) NOT NULL,
		expires_at DATETIME NOT NULL,
		created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY uk_selector (selector),
		KEY idx_user (user_id),
		CONSTRAINT fk_rmt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
	try { db()->exec($sql); } catch (Throwable $e) { /* ignore on shared hosts */ }

	// user_profiles: optional extended user info
	$sql2 = "CREATE TABLE IF NOT EXISTS user_profiles (
		user_id BIGINT UNSIGNED NOT NULL,
		phone VARCHAR(30) NULL,
		created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
		updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		PRIMARY KEY (user_id),
		CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
	try { db()->exec($sql2); } catch (Throwable $e) { /* ignore */ }
}

auth_bootstrap();

function login_user_by_credentials(string $identifier, string $password, bool $rememberMe = false): array {
	// identifier can be email or username
	$stmt = db()->prepare('SELECT id, username, email, password_hash, role FROM users WHERE email = ? OR username = ? LIMIT 1');
	$stmt->execute([$identifier, $identifier]);
	$user = $stmt->fetch();
	if (!$user || !password_verify($password, $user['password_hash'])) {
		return ['ok' => false, 'error' => 'Invalid credentials.'];
	}
	$_SESSION['user'] = [
		'id' => $user['id'],
		'username' => $user['username'],
		'email' => $user['email'],
		'role' => $user['role'],
	];

	if ($rememberMe) {
		issue_remember_me_token((int)$user['id']);
	}
	return ['ok' => true, 'user' => $user];
}

function issue_remember_me_token(int $userId): void {
	$selector = bin2hex(random_bytes(6));
	$validator = bin2hex(random_bytes(32));
	$hash = hash('sha256', $validator);
	$expires = (new DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s');
	$stmt = db()->prepare('INSERT INTO remember_me_tokens (user_id, selector, validator_hash, expires_at) VALUES (?, ?, ?, ?)');
	$stmt->execute([$userId, $selector, $hash, $expires]);
	$cookieValue = $selector . ':' . $validator;
	setcookie('remember_me', $cookieValue, [
		'expires' => time() + 60 * 60 * 24 * 30,
		'path' => '/',
		'domain' => '',
		'secure' => filter_var(getenv('SESSION_SECURE') ?: 'false', FILTER_VALIDATE_BOOLEAN),
		'httponly' => true,
		'samesite' => getenv('SESSION_SAME_SITE') ?: 'Lax',
	]);
}

function try_auto_login_from_cookie(): void {
	if (!empty($_SESSION['user'])) { return; }
	$cookie = $_COOKIE['remember_me'] ?? '';
	if ($cookie === '' || strpos($cookie, ':') === false) { return; }
	list($selector, $validator) = explode(':', $cookie, 2);
	if ($selector === '' || $validator === '') { return; }
	$stmt = db()->prepare('SELECT r.user_id, r.validator_hash, r.expires_at, u.username, u.email, u.role FROM remember_me_tokens r JOIN users u ON u.id = r.user_id WHERE r.selector = ? LIMIT 1');
	$stmt->execute([$selector]);
	$row = $stmt->fetch();
	if (!$row) { return; }
	if (new DateTimeImmutable($row['expires_at']) < new DateTimeImmutable()) { return; }
	if (!hash_equals($row['validator_hash'], hash('sha256', $validator))) { return; }
	$_SESSION['user'] = [
		'id' => (int) $row['user_id'],
		'username' => $row['username'],
		'email' => $row['email'],
		'role' => $row['role'],
	];
}

function logout_user(): void {
	// Remove remember me token if present
	$cookie = $_COOKIE['remember_me'] ?? '';
	if ($cookie && strpos($cookie, ':') !== false) {
		list($selector,) = explode(':', $cookie, 2);
		try {
			$del = db()->prepare('DELETE FROM remember_me_tokens WHERE selector = ?');
			$del->execute([$selector]);
		} catch (Throwable $e) { /* ignore */ }
	}
	setcookie('remember_me', '', time() - 3600, '/');
	$_SESSION = [];
	if (ini_get('session.use_cookies')) {
		$params = session_get_cookie_params();
		setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool)$params['secure'], (bool)$params['httponly']);
	}
	session_destroy();
}

function redirect_after_login(string $role): void {
	if ($role === 'admin') {
		header('Location: /admin/');
		exit;
	} elseif ($role === 'super_admin') {
		header('Location: /admin/super.php');
		exit;
	}
	header('Location: /pages/index.php');
	exit;
}

// Attempt auto login on every include
try_auto_login_from_cookie();

function require_role(array $roles): void {
	if (empty($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', $roles, true)) {
		header('Location: /pages/login.php');
		exit;
	}
}

?>

