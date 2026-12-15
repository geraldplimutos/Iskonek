<?php
/*
 * Database connection (Requirement 5).
 * 1. Everyone first connects with the pre-login account (ISKONEK_DB_USERNAME / ISKONEK_DB_PASSWORD).
 *    That account can only browse, look up accounts for login, register, verify and reset passwords.
 * 2. If a session is signed in, the user's role is read from PostgreSQL (never from the session) and the
 *    request reconnects with that role's own login: Student -> iskonek_student_login,
 *    Admin (FaMO) -> iskonek_famo_login. Their privileges come from sqlcopy/05_roles_permissions.sql.
 * No persistent connections are used, so a role never carries over to another request.
 */
$host = getenv('ISKONEK_DB_HOST') ?: 'localhost';
$connectTimeout = getenv('ISKONEK_DB_CONNECT_TIMEOUT') ?: '3';
$port = getenv('ISKONEK_DB_PORT') ?: '5432';
$dbname = getenv('ISKONEK_DB_NAME') ?: 'iskonek_db';
$username = getenv('ISKONEK_DB_USERNAME') ?: 'iskonek_user';
$password = getenv('ISKONEK_DB_PASSWORD') ?: '';   // required: no default password is stored in the code

if ($username === '' || $password === '') {
    error_log('ISKONEK database credentials are not configured.');
    http_response_code(503);
    exit('The database is temporarily unavailable. Please try again later.');
}

function iskonekConnect(string $host, string $port, string $dbname, string $user, string $pass, string $connectTimeout = '3'): PDO
{
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$dbname;target_session_attrs=read-write;connect_timeout=$connectTimeout", $user, $pass, [PDO::ATTR_PERSISTENT => false]);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET TIME ZONE 'Asia/Manila'");
    return $pdo;
}

try {
    $pdo = iskonekConnect($host, $port, $dbname, $username, $password, $connectTimeout);
    date_default_timezone_set('Asia/Manila');

    $sessionUserId = session_status() === PHP_SESSION_ACTIVE ? filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT) : false;
    if ($sessionUserId && !defined('ISKONEK_DB_GUEST_ONLY')) {
        $stmt = $pdo->prepare('SELECT role FROM users WHERE user_id = ? AND account_status = ?');
        $stmt->execute([$sessionUserId, 'Active']);
        $dbRole = $stmt->fetchColumn();

        $roleLogins = [
            'Student' => ['ISKONEK_DB_STUDENT_USERNAME', 'iskonek_student_login', 'ISKONEK_DB_STUDENT_PASSWORD'],
            'Admin'   => ['ISKONEK_DB_FAMO_USERNAME', 'iskonek_famo_login', 'ISKONEK_DB_FAMO_PASSWORD'],
        ];
        if (is_string($dbRole) && isset($roleLogins[$dbRole])) {
            [$userVar, $defaultUser, $passVar] = $roleLogins[$dbRole];
            $roleUser = getenv($userVar) ?: $defaultUser;
            $rolePass = getenv($passVar);
            if ($rolePass === false || $rolePass === '') {
                error_log("ISKONEK: $passVar is not configured.");
                http_response_code(503);
                exit('The database is temporarily unavailable. Please try again later.');
            }
            $pdo = iskonekConnect($host, $port, $dbname, $roleUser, $rolePass, $connectTimeout);
        }
    }
} catch (PDOException $e) {
    error_log('ISKONEK database connection failed: ' . $e->getMessage());
    http_response_code(503);
    exit('The database is temporarily unavailable. Please try again later.');
}
