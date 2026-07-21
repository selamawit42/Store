<?php
include "config.php";
include "profile_helpers.php";

header('Content-Type: text/plain; charset=utf-8');

foreach (['admins', 'employees'] as $table) {
    $col = photoCol($conn, $table);
    if ($col) {
        echo "$table: photo column already exists as '$col'\n";
        continue;
    }

    $ok = mysqli_query($conn, "ALTER TABLE `$table` ADD COLUMN photo VARCHAR(255) DEFAULT ''");
    if ($ok) {
        echo "$table: added photo column\n";
    } else {
        echo "$table: failed - " . mysqli_error($conn) . "\n";
    }
}

echo "Done.\n";
