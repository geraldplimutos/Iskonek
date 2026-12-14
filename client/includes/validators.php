<?php
/* Server-side validation. Each function returns an array of field => error message (empty = valid). */

/** Tidies sign-up input: names in sentence case (silvano => Silvano), student number upper case, email lower case. */
function normalizeSignup(array $in): array
{
    foreach (['first_name', 'last_name'] as $key) {
        $in[$key] = mb_convert_case(mb_strtolower(trim(preg_replace('/\s+/', ' ', $in[$key] ?? ''))), MB_CASE_TITLE);
    }
    $in['student_number'] = strtoupper($in['student_number'] ?? '');
    $in['email'] = strtolower($in['email'] ?? '');
    return $in;
}

function validateSignup(array $in): array
{
    $e = [];
    if (!preg_match(STUDENT_NUMBER_PATTERN, $in['student_number'] ?? '', $m) || $m[1] < 2000 || $m[1] > date('Y')) $e['student_number'] = 'Use the format ST-XXXX-XXXXX-X (year, 5-digit number, then 0 or 1).';
    elseif (findUser('student_number', $in['student_number'])) $e['student_number'] = 'This student number already has an account. Please log in instead.';

    foreach (['first_name' => 'first name', 'last_name' => 'last name'] as $key => $label) {
        if (!preg_match("/^[\p{L} .'-]+$/u", $in[$key] ?? '')) $e[$key] = "Enter your $label (letters only).";
    }
    $email = $in['email'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $e['email'] = 'Enter a valid email address.';
    elseif (findUser('email', $email)) $e['email'] = 'This email is already used by another account.';

    if (!preg_match('/^09\d{9}$/', $in['contact'] ?? '')) $e['contact'] = 'Enter an 11-digit mobile number starting with 09.';

    $program = $in['program'] ?? '';
    if (!isset(PROGRAMS[$program])) $e['program'] = 'Select your program.';
    if (!in_array($in['section'] ?? '', sectionsFor($program), true)) $e['section'] = 'Select your section.';

    return $e + validatePassword($in);
}

/** Shared by sign-up and password reset. */
function validatePassword(array $in): array
{
    if (strlen($in['password'] ?? '') < 8) return ['password' => 'Use at least 8 characters.'];
    return ($in['confirm_password'] ?? '') === $in['password'] ? [] : ['confirm_password' => 'Passwords do not match.'];
}

function validateReport(array $in, ?array $photo): array
{
    $e = [];
    $type = $in['type'] ?? '';
    if (!in_array($type, ['Lost', 'Found'], true)) $e['type'] = 'Choose whether the item is lost or found.';

    foreach (['name' => 'item name', 'color' => 'color', 'location' => 'location'] as $key => $label) {
        if (($in[$key] ?? '') === '') $e[$key] = "Enter the $label.";
    }
    if (!isset(CATEGORIES[$in['category'] ?? ''])) $e['category'] = 'Select a category.';
    if (strlen($in['description'] ?? '') < 10) $e['description'] = 'Add a short description (at least 10 characters) that helps identify the item.';

    $date = $in['date'] ?? '';
    if (!strtotime($date) || $date > date('Y-m-d')) $e['date'] = 'Enter a valid date that is not in the future.';

    if ($error = validatePhoto($photo, $type === 'Found')) $e['photo'] = $error;

    $text = implode(' ', [$in['name'] ?? '', $in['brand'] ?? '', $in['color'] ?? '', $in['description'] ?? '', $in['location'] ?? '']);
    foreach (RESTRICTED_WORDS as $word) {
        if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $text)) {
            $e['description'] ??= 'Your report contains words that are not allowed.';
            break;
        }
    }
    return $e;
}

/** Returns an error message, or null when the photo is fine (or optional and missing). */
function validatePhoto(?array $file, bool $required): ?string
{
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return $required ? 'Please upload a photo of the item.' : null;
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['size'] > UPLOAD_MAX_MB * 1048576) return 'Photo must be ' . UPLOAD_MAX_MB . ' MB or smaller.';
    if ($file['error'] !== UPLOAD_ERR_OK) return 'The photo could not be uploaded. Please try again.';
    return isset(UPLOAD_TYPES[(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])]) ? null : 'Photo must be a JPG, PNG or WEBP image.';
}

/** Moves a validated photo into assets/uploads and returns its path (relative to the project root). */
function savePhoto(array $file): string
{
    $extension = UPLOAD_TYPES[(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])];
    $name = bin2hex(random_bytes(8)) . ".$extension";
    $destination = __DIR__ . '/../../assets/uploads/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('The uploaded photo could not be saved. Please try again.');
    }
    return "assets/uploads/$name";
}
