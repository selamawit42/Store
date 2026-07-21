<?php

function photoCol($conn, $table) {
    $r = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE 'photo'");
    if ($r && mysqli_num_rows($r) > 0) {
        return 'photo';
    }
    $r = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE 'profile'");
    if ($r && mysqli_num_rows($r) > 0) {
        return 'profile';
    }
    return null;
}

function ensurePhotoColumn($conn, $table) {
    $col = photoCol($conn, $table);
    if ($col) {
        return $col;
    }
    mysqli_query($conn, "ALTER TABLE `$table` ADD COLUMN photo VARCHAR(255) DEFAULT ''");
    return 'photo';
}

function photoSelectExpr($conn, $table) {
    $col = photoCol($conn, $table);
    return $col ? "$col AS photo" : "'' AS photo";
}

?>
