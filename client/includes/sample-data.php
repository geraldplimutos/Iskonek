<?php
/* TEMPORARY SAMPLE DATA. Replaced by database queries in includes/repository.php. */
$day  = fn(string $when) => date('Y-m-d', strtotime($when));
$time = fn(string $when) => date('Y-m-d H:i:s', strtotime($when));
$hash = password_hash('demo1234', PASSWORD_DEFAULT); // every sample account uses the password demo1234

$user = fn(array $u) => $u + ['role' => 'Student', 'password_hash' => $hash];
$report = fn(array $r) => $r + ['brand' => '', 'photo' => null, 'status' => 'Open', 'custody' => null,
    'resolved_at' => null, 'show_email' => false, 'show_contact' => false];

return [
    'users' => [
        $user(['id' => 1, 'student_number' => '2023-00001-ST-0', 'first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'email' => 'juan.delacruz@gmail.com', 'contact' => '09171234567', 'program' => 'BSIT', 'section' => '3-1']),
        $user(['id' => 2, 'student_number' => '2024-00042-ST-0', 'first_name' => 'Maria', 'last_name' => 'Santos', 'email' => 'maria.santos@gmail.com', 'contact' => '09181234567', 'program' => 'BSIT', 'section' => '2-2']),
        $user(['id' => 3, 'student_number' => '2025-00117-ST-0', 'first_name' => 'Pedro', 'last_name' => 'Reyes', 'email' => 'pedro.reyes@gmail.com', 'contact' => '09191234567', 'program' => 'BSBA', 'section' => '1-1']),
        $user(['id' => 4, 'student_number' => 'FAMO-ADMIN', 'first_name' => 'FaMO', 'last_name' => 'Staff', 'email' => 'famo@gmail.com', 'contact' => '09201234567', 'program' => '-', 'section' => '-', 'role' => 'Admin']),
    ],
    'reports' => [
        $report(['id' => 1, 'user_id' => 2, 'type' => 'Found', 'name' => 'Black Wireless Earbuds', 'brand' => 'Soundcore', 'color' => 'Black', 'category' => 'Electronics', 'description' => 'Found near the library entrance, inside a small black charging case.', 'location' => 'Library', 'date_occurred' => $day('-1 day'), 'custody' => 'at_famo', 'show_email' => true, 'created_at' => $time('-1 day')]),
        $report(['id' => 2, 'user_id' => 1, 'type' => 'Lost', 'name' => 'Student ID Holder', 'color' => 'Black with red strap', 'category' => 'Identification', 'description' => 'Black ID holder with a red strap. A PUP ID is inside.', 'location' => 'Main Building', 'date_occurred' => $day('-2 days'), 'show_contact' => true, 'created_at' => $time('-2 days')]),
        $report(['id' => 3, 'user_id' => 3, 'type' => 'Found', 'name' => 'Water Bottle', 'brand' => 'Aquaflask', 'color' => 'Blue', 'category' => 'Personal Belongings', 'description' => 'Reusable blue bottle left in a classroom. Has a small sticker on the side.', 'location' => 'Room 204', 'date_occurred' => $day('-3 days'), 'custody' => 'with_finder', 'created_at' => $time('-3 days')]),
        $report(['id' => 4, 'user_id' => 2, 'type' => 'Lost', 'name' => 'Scientific Calculator', 'brand' => 'Casio', 'color' => 'Gray', 'category' => 'Electronics', 'description' => 'Casio calculator with a name sticker at the back.', 'location' => 'Computer Laboratory', 'date_occurred' => $day('-4 days'), 'created_at' => $time('-4 days')]),
        $report(['id' => 5, 'user_id' => 3, 'type' => 'Lost', 'name' => 'Wallet', 'color' => 'Black', 'category' => 'Personal Belongings', 'description' => 'Small black wallet with a few cards inside.', 'location' => 'Canteen', 'date_occurred' => $day('-5 days'), 'show_email' => true, 'created_at' => $time('-5 days')]),
        $report(['id' => 6, 'user_id' => 2, 'type' => 'Found', 'name' => 'Umbrella', 'color' => 'Gray', 'category' => 'Personal Belongings', 'description' => 'Gray folding umbrella turned over to the guard.', 'location' => 'Main Gate', 'date_occurred' => $day('-6 days'), 'custody' => 'at_famo', 'created_at' => $time('-6 days')]),
        // Resolved 3 hours ago: still visible in Browse, can be undone.
        $report(['id' => 7, 'user_id' => 1, 'type' => 'Lost', 'name' => 'Makeup Pouch', 'brand' => 'BLK Cosmetics', 'color' => 'Pink', 'category' => 'Personal Belongings', 'description' => 'Pink pouch with a lip tint and powder inside. Small tear on the zipper.', 'location' => 'Room 305', 'date_occurred' => $day('-2 days'), 'status' => 'Completed', 'resolved_at' => $time('-3 hours'), 'created_at' => $time('-2 days')]),
        // Resolved 2 days ago: hidden from Browse (archived).
        $report(['id' => 8, 'user_id' => 2, 'type' => 'Found', 'name' => 'Sling Bag', 'color' => 'Black', 'category' => 'Bags', 'description' => 'Black sling bag with a keychain attached.', 'location' => 'Library', 'date_occurred' => $day('-8 days'), 'status' => 'Completed', 'custody' => 'at_famo', 'resolved_at' => $time('-2 days'), 'created_at' => $time('-8 days')]),
    ],
    'notifications' => [
        ['id' => 1, 'user_id' => 1, 'report_id' => 2, 'message' => 'Your Lost report "Student ID Holder" was posted.', 'is_read' => true, 'created_at' => $time('-2 days')],
        ['id' => 2, 'user_id' => 1, 'report_id' => 7, 'message' => 'Your Lost report "Makeup Pouch" was marked as found.', 'is_read' => false, 'created_at' => $time('-3 hours')],
    ],
];
