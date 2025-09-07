<?php
require_once __DIR__ . '/../../lib/auth.php';
require_role(['super_admin']);

$db = db();
$stmt = $db->query("SELECT DATE(created_at) as d, ROUND(SUM(total_amount),2) as amt
                    FROM bookings
                    WHERE booking_status = 'confirmed' AND created_at >= (CURDATE() - INTERVAL 6 DAY)
                    GROUP BY DATE(created_at)
                    ORDER BY d ASC");
$rows = $stmt->fetchAll();

$labels = [];
$data = [];
$dates = [];
for ($i = 6; $i >= 0; $i--) { $dates[] = date('Y-m-d', strtotime("-{$i} day")); }
$map = [];
foreach ($rows as $r) { $map[$r['d']] = (float)$r['amt']; }
foreach ($dates as $d) { $labels[] = $d; $data[] = $map[$d] ?? 0; }

header('Content-Type: application/json');
echo json_encode(['labels' => $labels, 'data' => $data]);

