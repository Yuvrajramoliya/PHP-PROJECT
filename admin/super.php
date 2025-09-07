<?php
<?php
require_once __DIR__ . '/../lib/auth.php';
require_role(['super_admin']);
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

// Fetch dashboard stats
$db = db();
$totalUsers = (int) $db->query('SELECT COUNT(*) AS c FROM users')->fetch()['c'];
$totalMovies = (int) $db->query('SELECT COUNT(*) AS c FROM movies')->fetch()['c'];
$totalBookings = (int) $db->query('SELECT COUNT(*) AS c FROM bookings')->fetch()['c'];
$totalRevenue = (float) ($db->query('SELECT COALESCE(SUM(total_amount),0) AS s FROM bookings WHERE booking_status = "confirmed"')->fetch()['s'] ?? 0);
?>

<main class="admin-content col-12 col-md-9 col-lg-10 py-4">
	<div class="container-fluid">
		<h1 class="h4 mb-4">Super Admin Dashboard</h1>
		<div class="row g-3 mb-4">
			<div class="col-12 col-md-6 col-lg-3">
				<div class="admin-card stat">
					<div class="icon bg-primary text-white"><i class="bi bi-people"></i></div>
					<div>
						<div class="label text-muted">Total Users</div>
						<div class="value"><?php echo number_format($totalUsers); ?></div>
					</div>
				</div>
			</div>
			<div class="col-12 col-md-6 col-lg-3">
				<div class="admin-card stat">
					<div class="icon bg-success text-white"><i class="bi bi-film"></i></div>
					<div>
						<div class="label text-muted">Movies</div>
						<div class="value"><?php echo number_format($totalMovies); ?></div>
					</div>
				</div>
			</div>
			<div class="col-12 col-md-6 col-lg-3">
				<div class="admin-card stat">
					<div class="icon bg-warning text-dark"><i class="bi bi-ticket-detailed"></i></div>
					<div>
						<div class="label text-muted">Bookings</div>
						<div class="value"><?php echo number_format($totalBookings); ?></div>
					</div>
				</div>
			</div>
			<div class="col-12 col-md-6 col-lg-3">
				<div class="admin-card stat">
					<div class="icon bg-danger text-white"><i class="bi bi-currency-dollar"></i></div>
					<div>
						<div class="label text-muted">Revenue</div>
						<div class="value">$<?php echo number_format($totalRevenue, 2); ?></div>
					</div>
				</div>
			</div>
		</div>

		<div class="row g-3">
			<div class="col-12 col-lg-8">
				<div class="admin-card">
					<h5 class="mb-3">Revenue (Last 7 days)</h5>
					<canvas id="revenueChart" height="120"></canvas>
				</div>
			</div>
			<div class="col-12 col-lg-4">
				<div class="admin-card">
					<h5 class="mb-3">Popular Movies</h5>
					<canvas id="popularMoviesChart" height="120"></canvas>
				</div>
			</div>
		</div>
	</div>
</main>

<script>
document.addEventListener('DOMContentLoaded', async () => {
	const revenueCtx = document.getElementById('revenueChart').getContext('2d');
	const popularCtx = document.getElementById('popularMoviesChart').getContext('2d');

	// Fetch data via lightweight endpoints
	const [revRes, popRes] = await Promise.all([
		fetch('/admin/reports/api_revenue.php').then(r => r.json()).catch(() => ({ labels: [], data: [] })),
		fetch('/admin/reports/api_popular.php').then(r => r.json()).catch(() => ({ labels: [], data: [] })),
	]);

	new Chart(revenueCtx, {
		type: 'line',
		data: { labels: revRes.labels || [], datasets: [{ label: 'Revenue', data: revRes.data || [], borderColor: '#0d6efd', fill: false }] },
		options: { responsive: true, maintainAspectRatio: false }
	});

	new Chart(popularCtx, {
		type: 'bar',
		data: { labels: popRes.labels || [], datasets: [{ label: 'Bookings', data: popRes.data || [], backgroundColor: '#20c997' }] },
		options: { responsive: true, maintainAspectRatio: false }
	});
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

