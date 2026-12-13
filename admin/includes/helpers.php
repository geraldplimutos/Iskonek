<?php
/** Shared presentation helpers. Keep data access outside view templates. */
if (!function_exists('adminEscape')) {
    function adminEscape(mixed $value): string {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
if (!function_exists('adminDate')) {
    function adminDate(?string $value, string $format = 'M d, Y'): string {
        if (!$value) return '—';
        $timestamp = strtotime($value);
        return $timestamp === false ? adminEscape($value) : date($format, $timestamp);
    }
}
if (!function_exists('adminCode')) {
    function adminCode(string $prefix, $id): string {
        return $prefix . '-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
    }
}
if (!function_exists('adminLog')) {
    function adminLog(PDO $pdo, string $activity, string $targetType, int $targetId): void {
        $stmt = $pdo->prepare('INSERT INTO admin_activity_logs (admin_id, activity, target_type, target_id) VALUES (?, ?, ?, ?)');
        $stmt->execute([$_SESSION['user_id'], $activity, $targetType, $targetId]);
    }
}
if (!function_exists('adminStatusHistory')) {
    function adminStatusHistory(PDO $pdo, int $reportId, ?string $oldStatus, string $newStatus, ?string $remarks = null): void {
        $stmt = $pdo->prepare('INSERT INTO status_history (report_id, changed_by, old_status, new_status, remarks) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$reportId, $_SESSION['user_id'], $oldStatus, $newStatus, $remarks]);
    }
}
if (!function_exists('adminNotify')) {
    function adminNotify(PDO $pdo, int $reportId, string $message): void {
        $stmt = $pdo->prepare('INSERT INTO notifications (user_id, report_id, message) SELECT user_id, report_id, ? FROM reports WHERE report_id = ?');
        $stmt->execute([$message, $reportId]);
    }
}
if (!function_exists('adminNormalizeReportStatus')) {
    function adminNormalizeReportStatus(?string $status): string {
        return match ($status) {
            'Open', 'Active' => 'Active',
            'In Custody' => 'In Custody',
            'Completed', 'Resolved' => 'Resolved',
            'Archived' => 'Archived',
            default => (string)($status ?? '—')
        };
    }
}
if (!function_exists('adminStatusLabel')) {
    function adminStatusLabel(?string $status): string {
        $normalized = adminNormalizeReportStatus($status);
        return $normalized === 'In Custody' ? 'At FaMO' : $normalized;
    }
}
if (!function_exists('adminUnreadNotificationCount')) {
    function adminUnreadNotificationCount(PDO $pdo): int {
        static $count = null;
        if ($count === null) {
            $count = (int)$pdo->query('SELECT COUNT(*) FROM notifications WHERE is_read = FALSE')->fetchColumn();
        }
        return $count;
    }
}
if (!function_exists('adminStatusClass')) {
    function adminStatusClass(?string $status): string {
        return match (adminNormalizeReportStatus($status)) {
            'Active' => 'active',
            'In Custody' => 'in-custody',
            'Resolved' => 'resolved',
            'Archived' => 'archived',
            default => ''
        };
    }
}
if (!function_exists('adminParseId')) {
    function adminParseId($value): int {
        return (int) preg_replace('/\D/', '', (string) $value);
    }
}
if (!function_exists('adminArchiveReport')) {
    function adminArchiveReport(PDO $pdo, int $reportId, bool $archive): void {
        $stmt = $pdo->prepare('SELECT status FROM reports WHERE report_id = ?');
        $stmt->execute([$reportId]);
        $oldStatus = $stmt->fetchColumn();
        if ($oldStatus === false) return;

        if ($archive) {
            $newStatus = 'Archived';
            $activity = 'Archived report';
        } else {
            $stmt = $pdo->prepare('SELECT old_status FROM status_history WHERE report_id = ? ORDER BY history_id DESC LIMIT 1');
            $stmt->execute([$reportId]);
            $newStatus = $stmt->fetchColumn() ?: 'Active';
            $activity = 'Restored report';
        }

        if ($newStatus === $oldStatus) return;

        $pdo->prepare('UPDATE reports SET status = ? WHERE report_id = ?')->execute([$newStatus, $reportId]);
        adminStatusHistory($pdo, $reportId, $oldStatus, $newStatus);
        adminNotify($pdo, $reportId, 'Your report status was updated to ' . $newStatus . '.');
        adminLog($pdo, $activity, 'report', $reportId);
    }
}
if (!function_exists('adminFlash')) {
    function adminFlash(): void {
        foreach (['success' => 'alert-success', 'error' => 'alert-danger'] as $key => $class) {
            if (!empty($_SESSION[$key])) {
                echo '<div class="alert ' . $class . ' py-2 small" role="alert">' . adminEscape($_SESSION[$key]) . '</div>';
                unset($_SESSION[$key]);
            }
        }
    }
}

