<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /pages/showtimes.php'); exit; }

$db = db();
$showId = (int)($_POST['show_id'] ?? 0);
$seats = json_decode($_POST['seats'] ?? '[]', true);
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$payment = $_POST['payment'] ?? 'razorpay';

if ($showId <= 0 || !is_array($seats) || count($seats) === 0 || $name === '' || $email === '') {
	header('Location: /pages/showtimes.php');
	exit;
}

try {
	$db->beginTransaction();
	// Lock seats rows for update
	$placeholders = implode(',', array_fill(0, count($seats), '?'));
	$params = $seats;
	array_unshift($params, $showId);
	$sql = "SELECT id, seat_number, is_booked FROM seats WHERE show_id = ? AND seat_number IN ($placeholders) FOR UPDATE";
	$stmt = $db->prepare($sql);
	$stmt->execute($params);
	$rows = $stmt->fetchAll();
	if (count($rows) !== count($seats)) { throw new Exception('Some seats not found'); }
	foreach ($rows as $r) { if ((int)$r['is_booked'] === 1) { throw new Exception('Seat already booked'); } }

	// Calculate total using review logic again
	$map = [];
	$types = $db->prepare("SELECT seat_number, seat_type FROM seats WHERE show_id = ? AND seat_number IN ($placeholders)");
	$types->execute($params);
	foreach ($types->fetchAll() as $t) { $map[$t['seat_number']] = $t['seat_type'] ?: 'regular'; }
	$show = $db->prepare('SELECT m.price FROM shows s JOIN movies m ON m.id = s.movie_id WHERE s.id = ?');
	$show->execute([$showId]);
	$base = (float)($show->fetch()['price'] ?? 0);
	$mult = ['regular'=>1,'premium'=>1.25,'vip'=>1.6];
	$subtotal = 0; foreach ($seats as $sn) { $subtotal += $base * ($mult[$map[$sn]] ?? 1); }
	$fees = $subtotal * 0.1; $total = $subtotal + $fees;

	// Create booking
	$userId = $_SESSION['user']['id'] ?? null;
	$ins = $db->prepare('INSERT INTO bookings (user_id, show_id, seats_booked, total_amount, booking_status) VALUES (?, ?, ?, ?, "confirmed")');
	$ins->execute([$userId, $showId, count($seats), $total]);
	$bookingId = (int)$db->lastInsertId();

	// Mark seats booked
	$upd = $db->prepare("UPDATE seats SET is_booked = 1, booking_id = ? WHERE show_id = ? AND seat_number IN ($placeholders)");
	$params2 = array_merge([$bookingId, $showId], $seats);
	$upd->execute($params2);

	// Decrease availability
	$db->prepare('UPDATE shows SET available_seats = available_seats - ? WHERE id = ?')->execute([count($seats), $showId]);

	$db->commit();

	// Send email (placeholder)
	$ticketId = 'T' . str_pad((string)$bookingId, 8, '0', STR_PAD_LEFT);
	$html = '<h2>Booking Confirmed</h2><p>Ticket: ' . htmlspecialchars($ticketId) . '</p><p>Seats: ' . htmlspecialchars(implode(', ', $seats)) . '</p>';
	if ($email !== '') { @send_mail($email, 'Your Booking Confirmation', $html); }

	header('Location: /pages/success.php?booking_id=' . $bookingId);
	exit;
} catch (Throwable $e) {
	if ($db->inTransaction()) { $db->rollBack(); }
	$error = urlencode('Booking failed: ' . (APP_DEBUG ? $e->getMessage() : 'Please try again.'));
	header('Location: /pages/showtimes.php?error=' . $error);
	exit;
}

