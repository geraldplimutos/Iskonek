<?php
// Single sign-in entry point for Students and Admins.
$next = isset($_GET['next']) ? '?next=' . rawurlencode((string)$_GET['next']) : '';
header('Location: client/login.php' . $next);
exit;
