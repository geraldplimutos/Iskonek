<?php
require __DIR__ . '/includes/init.php';
// Only the login is cleared; the demo data stays in the session so newly registered accounts still work.
unset($_SESSION['user_id']);
session_regenerate_id(true);
setFlash('success', 'You have been logged out.');
redirect('login.php');
