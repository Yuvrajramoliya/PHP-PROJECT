<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$db = db();
$date = $_GET['date'] ?? date('Y-m-d');
$theater = (int)($_GET['theater'] ?? 0);

$theaters = $db->query('SELECT id, name FROM theaters ORDER BY name')->fetchAll();

$params = [$date];
$sql = 'SELECT s.id as show_id, s.show_date, s.show_time, s.available_seats, m.title, m.price, t.name as theater_name
        FROM shows s
        JOIN movies m ON m.id = s.movie_id
        JOIN theaters t ON t.id = s.theater_id
        WHERE s.show_date = ?';
if ($theater > 0) { $sql .= ' AND s.theater_id = ?'; $params[] = $theater; }
$sql .= ' ORDER BY s.show_time ASC';
$shows = $db->prepare($sql);
$shows->execute($params);
$shows = $shows->fetchAll();
?>

<div class="content col-12 col-md-9 col-lg-10">
	<h1 class="h3 mb-3">Showtimes</h1>
	<form class="row g-2 mb-3">
		<div class="col-auto">
			<input type="date" class="form-control" name="date" value="<?php echo htmlspecialchars($date); ?>">
		</div>
		<div class="col-auto">
			<select name="theater" class="form-select">
				<option value="0">All Theaters</option>
				<?php foreach ($theaters as $th): ?>
				<option value="<?php echo (int)$th['id']; ?>" <?php echo $theater===(int)$th['id']?'selected':''; ?>><?php echo htmlspecialchars($th['name']); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="col-auto"><button class="btn btn-primary">Filter</button></div>
	</form>

	<div class="row g-3">
		<?php foreach ($shows as $s): ?>
		<div class="col-12 col-md-6 col-lg-4">
			<div class="card h-100">
				<div class="card-body">
					<h5 class="card-title"><?php echo htmlspecialchars($s['title']); ?></h5>
					<div class="text-muted mb-2"><?php echo htmlspecialchars($s['theater_name']); ?></div>
					<div><strong>Date:</strong> <?php echo htmlspecialchars($s['show_date']); ?> <strong>Time:</strong> <?php echo htmlspecialchars(substr($s['show_time'],0,5)); ?></div>
					<div class="mb-2"><strong>Available:</strong> <?php echo (int)$s['available_seats']; ?></div>
					<a href="/pages/seatmap.php?show_id=<?php echo (int)$s['show_id']; ?>" class="btn btn-outline-primary w-100">Select Seats</a>
				</div>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

