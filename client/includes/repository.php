<?php
/*
 * DATA LAYER. TEMPORARY: reads and writes sample data kept in the PHP session so every page works without a database.
 * When MySQL is ready, rewrite ONLY the function bodies in this file (keep the names and the returned array shapes).
 */

function &demoStore(): array
{
    $_SESSION['demo'] ??= require __DIR__ . '/sample-data.php';
    return $_SESSION['demo'];
}

// ---------- Users ----------
function findUser(string $field, string $value): ?array
{
    foreach (demoStore()['users'] as $user) {
        if (strcasecmp((string) $user[$field], $value) === 0) return $user;
    }
    return null;
}

function createUser(array $in): array
{
    $db = &demoStore();
    $user = [
        'id' => count($db['users']) + 1,
        'student_number' => strtoupper($in['student_number']),
        'first_name' => $in['first_name'], 'last_name' => $in['last_name'],
        'email' => $in['email'], 'contact' => $in['contact'],
        'program' => $in['program'], 'section' => $in['section'],
        'role' => 'Student', 'password_hash' => password_hash($in['password'], PASSWORD_DEFAULT),
    ];
    $db['users'][] = $user;
    return $user;
}

// ---------- Reports (each report already includes its reporter, like an SQL JOIN) ----------
function getReports(): array
{
    $reports = array_map(function (array $r) {
        $u = findUser('id', (string) $r['user_id']);
        return $r + [
            'reporter_name' => $u['first_name'] . ' ' . $u['last_name'],
            'reporter_program' => $u['program'], 'reporter_section' => $u['section'],
            'reporter_email' => $u['email'], 'reporter_contact' => $u['contact'],
        ];
    }, demoStore()['reports']);
    usort($reports, fn($a, $b) => [$b['created_at'], $b['id']] <=> [$a['created_at'], $a['id']]);
    return $reports;
}

function getReport(int $id): ?array
{
    foreach (getReports() as $report) {
        if ($report['id'] === $id) return $report;
    }
    return null;
}

function getBrowsableReports(): array
{
    return array_values(array_filter(getReports(), 'isBrowsable'));
}

function getUserReports(int $userId): array
{
    return array_values(array_filter(getReports(), fn($r) => $r['user_id'] === $userId));
}

function createReport(array $in, ?string $photo, int $userId): int
{
    $db = &demoStore();
    $id = max(array_column($db['reports'], 'id')) + 1;
    $db['reports'][] = [
        'id' => $id, 'user_id' => $userId, 'type' => $in['type'], 'name' => $in['name'],
        'brand' => $in['brand'] ?? '', 'color' => $in['color'], 'category' => $in['category'],
        'description' => $in['description'], 'location' => $in['location'], 'date_occurred' => $in['date'],
        'photo' => $photo, 'status' => 'Open', 'custody' => $in['type'] === 'Found' ? 'with_finder' : null,
        'resolved_at' => null, 'show_email' => !empty($in['show_email']), 'show_contact' => !empty($in['show_contact']),
        'created_at' => date('Y-m-d H:i:s'),
    ];
    addNotification($userId, "Your {$in['type']} report \"{$in['name']}\" was posted.", $id);
    return $id;
}

/** $status is 'Open' or 'Completed'. Completed stamps resolved_at, which starts the 24-hour Browse timer. */
function setReportStatus(int $id, string $status): void
{
    $db = &demoStore();
    foreach ($db['reports'] as &$r) {
        if ($r['id'] !== $id) continue;
        $r['status'] = $status;
        $r['resolved_at'] = $status === 'Completed' ? date('Y-m-d H:i:s') : null;
        $what = $status === 'Completed' ? 'marked as ' . strtolower(STATUS_LABELS[$r['type']]['Completed']) : 'reopened';
        addNotification($r['user_id'], "Your {$r['type']} report \"{$r['name']}\" was $what.", $id);
        break;
    }
}

// ---------- Notifications ----------
function addNotification(int $userId, string $message, ?int $reportId = null): void
{
    $db = &demoStore();
    $db['notifications'][] = ['id' => count($db['notifications']) + 1, 'user_id' => $userId, 'report_id' => $reportId,
        'message' => $message, 'is_read' => false, 'created_at' => date('Y-m-d H:i:s')];
}

function getNotifications(int $userId): array
{
    $mine = array_values(array_filter(demoStore()['notifications'], fn($n) => $n['user_id'] === $userId));
    usort($mine, fn($a, $b) => [$b['created_at'], $b['id']] <=> [$a['created_at'], $a['id']]);
    return $mine;
}

function countUnread(int $userId): int
{
    return count(array_filter(getNotifications($userId), fn($n) => !$n['is_read']));
}

function markNotificationsRead(int $userId): void
{
    $db = &demoStore();
    foreach ($db['notifications'] as &$n) {
        if ($n['user_id'] === $userId) $n['is_read'] = true;
    }
}
