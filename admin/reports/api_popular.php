<?php
require_once __DIR__ . '/../../lib/auth.php';
require_role(['super_admin']);

$db = db();
$stmt = $db->query("SELECT m.title, COUNT(b.id) as bookings
                    FROM bookings b
                    JOIN shows s ON s.id = b.show_id
                    JOIN movies m ON m.id = s.movie_id
                    WHERE b.booking_status = 'confirmed'
                    GROUP BY m.id, m.title
                    ORDER BY bookings DESC
                    LIMIT 10");
$rows = $stmt->fetchAll();
$labels = array_column($rows, 'title');
$data = array_map('intval', array_column($rows, 'bookings'));

header('Content-Type: application/json');
echo json_encode(['labels' => $labels, 'data' => $data]);

