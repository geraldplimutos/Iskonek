<?php
/** PostgreSQL repository shared by client and admin. All values use prepared statements. */
require_once __DIR__ . '/../../config/db.php';

function db(): PDO { global $pdo; return $pdo; }
function findUser(string $field, string $value): ?array {
    $allowed = ['id'=>'user_id','student_number'=>'student_number','email'=>'institutional_email'];
    if (!isset($allowed[$field])) return null;
    // user_id is an INTEGER in PostgreSQL, so it must never be passed to LOWER().
    // Keep the identifier comparison numeric and use case-insensitive matching only
    // for text identifiers such as student numbers and institutional email addresses.
    if ($field === 'id') {
        if (!ctype_digit($value)) return null;
        $where = 'user_id = CAST(? AS INTEGER)';
    } else {
        $where = 'LOWER('.$allowed[$field].'::text) = LOWER(?)';
    }

    $sql = 'SELECT user_id AS id, student_number, first_name, last_name, full_name, institutional_email AS email, contact, program, section, role, password_hash, account_status FROM users WHERE '.$where.' LIMIT 1';
    $s=db()->prepare($sql);
    $s->execute([$value]);
    $u=$s->fetch();
    if (!$u) return null;
    $u['first_name'] = $u['first_name'] ?: explode(' ', $u['full_name'], 2)[0];
    $u['last_name'] = $u['last_name'] ?: (explode(' ', $u['full_name'], 2)[1] ?? '');
    return $u;
}
function createUser(array $in): array {
    $first=trim($in['first_name']); $last=trim($in['last_name']);
    $s=db()->prepare("INSERT INTO users (full_name,institutional_email,password_hash,role,account_status,student_number,first_name,last_name,contact,program,section) VALUES (?,?,?,?,?,?,?,?,?,?,?) RETURNING user_id");
    $s->execute([$first.' '.$last,$in['email'],$in['password_hash'],'Student','Active',strtoupper($in['student_number']),$first,$last,$in['contact'],$in['program'],$in['section']]);
    return findUser('id',(string)$s->fetchColumn());
}
function setPassword(int $userId, string $password): void {
    db()->prepare('UPDATE users SET password_hash=? WHERE user_id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
}
function reportSelect(): string
{
    return "
        SELECT
            r.report_id AS id,
            r.user_id,
            r.report_type AS type,
            r.item_name AS name,
            COALESCE(r.brand, '') AS brand,
            COALESCE(r.item_color, '') AS color,
            c.category_name AS category,
            r.description,
            r.location,
            r.date_occurred,
            r.photo_path AS photo,
            CASE WHEN r.status IN ('Completed', 'Resolved', 'Archived') THEN 'Completed' ELSE 'Open' END AS status,
            CASE WHEN r.status = 'Archived' THEN 1 ELSE 0 END AS is_archived,
            CASE
                WHEN r.report_type = 'Found' AND (
                    ic.is_currently_held = TRUE
                    OR r.status = 'In Custody'
                    OR (
                        u.role = 'Admin'
                        AND r.status NOT IN ('Completed', 'Resolved', 'Archived')
                    )
                ) THEN 'at_famo'
                ELSE 'with_finder'
            END AS custody,
            CASE WHEN r.status IN ('Completed', 'Resolved', 'Archived') THEN r.updated_at ELSE NULL END AS resolved_at,
            CASE WHEN u.role = 'Admin' THEN FALSE ELSE r.show_email END AS show_email,
            CASE WHEN u.role = 'Admin' THEN FALSE ELSE r.show_contact END AS show_contact,
            r.created_at,
            CASE WHEN u.role = 'Admin' THEN 'FaMO' ELSE u.full_name END AS reporter_name,
            COALESCE(u.program, '') AS reporter_program,
            COALESCE(u.section, '') AS reporter_section,
            CASE WHEN u.role = 'Admin' THEN '' ELSE u.institutional_email END AS reporter_email,
            CASE WHEN u.role = 'Admin' THEN '' ELSE COALESCE(u.contact, '') END AS reporter_contact
        FROM reports r
        JOIN users u ON u.user_id = r.user_id
        JOIN categories c ON c.category_id = r.category_id
        LEFT JOIN item_custody ic
            ON ic.report_id = r.report_id
            AND ic.is_currently_held = TRUE
    ";
}
function getReports(): array { return db()->query(reportSelect()." ORDER BY r.created_at DESC,r.report_id DESC")->fetchAll(); }
function getReport(int $id): ?array { $s=db()->prepare(reportSelect()." WHERE r.report_id=?");$s->execute([$id]);return $s->fetch() ?: null; }
function getBrowsableReports(): array
{
    return array_values(array_filter(
        getReports(),
        fn($report) => empty($report['is_archived'])
            && (
                $report['status'] === 'Open'
                || $report['status'] === 'Completed'
                    && $report['resolved_at']
                    && strtotime($report['resolved_at']) >= time() - RESOLVED_VISIBLE_HOURS * 3600
            )
    ));
}
function getUserReports(int $userId): array { $s=db()->prepare(reportSelect()." WHERE r.user_id=? AND COALESCE(u.role, '') <> 'Admin' ORDER BY r.created_at DESC");$s->execute([$userId]);return $s->fetchAll(); }
function createReport(array $in, ?string $photo, int $userId, bool $adminCreated = false): int {
    $db = db();
    $db->beginTransaction();
    try {
        $map=['Electronics'=>'Electronics & Gadgets','Identification'=>'IDs & Cards','Bags'=>'Bags & Wallets','Personal Belongings'=>'Personal Items','School Supplies'=>'Documents & Books','Accessories'=>'Personal Items'];
        $cat=$map[$in['category']] ?? $in['category'];
        $category=$db->prepare('SELECT category_id FROM categories WHERE LOWER(category_name)=LOWER(?) LIMIT 1');
        $category->execute([$cat]);
        $categoryId=$category->fetchColumn();
        if (!$categoryId) {
            $category=$db->prepare('INSERT INTO categories(category_name,description) VALUES (?,?) RETURNING category_id');
            $category->execute([$cat,'Client-submitted category']);
            $categoryId=$category->fetchColumn();
        }

        $status = $adminCreated && $in['type'] === 'Found' ? 'In Custody' : 'Active';
        $insert = $db->prepare("
            INSERT INTO reports (
                user_id, category_id, report_type, item_name, description,
                date_occurred, location, photo_path, status, brand, item_color,
                show_email, show_contact
            )
            VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                (CAST(? AS INTEGER) = 1),
                (CAST(? AS INTEGER) = 1)
            )
            RETURNING report_id
        ");
        $insert->execute([
            $userId,
            $categoryId,
            $in['type'],
            $in['name'],
            trim(($in['brand'] ?? '') . ' ' . ($in['color'] ?? '') . ' ' . $in['description']),
            $in['date'],
            $in['location'],
            $photo,
            $status,
            $in['brand'] ?? null,
            $in['color'] ?? null,
            $adminCreated ? 0 : (int) !empty($in['show_email']),
            $adminCreated ? 0 : (int) !empty($in['show_contact'])
        ]);
        $id = (int)$insert->fetchColumn();

        if ($adminCreated && $in['type'] === 'Found') {
            $custody = $db->prepare('INSERT INTO item_custody (report_id, received_by) VALUES (?, ?)');
            $custody->execute([$id, $userId]);
            $history = $db->prepare('INSERT INTO status_history (report_id, changed_by, old_status, new_status, remarks) VALUES (?, ?, ?, ?, ?)');
            $history->execute([$id, $userId, 'Active', 'In Custody', 'Item posted by FaMO and received into custody']);
        } elseif (!$adminCreated) {
            addNotification($userId,"Your {$in['type']} report \"{$in['name']}\" was posted.",$id);
            notifyAdmins("New {$in['type']} report: {$in['name']}.", $id);
        }

        $db->commit();
        return $id;
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}
function setReportStatus(int $id,string $status,int $changedBy): void {
    $db = db();
    $dbStatus = $status === 'Completed' ? 'Resolved' : 'Active';
    $db->beginTransaction();
    try {
        $lookup = $db->prepare('SELECT status, user_id, item_name, report_type FROM reports WHERE report_id = ? FOR UPDATE');
        $lookup->execute([$id]);
        $report = $lookup->fetch();
        if (!$report) {
            $db->commit();
            return;
        }

        $update = $db->prepare('UPDATE reports SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE report_id = ?');
        $update->execute([$dbStatus, $id]);

        $remarks = $status === 'Completed'
            ? 'Report owner marked this report as completed.'
            : 'Report owner reopened this report.';
        $history = $db->prepare('INSERT INTO status_history (report_id, changed_by, old_status, new_status, remarks) VALUES (?, ?, ?, ?, ?)');
        $history->execute([$id, $changedBy, $report['status'], $dbStatus, $remarks]);

        addNotification((int)$report['user_id'], "Your {$report['report_type']} report \"{$report['item_name']}\" was updated to $status.", $id);
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
}
function addNotification(int $userId,string $message,?int $reportId=null): void { $s=db()->prepare('INSERT INTO notifications(user_id,report_id,message) VALUES(?,?,?)');$s->execute([$userId,$reportId,$message]); }
/** Tells every active admin about something that needs FaMO's attention. */
function notifyAdmins(string $message, int $reportId): void { $s=db()->prepare("INSERT INTO notifications(user_id,report_id,message) SELECT user_id,?,? FROM users WHERE role='Admin' AND account_status='Active'");$s->execute([$reportId,$message]); }
function getNotifications(int $userId): array { $s=db()->prepare('SELECT notification_id AS id,user_id,report_id,message,is_read,created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC,notification_id DESC');$s->execute([$userId]);return $s->fetchAll(); }
function countUnread(int $userId): int { $s=db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=FALSE');$s->execute([$userId]);return (int)$s->fetchColumn(); }
function markNotificationRead(int $userId,int $id): ?int { $s=db()->prepare('UPDATE notifications SET is_read=TRUE WHERE notification_id=? AND user_id=? RETURNING report_id');$s->execute([$id,$userId]);return ($reportId=$s->fetchColumn()) ? (int)$reportId : null; }
function markNotificationsRead(int $userId): void { $s=db()->prepare('UPDATE notifications SET is_read=TRUE WHERE user_id=?');$s->execute([$userId]); }
