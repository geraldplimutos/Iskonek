<?php
/* Small helpers shared by the client pages. */

// ---------- Session and navigation ----------
function currentUser(): ?array
{
    // Looked up once per request: cards, navbar and footer all ask for the user.
    static $cache = [];
    if (!isset($_SESSION['user_id'])) return null;
    $id = (string) $_SESSION['user_id'];
    if (!array_key_exists($id, $cache)) $cache[$id] = findUser('id', $id);
    return $cache[$id];
}

function redirect(string $to): void
{
    header("Location: $to");
    exit;
}

function requireLogin(): void
{
    if (!currentUser()) redirect('login.php?next=' . urlencode(basename($_SERVER['REQUEST_URI'])));
}

/** Put on any link or button guests must not use: it opens the "Login Required" modal. */
function guestAttr(): string
{
    return currentUser() ? '' : 'data-login-required';
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [$type, $message];
}

function pullFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// ---------- Email verification codes (sign-up and password reset) ----------
/** Emails a 6-digit code valid for 10 minutes. Returns an error message, or null when sent. */
function sendCode(string $purpose, string $email, array $data = []): ?string
{
    if (time() - ($_SESSION['otp'][$purpose]['sent'] ?? 0) < 60) return 'Please wait a minute before requesting another code.';
    $code = random_int(100000, 999999);
    if (!send_otp_email($email, $code)) return 'We could not send the email. Please try again later.';
    $_SESSION['otp'][$purpose] = ['code' => (string) $code, 'email' => $email, 'data' => $data, 'expires' => time() + 600, 'tries' => 0, 'sent' => time()];
    return null;
}

/** Returns an error message, or null when $input matches the pending code. */
function codeError(string $purpose, string $input): ?string
{
    $otp = $_SESSION['otp'][$purpose] ?? null;
    if (!$otp || $otp['expires'] < time()) return 'This code has expired. Please request a new one.';
    if ($otp['tries'] >= 5) return 'Too many wrong attempts. Please request a new code.';
    if (hash_equals($otp['code'], $input)) return null;
    $_SESSION['otp'][$purpose]['tries']++;
    return 'Incorrect code. ' . (4 - $otp['tries']) . ' attempt(s) left.';
}

// ---------- Pagination ----------
/** The requested page number from ?page= (always 1 or more). */
function pageParam(): int
{
    return max(1, (int) ($_GET['page'] ?? 1));
}

/** Link to $page of the current script, keeping every other query-string filter. */
function pageUrl(int $page): string
{
    $query = $_GET;
    unset($query['page']);
    if ($page > 1) $query['page'] = $page;
    return basename($_SERVER['PHP_SELF']) . ($query ? '?' . http_build_query($query) : '');
}

// ---------- Forms ----------
/** Submitted values, trimmed (passwords are left as typed). */
function postData(): array
{
    $data = [];
    foreach ($_POST as $key => $value) {
        if (is_string($value)) $data[$key] = str_contains($key, 'password') ? $value : trim($value);
    }
    return $data;
}

function old(string $key, string $default = ''): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : $default;
}

/** ['A', 'B'] => ['A' => 'A', 'B' => 'B'] for dropdown options. */
function optionsFrom(array $values): array
{
    return array_combine($values, $values);
}

/**
 * One form field (label + input + error). Options: type, placeholder, required, hint, col, attrs, default, options.
 * Reads the page's $errors array, so every form shows errors the same way.
 */
function field(string $name, string $label, array $o = []): string
{
    global $errors;
    $type = $o['type'] ?? 'text';
    $id = $o['id'] ?? $name;
    $placeholder = e($o['placeholder'] ?? '');
    $value = $type === 'password' ? '' : e(old($name, $o['default'] ?? ''));
    $class = ($type === 'select' ? 'form-select' : 'form-control') . (isset($errors[$name]) ? ' is-invalid' : '');
    $attrs = "class=\"$class\" id=\"$id\" name=\"$name\" " . (($o['required'] ?? true) ? 'required ' : '') . ($o['attrs'] ?? '');

    if ($type === 'select') {
        $input = "<select $attrs><option value=\"\" disabled" . ($value === '' ? ' selected' : '') . ">$placeholder</option>";
        foreach ($o['options'] as $optionValue => $text) {
            $input .= '<option value="' . e($optionValue) . '"' . ((string) $optionValue === old($name) ? ' selected' : '') . '>' . e($text) . '</option>';
        }
        $input .= '</select>';
    } elseif ($type === 'textarea') {
        $input = "<textarea $attrs rows=\"" . ($o['rows'] ?? 3) . "\" placeholder=\"$placeholder\">$value</textarea>";
    } else {
        $input = "<input type=\"$type\" $attrs value=\"$value\" placeholder=\"$placeholder\">";
    }

    $error = isset($errors[$name]) ? '<div class="invalid-feedback">' . e($errors[$name]) . '</div>' : '';
    $hint = isset($o['hint']) ? '<div class="form-text">' . e($o['hint']) . '</div>' : '';
    return '<div class="' . ($o['col'] ?? 'col-12') . '"><label class="form-label" for="' . $id . '">' . e($label) . '</label>' . $input . $error . $hint . '</div>';
}

// ---------- Display ----------
/** Resolve stored upload paths from client pages and preserve trusted HTTP(S) image URLs. */
function reportPhotoUrl(?string $path): string
{
    $path = trim((string)$path);
    if ($path === '') return '';
    if (preg_match('#^https?://#i', $path)) return $path;
    $path = ltrim($path, '/');
    if (str_starts_with($path, 'assets/uploads/') || str_starts_with($path, 'uploads/')) {
        return '../' . $path;
    }
    return '';
}

function fmtDate(string $date): string
{
    return date('M j, Y', strtotime($date));
}

function timeAgo(string $datetime): string
{
    $seconds = time() - strtotime($datetime);
    return match (true) {
        $seconds < 60     => 'Just now',
        $seconds < 3600   => floor($seconds / 60) . ' min ago',
        $seconds < 86400  => floor($seconds / 3600) . ' hr ago',
        $seconds < 604800 => floor($seconds / 86400) . ' day(s) ago',
        default           => fmtDate($datetime),
    };
}

function reporterLine(array $r): string
{
    $details = trim(($r['reporter_program'] ?? '') . ' ' . ($r['reporter_section'] ?? ''));
    return $details === '' ? $r['reporter_name'] : $r['reporter_name'] . ' · ' . $details;
}

// ---------- Report status rules ----------
function isResolved(array $r): bool
{
    return $r['status'] === 'Completed';
}

/** Hours left before a resolved report is hidden from Browse. */
function hoursLeft(array $r): int
{
    return max(0, (int) ceil((strtotime($r['resolved_at']) + RESOLVED_VISIBLE_HOURS * 3600 - time()) / 3600));
}

function isBrowsable(array $r): bool
{
    return !isResolved($r) || hoursLeft($r) > 0;
}

/** The poster can undo a mistaken "found/claimed" only while the report is still in Browse. */
function canUndo(array $r): bool
{
    return isResolved($r) && hoursLeft($r) > 0;
}

function statusLabel(array $r): string
{
    return isResolved($r) && !isBrowsable($r) ? 'Archived' : STATUS_LABELS[$r['type']][$r['status']];
}

/** Status badge, plus a custody badge for open Found reports. */
function stateBadges(array $r): string
{
    $html = '<span class="state-badge ' . (isResolved($r) ? 'state-done' : 'state-open') . '">' . e(statusLabel($r)) . '</span>';
    if ($r['type'] === 'Found' && !isResolved($r)) {
        $html .= '<span class="state-badge custody-' . e($r['custody']) . '"><i class="bi bi-building"></i> ' . e(CUSTODY_LABELS[$r['custody']]) . '</span>';
    }
    return $html;
}
