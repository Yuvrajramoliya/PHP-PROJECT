<?php
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['user'])) { header('Location: /pages/login.php'); exit; }
$uid = (int)$_SESSION['user']['id'];
$bookingId = (int)($_POST['booking_id'] ?? 0);
if ($bookingId <= 0) { header('Location: /pages/history.php'); exit; }

$db = db();
try {
	$db->beginTransaction();
	// Verify ownership and status
	$bk = $db->prepare('SELECT id, show_id, booking_status FROM bookings WHERE id = ? AND user_id = ? FOR UPDATE');
	$bk->execute([$bookingId, $uid]);
	$booking = $bk->fetch();
	if (!$booking || $booking['booking_status'] !== 'confirmed') { throw new Exception('Invalid booking'); }

	// Release seats
	$db->prepare('UPDATE seats SET is_booked = 0, booking_id = NULL WHERE booking_id = ?')->execute([$bookingId]);
	$db->prepare('UPDATE shows SET available_seats = available_seats + (SELECT COUNT(*) FROM seats WHERE booking_id = ? ) WHERE id = ?')->execute([$bookingId, $booking['show_id']]);

	// Update status
	$db->prepare("UPDATE bookings SET booking_status = 'cancelled' WHERE id = ?")->execute([$bookingId]);

	$db->commit();
} catch (Throwable $e) {
	if ($db->inTransaction()) { $db->rollBack(); }
}

header('Location: /pages/history.php');
exit;

