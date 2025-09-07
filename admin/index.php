<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';

if (empty($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin','super_admin'], true)) {
	header('Location: /pages/login.php');
	exit;
}
?>

<div class="content col-12 col-md-9 col-lg-10">
	<h1 class="h3 mb-3">Admin Dashboard</h1>
	<div class="row g-3">
		<div class="col-12 col-md-6">
			<div class="card"><div class="card-body">
				<h5 class="card-title">Movies</h5>
				<p class="card-text">Manage movie listings.</p>
			</div></div>
		</div>
		<div class="col-12 col-md-6">
			<div class="card"><div class="card-body">
				<h5 class="card-title">Theaters & Shows</h5>
				<p class="card-text">Manage theaters and showtimes.</p>
			</div></div>
		</div>
	</div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

