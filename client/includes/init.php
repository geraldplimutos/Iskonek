<?php
/* Loaded at the top of every client page. */
session_start();

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/lookups.php';
foreach (['helpers', 'repository', 'validators'] as $file) {
    require_once __DIR__ . "/$file.php";
}
