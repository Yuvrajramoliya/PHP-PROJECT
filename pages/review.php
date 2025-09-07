<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$db = db();
$showId = (int)($_GET['show_id'] ?? 0);
$seats = json_decode($_GET['seats'] ?? '[]', true);
if ($showId <= 0 || !is_array($seats) || count($seats) === 0) { header('Location: /pages/showtimes.php'); exit; }

$show = $db->prepare('SELECT s.id, s.show_date, s.show_time, m.title, m.price, t.name as theater_name FROM shows s JOIN movies m ON m.id=s.movie_id JOIN theaters t ON t.id=s.theater_id WHERE s.id = ?');
$show->execute([$showId]);
$show = $show->fetch();
if (!$show) { header('Location: /pages/showtimes.php'); exit; }

// Fetch seat types and check availability
$placeholders = implode(',', array_fill(0, count($seats), '?'));
$params = $seats;
array_unshift($params, $showId);
$q = $db->prepare("SELECT seat_number, is_booked, seat_type FROM seats WHERE show_id = ? AND seat_number IN ($placeholders)");
$q->execute($params);
$rows = $q->fetchAll();

$map = [];
foreach ($rows as $r) { $map[$r['seat_number']] = $r; }
foreach ($seats as $s) { if (!isset($map[$s]) || (int)$map[$s]['is_booked'] === 1) { header('Location: /pages/seatmap.php?show_id=' . $showId); exit; } }

$typeMultiplier = ['regular'=>1,'premium'=>1.25,'vip'=>1.6];
$items = [];
$subtotal = 0;
foreach ($seats as $sn) {
	$type = $map[$sn]['seat_type'] ?: 'regular';
	$price = (float)$show['price'] * ($typeMultiplier[$type] ?? 1);
	$items[] = ['seat'=>$sn,'type'=>$type,'price'=>$price];
	$subtotal += $price;
}
$fees = $subtotal * 0.1;
$total = $subtotal + $fees;

?>

<div class="content col-12 col-md-9 col-lg-10">
	<h1 class="h4 mb-3">Review & Details</h1>
	<div class="row g-3">
		<div class="col-12 col-lg-8">
			<div class="card">
				<div class="card-body">
					<h5 class="card-title"><?php echo htmlspecialchars($show['title']); ?></h5>
					<div class="text-muted mb-2">Theater: <?php echo htmlspecialchars($show['theater_name']); ?> | Date: <?php echo htmlspecialchars($show['show_date']); ?> | Time: <?php echo htmlspecialchars(substr($show['show_time'],0,5)); ?></div>
					<ul class="list-group mb-3">
						<?php foreach ($items as $it): ?>
						<li class="list-group-item d-flex justify-content-between">
							<span><?php echo htmlspecialchars($it['seat']); ?> (<?php echo htmlspecialchars($it['type']); ?>)</span>
							<strong>$<?php echo number_format($it['price'], 2); ?></strong>
						</li>
						<?php endforeach; ?>
					</ul>
					<div class="d-flex justify-content-between"><span>Subtotal</span><strong>$<?php echo number_format($subtotal,2); ?></strong></div>
					<div class="d-flex justify-content-between"><span>Fees</span><strong>$<?php echo number_format($fees,2); ?></strong></div>
					<div class="d-flex justify-content-between mb-3"><span>Total</span><strong>$<?php echo number_format($total,2); ?></strong></div>
				</div>
			</div>
			<div class="card mt-3">
				<div class="card-body">
					<h5 class="card-title">Customer Details</h5>
					<form method="post" action="/pages/confirm.php" class="row g-2 needs-validation" novalidate>
						<input type="hidden" name="show_id" value="<?php echo (int)$showId; ?>">
						<input type="hidden" name="seats" value='<?php echo json_encode($seats); ?>'>
						<div class="col-12 col-md-6">
							<label class="form-label">Name</label>
							<input class="form-control" name="name" value="<?php echo htmlspecialchars($_SESSION['user']['username'] ?? ''); ?>" required>
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label">Email</label>
							<input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($_SESSION['user']['email'] ?? ''); ?>" required>
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label">Phone</label>
							<input type="tel" class="form-control" name="phone" pattern="^[0-9+\-()\s]{7,20}$" required>
						</div>
						<div class="col-12">
							<label class="form-label">Payment Method</label>
							<select name="payment" class="form-select" required>
								<option value="razorpay">Razorpay (placeholder)</option>
								<option value="paypal">PayPal (placeholder)</option>
								<option value="stripe">Stripe (placeholder)</option>
							</select>
						</div>
						<div class="col-12 mt-2">
							<button class="btn btn-success">Confirm & Pay</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<div class="col-12 col-lg-4">
			<div class="alert alert-info">Payment gateways are placeholders. Integrate SDKs as needed.</div>
		</div>
	</div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

