<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$showId = (int)($_GET['show_id'] ?? 0);
if ($showId <= 0) { echo json_encode(['error' => 'invalid']); exit; }

$db = db();
$meta = $db->prepare('SELECT t.seats_per_row FROM shows s JOIN theaters t ON t.id = s.theater_id WHERE s.id = ?');
$meta->execute([$showId]);
$meta = $meta->fetch();
if (!$meta) { echo json_encode(['error' => 'not_found']); exit; }

$stmt = $db->prepare('SELECT seat_number, row_number, is_booked, seat_type FROM seats WHERE show_id = ? ORDER BY row_number, seat_number');
$stmt->execute([$showId]);
$seats = $stmt->fetchAll();

echo json_encode(['seatsPerRow' => (int)$meta['seats_per_row'], 'seats' => $seats]);

