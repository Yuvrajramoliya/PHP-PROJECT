<?php require_once __DIR__ . '/../config/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Movie Booking</title>
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
	<link rel="stylesheet" href="<?php echo asset('assets/css/style.css'); ?>">
</head>
<body>
	<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
		<div class="container-fluid">
			<a class="navbar-brand" href="/">MovieBooking</a>
			<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
				<span class="navbar-toggler-icon"></span>
			</button>
			<div class="collapse navbar-collapse" id="navbarNav">
				<ul class="navbar-nav me-auto mb-2 mb-lg-0">
					<li class="nav-item"><a class="nav-link" href="/pages/movies.php">Movies</a></li>
					<li class="nav-item"><a class="nav-link" href="/pages/showtimes.php">Showtimes</a></li>
					<li class="nav-item"><a class="nav-link" href="/pages/booking.php">Bookings</a></li>
				</ul>
				<ul class="navbar-nav">
					<?php if (!empty($_SESSION['user'])): ?>
						<li class="nav-item"><a class="nav-link" href="/pages/profile.php">Profile</a></li>
						<li class="nav-item"><a class="nav-link" href="/pages/logout.php">Logout</a></li>
					<?php else: ?>
						<li class="nav-item"><a class="nav-link" href="/pages/login.php">Login</a></li>
						<li class="nav-item"><a class="nav-link" href="/pages/register.php">Register</a></li>
					<?php endif; ?>
				</ul>
			</div>
		</div>
	</nav>
	<div class="container-fluid mt-3">
		<div class="row">

