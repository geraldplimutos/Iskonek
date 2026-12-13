<?php
declare(strict_types=1);

// Keep one registration flow for the public site so every signup uses email OTP verification.
header('Location: ../signup.php');
exit;
