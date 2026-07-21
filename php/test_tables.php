<?php
include "config.php";
echo "Admins columns:\n";
$r = mysqli_query($conn, 'SHOW COLUMNS FROM admins');
while($row = mysqli_fetch_assoc($r)) {
    echo $row['Field'] . "\n";
}
echo "Employees columns:\n";
$r = mysqli_query($conn, 'SHOW COLUMNS FROM employees');
while($row = mysqli_fetch_assoc($r)) {
    echo $row['Field'] . "\n";
}
?>
