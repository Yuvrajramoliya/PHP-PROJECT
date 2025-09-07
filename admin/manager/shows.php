<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$db = db();
$tids = manager_theater_ids();
if (empty($tids)) { $tids = [-1]; }
$in = implode(',', array_fill(0, count($tids), '?'));

// Handle new show scheduling
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['movie_id'])) {
	$movie = (int)$_POST['movie_id'];
	$theater = (int)$_POST['theater_id'];
	$date = $_POST['date'] ?? '';
	$time = $_POST['time'] ?? '';
	if ($movie && $theater && $date && $time && in_array($theater, $tids, true)) {
		try {
			// capacity from theater
			$c = $db->prepare('SELECT total_seats FROM theaters WHERE id = ?'); $c->execute([$theater]); $cap = (int)($c->fetch()['total_seats'] ?? 0);
			$ins = $db->prepare('INSERT INTO shows (movie_id, theater_id, show_date, show_time, available_seats) VALUES (?, ?, ?, ?, ?)');
			$ins->execute([$movie, $theater, $date, $time, $cap]);
			$msg = 'Show scheduled.';
		} catch (Throwable $e) { $msg = APP_DEBUG ? $e->getMessage() : 'Failed to schedule.'; }
	}
}

$movies = $db->query('SELECT id, title FROM movies WHERE status IN ("now_showing","coming_soon") ORDER BY title')->fetchAll();
$theaters = [];
if (!empty($tids)) {
	$place = implode(',', array_fill(0, count($tids), '?'));
	$st = $db->prepare("SELECT id, name FROM theaters WHERE id IN ($place) ORDER BY name"); $st->execute($tids); $theaters = $st->fetchAll();
}

$st = $db->prepare("SELECT s.id, m.title, t.name as theater, s.show_date, s.show_time, s.available_seats FROM shows s JOIN movies m ON m.id=s.movie_id JOIN theaters t ON t.id=s.theater_id WHERE s.theater_id IN ($in) ORDER BY s.show_date DESC, s.show_time DESC");
$st->execute($tids);
$shows = $st->fetchAll();
?>

<main class="admin-content col-12 col-md-9 col-lg-10 py-4">
	<div class="container-fluid">
		<div class="d-flex justify-content-between align-items-center mb-3">
			<h1 class="h4">Shows</h1>
		</div>
		<?php if ($msg): ?><div class="alert alert-info"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
		<div class="admin-card mb-4">
			<form method="post" class="row g-2 align-items-end">
				<div class="col-12 col-md-4">
					<label class="form-label">Movie</label>
					<select class="form-select" name="movie_id" required>
						<?php foreach ($movies as $m): ?><option value="<?php echo (int)$m['id']; ?>"><?php echo htmlspecialchars($m['title']); ?></option><?php endforeach; ?>
					</select>
				</div>
				<div class="col-12 col-md-4">
					<label class="form-label">Theater</label>
					<select class="form-select" name="theater_id" required>
						<?php foreach ($theaters as $t): ?><option value="<?php echo (int)$t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option><?php endforeach; ?>
					</select>
				</div>
				<div class="col-6 col-md-2"><label class="form-label">Date</label><input type="date" class="form-control" name="date" required></div>
				<div class="col-6 col-md-2"><label class="form-label">Time</label><input type="time" class="form-control" name="time" required></div>
				<div class="col-12"><button class="btn btn-primary mt-2">Schedule</button></div>
			</form>
		</div>
		<div class="admin-card">
			<div class="table-responsive">
				<table class="table align-middle">
					<thead><tr><th>Movie</th><th>Theater</th><th>Date</th><th>Time</th><th>Available</th></tr></thead>
					<tbody>
						<?php foreach ($shows as $s): ?>
						<tr>
							<td><?php echo htmlspecialchars($s['title']); ?></td>
							<td><?php echo htmlspecialchars($s['theater']); ?></td>
							<td><?php echo htmlspecialchars($s['show_date']); ?></td>
							<td><?php echo htmlspecialchars(substr($s['show_time'],0,5)); ?></td>
							<td><?php echo (int)$s['available_seats']; ?></td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

