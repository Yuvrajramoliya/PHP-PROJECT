<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../includes/header.php';

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$username = trim($_POST['username'] ?? '');
	$email = trim($_POST['email'] ?? '');
	$phone = trim($_POST['phone'] ?? '');
	$password = $_POST['password'] ?? '';
	$confirm = $_POST['confirm_password'] ?? '';

	if ($username === '' || $email === '' || $password === '') {
		$error = 'All fields are required.';
	} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$error = 'Invalid email address.';
	} elseif ($password !== $confirm) {
		$error = 'Passwords do not match.';
	} else {
		try {
			$stmt = db()->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
			$stmt->execute([$email, $username]);
			if ($stmt->fetch()) {
				$error = 'Email or username already exists.';
			} else {
				$hash = password_hash($password, PASSWORD_BCRYPT);
				$ins = db()->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, "user")');
				$ins->execute([$username, $email, $hash]);
				$userId = (int) db()->lastInsertId();
				// store phone in profile
				$prof = db()->prepare('INSERT INTO user_profiles (user_id, phone) VALUES (?, ?) ON DUPLICATE KEY UPDATE phone = VALUES(phone)');
				$prof->execute([$userId, $phone]);
				$success = 'Registration successful. You can now log in.';
			}
		} catch (Throwable $e) {
			$error = APP_DEBUG ? $e->getMessage() : 'Registration failed.';
		}
	}
}
?>

<div class="content col-12 col-md-9 col-lg-10">
	<h1 class="h3 mb-3">Register</h1>
	<?php if ($error): ?>
		<div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
	<?php elseif ($success): ?>
		<div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
	<?php endif; ?>
	<div class="col-12 col-md-6 auth-card fade-in">
	<form method="post" class="needs-validation" novalidate>
		<div class="mb-3">
			<label class="form-label">Username</label>
			<input type="text" class="form-control" name="username" required>
			<div class="invalid-feedback">Please enter a username.</div>
		</div>
		<div class="mb-3">
			<label class="form-label">Email</label>
			<input type="email" class="form-control" name="email" required>
			<div class="invalid-feedback">Please enter a valid email.</div>
		</div>
		<div class="mb-3">
			<label class="form-label">Phone</label>
			<input type="tel" class="form-control" name="phone" pattern="^[0-9+\-()\s]{7,20}$" required>
			<div class="invalid-feedback">Please enter a valid phone number.</div>
		</div>
		<div class="mb-3">
			<label class="form-label">Password</label>
			<input type="password" class="form-control" name="password" id="password" required>
			<div class="form-text" id="pwdHelp">Use 8+ chars with letters, numbers and symbols.</div>
			<div class="progress" style="height:6px;"><div id="strengthBar" class="progress-bar" role="progressbar" style="width: 0%;"></div></div>
		</div>
		<div class="mb-3">
			<label class="form-label">Confirm Password</label>
			<input type="password" class="form-control" name="confirm_password" required>
			<div class="invalid-feedback">Passwords must match.</div>
		</div>
		<input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
		<button type="submit" class="btn btn-primary w-100">Register</button>
	</form>
	</div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

