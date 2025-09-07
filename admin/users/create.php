<?php
require_once __DIR__ . '/../../lib/auth.php';
require_role(['super_admin']);
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$username = trim($_POST['username'] ?? '');
	$email = trim($_POST['email'] ?? '');
	$role = $_POST['role'] ?? 'user';
	$password = $_POST['password'] ?? '';
	if ($username === '' || $email === '' || $password === '') {
		$error = 'All fields are required.';
	} else {
		try {
			$exists = db()->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
			$exists->execute([$email, $username]);
			if ($exists->fetch()) {
				$error = 'User already exists.';
			} else {
				$hash = password_hash($password, PASSWORD_BCRYPT);
				$ins = db()->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)');
				$ins->execute([$username, $email, $hash, $role]);
				header('Location: /admin/users/index.php');
				exit;
			}
		} catch (Throwable $e) {
			$error = APP_DEBUG ? $e->getMessage() : 'Failed to create user.';
		}
	}
}
?>

<main class="admin-content col-12 col-md-9 col-lg-10 py-4">
	<div class="container-fluid">
		<h1 class="h4 mb-3">Add User</h1>
		<div class="admin-card col-12 col-md-6">
			<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
			<form method="post" class="needs-validation" novalidate>
				<div class="mb-3"><label class="form-label">Username</label><input class="form-control" name="username" required></div>
				<div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" required></div>
				<div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" name="password" required></div>
				<div class="mb-3"><label class="form-label">Role</label>
					<select class="form-select" name="role">
						<option value="user">user</option>
						<option value="admin">admin</option>
						<option value="super_admin">super_admin</option>
					</select>
				</div>
				<button class="btn btn-primary" type="submit">Create</button>
				<a href="/admin/users/index.php" class="btn btn-secondary">Cancel</a>
			</form>
		</div>
	</div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

