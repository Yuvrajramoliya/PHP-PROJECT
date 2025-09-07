<?php
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../includes/header.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$identifier = trim($_POST['identifier'] ?? '');
	$password = $_POST['password'] ?? '';
	$remember = !empty($_POST['remember']);
	if ($identifier === '' || $password === '') {
		$error = 'Email and password are required.';
	} else {
		$result = login_user_by_credentials($identifier, $password, $remember);
		if ($result['ok']) {
			redirect_after_login($result['user']['role']);
		} else {
			$error = $result['error'];
		}
	}
}
?>

<div class="content col-12 col-md-9 col-lg-10">
	<h1 class="h3 mb-3">Login</h1>
	<?php if ($error): ?>
		<div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
	<?php endif; ?>
	<div class="col-12 col-md-6 auth-card fade-in">
	<form method="post" class="needs-validation" novalidate>
		<div class="mb-3">
			<label class="form-label">Email or Username</label>
			<input type="text" class="form-control" name="identifier" required>
			<div class="invalid-feedback">Please enter your email or username.</div>
		</div>
		<div class="mb-3">
			<label class="form-label">Password</label>
			<input type="password" class="form-control" name="password" required>
			<div class="invalid-feedback">Please enter your password.</div>
		</div>
		<div class="form-check mb-3">
			<input class="form-check-input" type="checkbox" name="remember" id="remember">
			<label class="form-check-label" for="remember">Remember me</label>
		</div>
		<input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
		<button type="submit" class="btn btn-primary w-100">Login</button>
	</form>
	</div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

