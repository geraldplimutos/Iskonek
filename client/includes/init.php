<?php
/* Loaded at the top of every client page. */
require_once __DIR__ . '/../../config/security.php';
startAppSession();

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/lookups.php';
require_once __DIR__ . '/../../config/mail.php';
foreach (['helpers', 'repository', 'validators'] as $file) {
    require_once __DIR__ . "/$file.php";
}
