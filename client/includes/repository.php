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
function reportSelect(string $from = 'reports r'): string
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
            CASE WHEN r.status IN ('Completed', 'Resolved', 'Claimed', 'Archived') THEN 'Completed' ELSE 'Open' END AS status,
            CASE WHEN r.status = 'Archived' THEN 1 ELSE 0 END AS is_archived,
            CASE
                WHEN r.report_type = 'Found' AND (
                    ic.is_currently_held = TRUE
                    OR r.status = 'In Custody'
                    OR (
                        u.role = 'Admin'
                        AND r.status NOT IN ('Completed', 'Resolved', 'Claimed', 'Archived')
                    )
                ) THEN 'at_famo'
                ELSE 'with_finder'
            END AS custody,
            CASE WHEN r.status IN ('Completed', 'Resolved', 'Claimed', 'Archived') THEN r.updated_at ELSE NULL END AS resolved_at,
            CASE WHEN u.role = 'Admin' THEN FALSE ELSE r.show_email END AS show_email,
            CASE WHEN u.role = 'Admin' THEN FALSE ELSE r.show_contact END AS show_contact,
            r.created_at,
            CASE WHEN u.role = 'Admin' THEN 'FaMO' ELSE u.full_name END AS reporter_name,
            COALESCE(u.program, '') AS reporter_program,
            COALESCE(u.section, '') AS reporter_section,
            CASE WHEN u.role = 'Admin' THEN '' ELSE u.institutional_email END AS reporter_email,
            CASE WHEN u.role = 'Admin' THEN '' ELSE COALESCE(u.contact, '') END AS reporter_contact
        FROM {$from}
        JOIN users u ON u.user_id = r.user_id
        JOIN categories c ON c.category_id = r.category_id
        LEFT JOIN item_custody ic
            ON ic.report_id = r.report_id
            AND ic.is_currently_held = TRUE
    ";
}
/* ---------- Pagination and filtering (all work is done by PostgreSQL) ---------- */
const REPORTS_PER_PAGE = 20;
const REPORT_SORTS = [
    'newest' => 'r.created_at DESC, r.report_id DESC',
    'oldest' => 'r.created_at ASC, r.report_id ASC',
    'az'     => 'r.item_name ASC, r.report_id DESC',
];

/** Page maths shared by every paginated list. $total is the number of matching rows. */
function paginate(int $total, int $page, int $perPage = REPORTS_PER_PAGE): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return ['total' => $total, 'page' => $page, 'pages' => $pages, 'perPage' => $perPage, 'offset' => ($page - 1) * $perPage];
}

/** Student-facing category names (config/lookups.php) mapped to the names stored in the categories table. */
function reportCategoryName(string $name): string
{
    $map = ['Electronics' => 'Electronics & Gadgets', 'Identification' => 'IDs & Cards', 'Bags' => 'Bags & Wallets',
            'Personal Belongings' => 'Personal Items', 'School Supplies' => 'Documents & Books', 'Accessories' => 'Personal Items'];
    return $map[$name] ?? $name;
}

/** First $max characters of $text (works with or without the mbstring extension). */
function clipText(string $text, int $max): string
{
    return function_exists('mb_substr') ? mb_substr($text, 0, $max) : substr($text, 0, $max);
}

/** Escapes LIKE wildcards so a typed % or _ is searched literally. */
function likeTerm(string $term): string { return '%' . addcslashes($term, '%_\\') . '%'; }

/**
 * WHERE clause for the Browse list: not archived, and either open or resolved within RESOLVED_VISIBLE_HOURS.
 * $f may hold type (Lost|Found), category (student-facing name) and q (search words, all must match).
 * Returns [sql, params]; expects the aliases r (reports) and c (categories).
 */
function browseFilter(array $f): array
{
    $done = "'Completed', 'Resolved', 'Claimed'";
    $where = ["r.status <> 'Archived'", "(r.status NOT IN ($done) OR r.updated_at >= LOCALTIMESTAMP - (CAST(? AS INTEGER) * INTERVAL '1 hour'))"];
    $params = [RESOLVED_VISIBLE_HOURS];
    if (in_array($f['type'] ?? '', ['Lost', 'Found'], true)) { $where[] = 'r.report_type = ?'; $params[] = $f['type']; }
    if (!empty($f['category'])) { $where[] = 'c.category_name = ?'; $params[] = reportCategoryName($f['category']); }
    $terms = preg_split('/\s+/', trim((string) ($f['q'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
    foreach (array_slice($terms, 0, 5) as $term) {
        $where[] = '(r.item_name ILIKE ? OR r.brand ILIKE ? OR r.item_color ILIKE ? OR r.description ILIKE ? OR r.location ILIKE ? OR c.category_name ILIKE ?)';
        array_push($params, ...array_fill(0, 6, likeTerm($term)));
    }
    return [implode(' AND ', $where), $params];
}

/**
 * One page of Browse reports. Returns ['rows', 'total', 'page', 'pages', 'perPage'].
 * Only the rows of the requested page are fetched; the heavy joins run on those rows alone.
 * Pass $countTotal = false when only the first rows are needed (e.g. the home page).
 */
function reportsPage(array $f, int $page = 1, int $perPage = REPORTS_PER_PAGE, bool $countTotal = true): array
{
    [$where, $params] = browseFilter($f);
    $order = REPORT_SORTS[$f['sort'] ?? 'newest'] ?? REPORT_SORTS['newest'];
    $inner = 'FROM reports r JOIN categories c ON c.category_id = r.category_id WHERE ' . $where;

    if ($countTotal) {
        $count = db()->prepare('SELECT COUNT(*) ' . $inner);
        $count->execute($params);
        $pg = paginate((int) $count->fetchColumn(), $page, $perPage);
    } else {
        $pg = ['total' => 0, 'page' => 1, 'pages' => 1, 'perPage' => $perPage, 'offset' => 0];
    }

    $sql = reportSelect("(SELECT r.* $inner ORDER BY $order LIMIT ? OFFSET ?) r") . " ORDER BY $order";
    $s = db()->prepare($sql);
    $s->execute(array_merge($params, [$pg['perPage'], $pg['offset']]));
    $pg['rows'] = $s->fetchAll();
    if (!$countTotal) $pg['total'] = count($pg['rows']);
    return $pg;
}

/** Newest reports, capped. Kept for compatibility; it never returns more than $limit rows. */
function getReports(int $limit = 500): array
{
    $s = db()->prepare(reportSelect() . ' ORDER BY r.created_at DESC, r.report_id DESC LIMIT ?');
    $s->execute([max(1, $limit)]);
    return $s->fetchAll();
}
function getReport(int $id): ?array { $s=db()->prepare(reportSelect()." WHERE r.report_id=?");$s->execute([$id]);return $s->fetch() ?: null; }
/** The first $limit Browse reports, newest first (filtering happens in PostgreSQL). */
function getBrowsableReports(int $limit = REPORTS_PER_PAGE): array { return reportsPage([], 1, $limit, false)['rows']; }
function countUserReports(int $userId): int { $s=db()->prepare("SELECT COUNT(*) FROM reports r JOIN users u ON u.user_id=r.user_id WHERE r.user_id=? AND COALESCE(u.role, '') <> 'Admin'");$s->execute([$userId]);return (int)$s->fetchColumn(); }
function getUserReports(int $userId, int $limit = REPORTS_PER_PAGE, int $offset = 0): array { $s=db()->prepare(reportSelect()." WHERE r.user_id=? AND COALESCE(u.role, '') <> 'Admin' ORDER BY r.created_at DESC, r.report_id DESC LIMIT ? OFFSET ?");$s->execute([$userId, max(1,$limit), max(0,$offset)]);return $s->fetchAll(); }
function createReport(array $in, ?string $photo, int $userId, bool $adminCreated = false): int {
    $db = db();
    $db->beginTransaction();
    try {
        $cat=reportCategoryName($in['category']);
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
function countNotifications(int $userId): int { $s=db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=?');$s->execute([$userId]);return (int)$s->fetchColumn(); }
function getNotifications(int $userId, int $limit = REPORTS_PER_PAGE, int $offset = 0): array { $s=db()->prepare('SELECT notification_id AS id,user_id,report_id,message,is_read,created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC,notification_id DESC LIMIT ? OFFSET ?');$s->execute([$userId, max(1,$limit), max(0,$offset)]);return $s->fetchAll(); }
function countUnread(int $userId): int { $s=db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=FALSE');$s->execute([$userId]);return (int)$s->fetchColumn(); }
function markNotificationRead(int $userId,int $id): ?int { $s=db()->prepare('UPDATE notifications SET is_read=TRUE WHERE notification_id=? AND user_id=? RETURNING report_id');$s->execute([$id,$userId]);return ($reportId=$s->fetchColumn()) ? (int)$reportId : null; }
function markNotificationsRead(int $userId): void { $s=db()->prepare('UPDATE notifications SET is_read=TRUE WHERE user_id=?');$s->execute([$userId]); }
