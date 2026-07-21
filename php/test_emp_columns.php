<?php
include "config.php";
$r = mysqli_query($conn, 'SHOW COLUMNS FROM employees');
while($row = mysqli_fetch_assoc($r)) {
    echo $row['Field'] . "\n";
}
?>
