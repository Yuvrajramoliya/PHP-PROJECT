document.addEventListener('DOMContentLoaded', () => {
	console.log('Movie Booking app initialized');

	// Bootstrap client-side validation
	const forms = document.querySelectorAll('.needs-validation');
	Array.prototype.slice.call(forms).forEach(form => {
		form.addEventListener('submit', function (event) {
			if (!form.checkValidity()) {
				event.preventDefault();
				event.stopPropagation();
			}
			form.classList.add('was-validated');
		}, false);
	});

	// Password strength meter on register page
	const password = document.getElementById('password');
	const strengthBar = document.getElementById('strengthBar');
	if (password && strengthBar) {
		password.addEventListener('input', () => {
			const val = password.value;
			let score = 0;
			if (val.length >= 8) score += 1;
			if (/[A-Z]/.test(val)) score += 1;
			if (/[a-z]/.test(val)) score += 1;
			if (/[0-9]/.test(val)) score += 1;
			if (/[^A-Za-z0-9]/.test(val)) score += 1;
			const percent = Math.min(100, score * 20);
			strengthBar.style.width = percent + '%';
			strengthBar.className = 'progress-bar';
			if (percent < 40) {
				strengthBar.classList.add('bg-danger');
			} else if (percent < 80) {
				strengthBar.classList.add('bg-warning');
			} else {
				strengthBar.classList.add('bg-success');
			}
		});
	}
});

