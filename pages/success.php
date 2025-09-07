<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$db = db();
$bookingId = (int)($_GET['booking_id'] ?? 0);
$b = $db->prepare('SELECT b.id, b.total_amount, s.show_date, s.show_time, m.title, t.name as theater_name FROM bookings b JOIN shows s ON s.id=b.show_id JOIN movies m ON m.id=s.movie_id JOIN theaters t ON t.id=s.theater_id WHERE b.id = ?');
$b->execute([$bookingId]);
$b = $b->fetch();
if (!$b) { header('Location: /pages/showtimes.php'); exit; }
$ticketId = 'T' . str_pad((string)$bookingId, 8, '0', STR_PAD_LEFT);
?>

<div class="content col-12 col-md-9 col-lg-10">
	<div class="card">
		<div class="card-body">
			<h3 class="card-title text-success">Booking Confirmed</h3>
			<p>Your ticket ID is <strong><?php echo htmlspecialchars($ticketId); ?></strong></p>
			<p>Movie: <strong><?php echo htmlspecialchars($b['title']); ?></strong> at <?php echo htmlspecialchars($b['theater_name']); ?></p>
			<p>Date: <?php echo htmlspecialchars($b['show_date']); ?> Time: <?php echo htmlspecialchars(substr($b['show_time'],0,5)); ?></p>
			<p>Total Paid: $<?php echo number_format($b['total_amount'],2); ?></p>
			<div class="mt-3">
				<div class="p-3 bg-light border d-inline-block">
					<!-- QR placeholder -->
					<code><?php echo htmlspecialchars($ticketId); ?></code>
				</div>
			</div>
			<a class="btn btn-primary mt-3" href="/pages/history.php">View Booking History</a>
		</div>
	</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

