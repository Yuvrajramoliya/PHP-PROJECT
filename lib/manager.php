<?php
require_once __DIR__ . '/auth.php';

function require_manager(): void {
	require_role(['admin','super_admin']);
}

function manager_theater_ids(): array {
	if (($_SESSION['user']['role'] ?? '') === 'super_admin') {
		// super admin sees all
		$rows = db()->query('SELECT id FROM theaters')->fetchAll();
		return array_map(fn($r) => (int)$r['id'], $rows);
	}
	$userId = (int)($_SESSION['user']['id'] ?? 0);
	$stmt = db()->prepare('SELECT theater_id FROM theater_managers WHERE user_id = ?');
	$stmt->execute([$userId]);
	return array_map(fn($r) => (int)$r['theater_id'], $stmt->fetchAll());
}

?>

