<?php

$host = getenv('ISKONEK_DB_HOST') ?: 'localhost';
$port = getenv('ISKONEK_DB_PORT') ?: '5432';
$dbname = getenv('ISKONEK_DB_NAME') ?: 'iskonek_db';
$username = getenv('ISKONEK_DB_USERNAME') ?: 'iskonek_user';
$password = getenv('ISKONEK_DB_PASSWORD') ?: 'sam1020';

if ($username === '' || $password === '') {
    error_log('ISKONEK database credentials are not configured.');
    http_response_code(503);
    exit('The database is temporarily unavailable. Please try again later.');
}

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET TIME ZONE 'Asia/Manila'");
    date_default_timezone_set('Asia/Manila');
} catch (PDOException $e) {
    error_log('ISKONEK database connection failed: ' . $e->getMessage());
    http_response_code(503);
    exit('The database is temporarily unavailable. Please try again later.');
}
