<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$db = db();
$showId = (int)($_GET['show_id'] ?? 0);
if ($showId <= 0) { header('Location: /pages/showtimes.php'); exit; }

$show = $db->prepare('SELECT s.id, s.show_date, s.show_time, m.title, m.price, t.name as theater_name, t.num_rows, t.seats_per_row FROM shows s JOIN movies m ON m.id=s.movie_id JOIN theaters t ON t.id=s.theater_id WHERE s.id = ?');
$show->execute([$showId]);
$show = $show->fetch();
if (!$show) { header('Location: /pages/showtimes.php'); exit; }

?>

<div class="content col-12 col-md-9 col-lg-10">
	<h1 class="h4 mb-2"><?php echo htmlspecialchars($show['title']); ?> - <?php echo htmlspecialchars($show['theater_name']); ?></h1>
	<div class="mb-3 text-muted">Date: <?php echo htmlspecialchars($show['show_date']); ?> | Time: <?php echo htmlspecialchars(substr($show['show_time'],0,5)); ?></div>

	<div class="row g-3">
		<div class="col-12 col-lg-8">
			<div id="seatContainer" class="p-3 bg-white rounded border"></div>
		</div>
		<div class="col-12 col-lg-4">
			<div class="card">
				<div class="card-body">
					<h5 class="card-title">Booking Summary</h5>
					<ul id="selectedList" class="list-group mb-3"></ul>
					<div class="d-flex justify-content-between"><span>Subtotal</span><strong id="subtotal">$0.00</strong></div>
					<div class="d-flex justify-content-between"><span>Fees</span><strong id="fees">$0.00</strong></div>
					<div class="d-flex justify-content-between mb-3"><span>Total</span><strong id="total">$0.00</strong></div>
					<a id="continueBtn" href="#" class="btn btn-primary w-100 disabled">Continue</a>
				</div>
			</div>
			<div class="mt-3 small text-muted">
				<span class="badge bg-secondary">Regular</span>
				<span class="badge bg-warning text-dark">Premium</span>
				<span class="badge bg-success">VIP</span>
			</div>
		</div>
	</div>
</div>

<script>
const showId = <?php echo (int)$showId; ?>;
const basePrice = <?php echo (float)$show['price']; ?>;
const typeMultiplier = { regular: 1, premium: 1.25, vip: 1.6 };

async function fetchSeats() {
	const res = await fetch(`/pages/seats_api.php?show_id=${showId}`);
	return res.json();
}

function renderSeatMap(data) {
	const container = document.getElementById('seatContainer');
	container.innerHTML = '';
	const grid = document.createElement('div');
	grid.className = 'd-grid';
	grid.style.gridTemplateColumns = `repeat(${data.seatsPerRow}, 1fr)`;
	grid.style.gap = '6px';

	data.seats.forEach(s => {
		const btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'btn btn-sm';
		btn.dataset.seat = s.seat_number;
		btn.dataset.type = s.seat_type || 'regular';
		btn.disabled = !!s.is_booked;
		btn.textContent = s.seat_number;
		if (s.is_booked) {
			btn.classList.add('btn-outline-secondary');
		} else if (s.seat_type === 'vip') {
			btn.classList.add('btn-success');
		} else if (s.seat_type === 'premium') {
			btn.classList.add('btn-warning');
			btn.classList.add('text-dark');
		} else {
			btn.classList.add('btn-outline-primary');
		}
		btn.addEventListener('click', () => toggleSeat(btn));
		grid.appendChild(btn);
	});
	container.appendChild(grid);
}

const selected = new Map();

function toggleSeat(btn) {
	const seat = btn.dataset.seat;
	if (selected.has(seat)) {
		selected.delete(seat);
		btn.classList.remove('active');
	} else {
		selected.set(seat, { type: btn.dataset.type });
		btn.classList.add('active');
	}
	updateSummary();
}

function updateSummary() {
	const list = document.getElementById('selectedList');
	list.innerHTML = '';
	let subtotal = 0;
	selected.forEach((info, seat) => {
		const price = basePrice * (typeMultiplier[info.type] || 1);
		subtotal += price;
		const li = document.createElement('li');
		li.className = 'list-group-item d-flex justify-content-between align-items-center';
		li.textContent = seat + ' (' + info.type + ')';
		const span = document.createElement('span');
		span.textContent = '$' + price.toFixed(2);
		li.appendChild(span);
		list.appendChild(li);
	});
	const fees = subtotal * 0.1;
	const total = subtotal + fees;
	document.getElementById('subtotal').textContent = '$' + subtotal.toFixed(2);
	document.getElementById('fees').textContent = '$' + fees.toFixed(2);
	document.getElementById('total').textContent = '$' + total.toFixed(2);
	const btn = document.getElementById('continueBtn');
	if (selected.size > 0) {
		btn.classList.remove('disabled');
		const seats = encodeURIComponent(JSON.stringify(Array.from(selected.keys())));
		btn.href = `/pages/review.php?show_id=${showId}&seats=${seats}`;
	} else {
		btn.classList.add('disabled');
		btn.href = '#';
	}
}

(async function init() {
	const data = await fetchSeats();
	renderSeatMap(data);
})();
</script>

<style>
#seatContainer .btn.active { outline: 2px solid #0d6efd; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

