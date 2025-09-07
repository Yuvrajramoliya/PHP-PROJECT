<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

if (empty($_SESSION['user'])) { header('Location: /pages/login.php'); exit; }
$uid = (int)$_SESSION['user']['id'];

$db = db();
$rows = $db->prepare('SELECT b.id, b.total_amount, b.booking_status, b.created_at, s.show_date, s.show_time, m.title, t.name as theater_name
                      FROM bookings b
                      JOIN shows s ON s.id=b.show_id
                      JOIN movies m ON m.id=s.movie_id
                      JOIN theaters t ON t.id=s.theater_id
                      WHERE b.user_id = ? ORDER BY b.created_at DESC');
$rows->execute([$uid]);
$rows = $rows->fetchAll();
?>

<div class="content col-12 col-md-9 col-lg-10">
	<h1 class="h4 mb-3">My Bookings</h1>
	<div class="admin-card">
		<div class="table-responsive">
			<table class="table align-middle">
				<thead><tr><th>Ticket</th><th>Movie</th><th>Theater</th><th>Date/Time</th><th>Total</th><th>Status</th><th></th></tr></thead>
				<tbody>
					<?php foreach ($rows as $r): $ticket = 'T' . str_pad((string)$r['id'], 8, '0', STR_PAD_LEFT); ?>
					<tr>
						<td><?php echo htmlspecialchars($ticket); ?></td>
						<td><?php echo htmlspecialchars($r['title']); ?></td>
						<td><?php echo htmlspecialchars($r['theater_name']); ?></td>
						<td><?php echo htmlspecialchars($r['show_date']); ?> <?php echo htmlspecialchars(substr($r['show_time'],0,5)); ?></td>
						<td>$<?php echo number_format($r['total_amount'],2); ?></td>
						<td><span class="badge bg-secondary"><?php echo htmlspecialchars($r['booking_status']); ?></span></td>
						<td class="text-end">
							<?php if ($r['booking_status'] === 'confirmed'): ?>
							<form method="post" action="/pages/cancel.php" onsubmit="return confirm('Cancel this booking?');" class="d-inline">
								<input type="hidden" name="booking_id" value="<?php echo (int)$r['id']; ?>">
								<button class="btn btn-sm btn-outline-danger">Cancel</button>
							</form>
							<?php endif; ?>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

