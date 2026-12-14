<?php
/*
 * Shared lookup lists. Change a list here and every dropdown, filter and label updates.
 * Written so the admin side can reuse the same lists later.
 */

// Official PUP-STC programs. Value = number of year levels (diplomas = 3).
const PROGRAMS = [
    'BSEE' => 4, 'BSECE' => 4, 'BSEntrep' => 4, 'BSIE' => 4, 'BSIT' => 4,
    'BSPsych' => 4, 'BPA' => 4, 'BSEd' => 4, 'BTLEd' => 4, 'DIT' => 3, 'DOMT' => 3,
];
const STUDENT_NUMBER_PATTERN = '/^ST-(\d{4})-\d{5}-[01]$/'; // ST-<year enrolled>-<5-digit order>-<0 regular | 1 irregular/transferee>
const SECTIONS_PER_YEAR = 2; // sections are year-number, e.g. 1-1, 1-2 ... 4-2

// Category => keywords (English and Filipino) used for the automatic category suggestion.
const CATEGORIES = [
    'Electronics'         => ['earbuds', 'earphones', 'headphones', 'airpods', 'phone', 'cellphone', 'cp', 'selpon', 'charger', 'powerbank', 'power bank', 'laptop', 'tablet', 'calculator', 'kalkulator', 'mouse', 'keyboard', 'flash drive', 'usb', 'camera', 'cable'],
    'Personal Belongings' => ['umbrella', 'payong', 'wallet', 'pitaka', 'makeup', 'lipstick', 'lip tint', 'powder', 'perfume', 'tumbler', 'water bottle', 'bottle', 'lunch box', 'lunchbox', 'towel', 'tuwalya', 'comb', 'suklay', 'keys', 'susi'],
    'Identification'      => ['id', 'student id', 'license', 'lisensya', 'atm', 'card', 'passport'],
    'Bags'                => ['bag', 'backpack', 'pouch', 'tote', 'sling bag'],
    'School Supplies'     => ['notebook', 'kwaderno', 'book', 'libro', 'aklat', 'pen', 'ballpen', 'bolpen', 'pencil', 'lapis', 'ruler', 'folder', 'highlighter', 'envelope'],
    'Accessories'         => ['ring', 'singsing', 'necklace', 'bracelet', 'watch', 'relo', 'eyeglasses', 'glasses', 'shades', 'cap', 'hat', 'lanyard', 'keychain', 'scarf'],
];

// Student-facing status is normalized to Open or Completed; labels vary by report type.
const STATUS_LABELS = [
    'Lost'  => ['Open' => 'Still missing',     'Completed' => 'Found'],
    'Found' => ['Open' => 'Waiting for owner', 'Completed' => 'Claimed'],
];
const CUSTODY_LABELS = ['with_finder' => 'With the finder', 'at_famo' => 'At FaMO'];

const RESOLVED_VISIBLE_HOURS = 24; // resolved reports stay in Browse this long, then are hidden (never deleted)
const RESTRICTED_WORDS = [];       // words that block a report from being posted (FR-11); fill in later
const UPLOAD_MAX_MB = 2;
const UPLOAD_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

/** Section choices for a program, e.g. BSIT => 1-1, 1-2, ... 4-2. */
function sectionsFor(string $program): array
{
    $sections = [];
    for ($year = 1; $year <= (PROGRAMS[$program] ?? 0); $year++) {
        for ($n = 1; $n <= SECTIONS_PER_YEAR; $n++) {
            $sections[] = "$year-$n";
        }
    }
    return $sections;
}
