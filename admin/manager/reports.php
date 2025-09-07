<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$db = db();
$tids = manager_theater_ids(); if (empty($tids)) { $tids = [-1]; }
$in = implode(',', array_fill(0, count($tids), '?'));

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$stmt = $db->prepare("SELECT DATE(b.created_at) d, ROUND(SUM(b.total_amount),2) amt
                      FROM bookings b JOIN shows s ON s.id=b.show_id
                      WHERE s.theater_id IN ($in) AND b.booking_status='confirmed' AND DATE(b.created_at) BETWEEN ? AND ?
                      GROUP BY DATE(b.created_at) ORDER BY d");
$params = array_merge($tids, [$from, $to]);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$labels = array_column($rows, 'd');
$data = array_map('floatval', array_column($rows, 'amt'));
?>

<main class="admin-content col-12 col-md-9 col-lg-10 py-4">
	<div class="container-fluid">
		<h1 class="h4 mb-3">Reports</h1>
		<form class="row g-2 mb-3">
			<div class="col-auto"><input type="date" class="form-control" name="from" value="<?php echo htmlspecialchars($from); ?>"></div>
			<div class="col-auto"><input type="date" class="form-control" name="to" value="<?php echo htmlspecialchars($to); ?>"></div>
			<div class="col-auto"><button class="btn btn-primary">Apply</button></div>
		</form>
		<div class="admin-card">
			<canvas id="rev" height="120"></canvas>
		</div>
	</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const labels = <?php echo json_encode($labels); ?>;
const data = <?php echo json_encode($data); ?>;
new Chart(document.getElementById('rev').getContext('2d'), {
	type: 'line',
	data: { labels, datasets: [{ label: 'Revenue', data, borderColor: '#0d6efd', fill: false }] },
	optons: { responsive: true }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

