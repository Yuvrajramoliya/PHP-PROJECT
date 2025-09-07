<?php
// Minimal mail helper (can be replaced with PHPMailer)
function send_mail(string $to, string $subject, string $html): bool {
	$headers  = "MIME-Version: 1.0\r\n";
	$headers .= "Content-type: text/html; charset=UTF-8\r\n";
	$headers .= 'From: Movie Booking <no-reply@example.com>' . "\r\n";
	return @mail($to, $subject, $html, $headers);
}
?>

