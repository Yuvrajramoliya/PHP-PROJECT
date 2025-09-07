<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$db = db();
$tids = manager_theater_ids(); if (empty($tids)) { $tids = [-1]; }
$in = implode(',', array_fill(0, count($tids), '?'));

$stmt = $db->prepare("SELECT f.id, f.rating, f.comments, f.created_at, u.username, t.name theater
                      FROM feedback f JOIN theaters t ON t.id=f.theater_id
                      LEFT JOIN users u ON u.id=f.user_id
                      WHERE f.theater_id IN ($in) ORDER BY f.created_at DESC");
$stmt->execute($tids);
$rows = $stmt->fetchAll();
?>

<main class="admin-content col-12 col-md-9 col-lg-10 py-4">
	<div class="container-fluid">
		<h1 class="h4 mb-3">Customer Feedback</h1>
		<div class="admin-card">
			<div class="table-responsive">
				<table class="table align-middle">
					<thead><tr><th>Theater</th><th>User</th><th>Rating</th><th>Comments</th><th>Date</th></tr></thead>
					<tbody>
						<?php foreach ($rows as $r): ?>
						<tr>
							<td><?php echo htmlspecialchars($r['theater']); ?></td>
							<td><?php echo htmlspecialchars($r['username'] ?? 'Guest'); ?></td>
							<td><?php echo (int)$r['rating']; ?>/5</td>
							<td><?php echo nl2br(htmlspecialchars($r['comments'] ?? '')); ?></td>
							<td><?php echo htmlspecialchars($r['created_at']); ?></td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

