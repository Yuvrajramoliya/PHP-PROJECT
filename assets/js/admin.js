document.addEventListener('DOMContentLoaded', () => {
	// Activate current sidebar link
	const path = window.location.pathname;
	document.querySelectorAll('.admin-sidebar .nav-link').forEach(a => {
		if (a.getAttribute('href') && path.startsWith(a.getAttribute('href'))) {
			a.classList.add('active');
		}
	});
});

