<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$db = db();
$tids = manager_theater_ids();
if (empty($tids)) { $tids = [-1]; }
$in = implode(',', array_fill(0, count($tids), '?'));

$totalShows = (int)($db->prepare("SELECT COUNT(*) c FROM shows WHERE theater_id IN ($in)")->execute($tids) ?: 0);
$stmt = $db->prepare("SELECT COUNT(*) c FROM shows WHERE theater_id IN ($in)"); $stmt->execute($tids); $totalShows = (int)$stmt->fetch()['c'];
$stmt = $db->prepare("SELECT COUNT(*) c FROM bookings b JOIN shows s ON s.id=b.show_id WHERE s.theater_id IN ($in)"); $stmt->execute($tids); $totalBookings = (int)$stmt->fetch()['c'];
$stmt = $db->prepare("SELECT COALESCE(SUM(total_amount),0) s FROM bookings b JOIN shows s ON s.id=b.show_id WHERE s.theater_id IN ($in) AND b.booking_status='confirmed'"); $stmt->execute($tids); $revenue = (float)$stmt->fetch()['s'];

?>

<main class="admin-content col-12 col-md-9 col-lg-10 py-4">
	<div class="container-fluid">
		<h1 class="h4 mb-4">Manager Dashboard</h1>
		<div class="row g-3">
			<div class="col-12 col-md-4"><div class="admin-card stat"><div class="icon bg-primary text-white"><i class="bi bi-calendar-event"></i></div><div><div class="label text-muted">Shows</div><div class="value"><?php echo $totalShows; ?></div></div></div></div>
			<div class="col-12 col-md-4"><div class="admin-card stat"><div class="icon bg-warning text-dark"><i class="bi bi-ticket-detailed"></i></div><div><div class="label text-muted">Bookings</div><div class="value"><?php echo $totalBookings; ?></div></div></div></div>
			<div class="col-12 col-md-4"><div class="admin-card stat"><div class="icon bg-success text-white"><i class="bi bi-currency-dollar"></i></div><div><div class="label text-muted">Revenue</div><div class="value">$<?php echo number_format($revenue,2); ?></div></div></div></div>
		</div>
	</div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

