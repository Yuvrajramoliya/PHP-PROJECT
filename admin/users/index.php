<?php
require_once __DIR__ . '/../../lib/auth.php';
require_role(['super_admin']);
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$db = db();

// Handle deletes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
	$id = (int) $_POST['delete_id'];
	if ($id > 0) {
		$del = $db->prepare('DELETE FROM users WHERE id = ?');
		$del->execute([$id]);
	}
}

$users = $db->query('SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC')->fetchAll();
?>

<main class="admin-content col-12 col-md-9 col-lg-10 py-4">
	<div class="container-fluid">
		<div class="d-flex justify-content-between align-items-center mb-3">
			<h1 class="h4">Users</h1>
			<a href="create.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add User</a>
		</div>
		<div class="admin-card">
			<div class="table-responsive">
				<table class="table table-striped align-middle">
					<thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Joined</th><th></th></tr></thead>
					<tbody>
						<?php foreach ($users as $u): ?>
						<tr>
							<td><?php echo (int)$u['id']; ?></td>
							<td><?php echo htmlspecialchars($u['username']); ?></td>
							<td><?php echo htmlspecialchars($u['email']); ?></td>
							<td><span class="badge bg-secondary"><?php echo htmlspecialchars($u['role']); ?></span></td>
							<td><?php echo htmlspecialchars($u['created_at']); ?></td>
							<td class="text-end">
								<a class="btn btn-sm btn-outline-primary" href="edit.php?id=<?php echo (int)$u['id']; ?>"><i class="bi bi-pencil"></i></a>
								<form method="post" class="d-inline" onsubmit="return confirm('Delete user?');">
									<input type="hidden" name="delete_id" value="<?php echo (int)$u['id']; ?>">
									<button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
								</form>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

