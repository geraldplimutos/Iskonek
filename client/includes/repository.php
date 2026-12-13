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
    $s->execute([$first.' '.$last,$in['email'],password_hash($in['password'],PASSWORD_DEFAULT),'Student','Active',strtoupper($in['student_number']),$first,$last,$in['contact'],$in['program'],$in['section']]);
    return findUser('id',(string)$s->fetchColumn());
}
function reportSelect(): string { return "SELECT r.report_id AS id,r.user_id,r.report_type AS type,r.item_name AS name,COALESCE(r.brand,'') AS brand,COALESCE(r.item_color,'') AS color,c.category_name AS category,r.description,r.location,r.date_occurred,r.photo_path AS photo,CASE WHEN r.status IN ('Completed','Resolved','Archived') THEN 'Completed' ELSE 'Open' END AS status,CASE WHEN r.status = 'Archived' THEN 1 ELSE 0 END AS is_archived,CASE WHEN ic.is_currently_held = TRUE THEN 'at_famo' ELSE 'with_finder' END AS custody,CASE WHEN r.status IN ('Completed','Resolved','Archived') THEN r.updated_at ELSE NULL END AS resolved_at,r.show_email,r.show_contact,r.created_at,u.full_name AS reporter_name,u.program AS reporter_program,u.section AS reporter_section,u.institutional_email AS reporter_email,u.contact AS reporter_contact FROM reports r JOIN users u ON u.user_id=r.user_id JOIN categories c ON c.category_id=r.category_id LEFT JOIN item_custody ic ON ic.report_id=r.report_id"; }
function getReports(): array { return db()->query(reportSelect()." WHERE COALESCE(u.role, '') <> 'Admin' ORDER BY r.created_at DESC,r.report_id DESC")->fetchAll(); }
function getReport(int $id): ?array { $s=db()->prepare(reportSelect()." WHERE r.report_id=? AND COALESCE(u.role, '') <> 'Admin'");$s->execute([$id]);return $s->fetch() ?: null; }
function getBrowsableReports(): array { return array_values(array_filter(getReports(),fn($r)=>empty($r['is_archived']) && ($r['status']==='Open' || ($r['status']==='Completed' && $r['resolved_at'] && strtotime($r['resolved_at'])>=time()-RESOLVED_VISIBLE_HOURS*3600)))); }
function getUserReports(int $userId): array { $s=db()->prepare(reportSelect()." WHERE r.user_id=? AND COALESCE(u.role, '') <> 'Admin' ORDER BY r.created_at DESC");$s->execute([$userId]);return $s->fetchAll(); }
function createReport(array $in, ?string $photo, int $userId): int {
    $map=['Electronics'=>'Electronics & Gadgets','Identification'=>'IDs & Cards','Bags'=>'Bags & Wallets','Personal Belongings'=>'Personal Items','School Supplies'=>'Documents & Books','Accessories'=>'Personal Items'];
    $cat=$map[$in['category']] ?? $in['category']; $s=db()->prepare('SELECT category_id FROM categories WHERE LOWER(category_name)=LOWER(?) LIMIT 1');$s->execute([$cat]);$categoryId=$s->fetchColumn();
    if (!$categoryId) { $s=db()->prepare('INSERT INTO categories(category_name,description) VALUES (?,?) RETURNING category_id');$s->execute([$cat,'Client-submitted category']);$categoryId=$s->fetchColumn(); }
    // PDO_PGSQL can serialize PHP false as an empty string. Convert checkbox
    // values to 0/1 and cast them explicitly so PostgreSQL receives valid booleans.
    $s = db()->prepare("
        INSERT INTO reports (
            user_id, category_id, report_type, item_name, description,
            date_occurred, location, photo_path, status, brand, item_color,
            show_email, show_contact
        )
        VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, 'Open', ?, ?,
            (CAST(? AS INTEGER) = 1),
            (CAST(? AS INTEGER) = 1)
        )
        RETURNING report_id
    ");
    $s->execute([
        $userId,
        $categoryId,
        $in['type'],
        $in['name'],
        trim(($in['brand'] ?? '') . ' ' . ($in['color'] ?? '') . ' ' . $in['description']),
        $in['date'],
        $in['location'],
        $photo,
        $in['brand'] ?? null,
        $in['color'] ?? null,
        (int) !empty($in['show_email']),
        (int) !empty($in['show_contact'])
    ]);
    $id=(int)$s->fetchColumn(); addNotification($userId,"Your {$in['type']} report \"{$in['name']}\" was posted.",$id); return $id;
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
function getNotifications(int $userId): array { $s=db()->prepare('SELECT notification_id AS id,user_id,report_id,message,is_read,created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC,notification_id DESC');$s->execute([$userId]);return $s->fetchAll(); }
function countUnread(int $userId): int { $s=db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=FALSE');$s->execute([$userId]);return (int)$s->fetchColumn(); }
function markNotificationsRead(int $userId): void { $s=db()->prepare('UPDATE notifications SET is_read=TRUE WHERE user_id=?');$s->execute([$userId]); }
