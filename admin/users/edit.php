<?php
require_once __DIR__ . '/../../lib/auth.php';
require_role(['super_admin']);
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: /admin/users/index.php'); exit; }

$db = db();
$user = $db->prepare('SELECT id, username, email, role FROM users WHERE id = ?');
$user->execute([$id]);
$user = $user->fetch();
if (!$user) { header('Location: /admin/users/index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$username = trim($_POST['username'] ?? '');
	$email = trim($_POST['email'] ?? '');
	$role = $_POST['role'] ?? 'user';
	$password = $_POST['password'] ?? '';
	if ($username === '' || $email === '') {
		$error = 'Username and email are required.';
	} else {
		try {
			$upd = $db->prepare('UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?');
			$upd->execute([$username, $email, $role, $id]);
			if ($password !== '') {
				$hash = password_hash($password, PASSWORD_BCRYPT);
				$db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $id]);
			}
			header('Location: /admin/users/index.php');
			exit;
		} catch (Throwable $e) {
			$error = APP_DEBUG ? $e->getMessage() : 'Failed to update user.';
		}
	}
}
?>

<main class="admin-content col-12 col-md-9 col-lg-10 py-4">
	<div class="container-fluid">
		<h1 class="h4 mb-3">Edit User</h1>
		<div class="admin-card col-12 col-md-6">
			<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
			<form method="post" class="needs-validation" novalidate>
				<div class="mb-3"><label class="form-label">Username</label><input class="form-control" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required></div>
				<div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required></div>
				<div class="mb-3"><label class="form-label">Role</label>
					<select class="form-select" name="role">
						<?php foreach (['user','admin','super_admin'] as $r): ?>
						<option value="<?php echo $r; ?>" <?php echo $user['role']===$r?'selected':''; ?>><?php echo $r; ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="mb-3"><label class="form-label">New Password (optional)</label><input type="password" class="form-control" name="password"></div>
				<button class="btn btn-primary" type="submit">Save</button>
				<a href="/admin/users/index.php" class="btn btn-secondary">Cancel</a>
			</form>
		</div>
	</div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

