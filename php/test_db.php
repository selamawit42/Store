<?php
require 'config.php';

if ($conn) {
    echo "<h1>Database Connection is Working Successfully! ✅</h1>";
    echo "<p>Host: " . $host . "</p>";
    echo "<p>Database: " . $database . "</p>";
} else {
    echo "<h1>Database Connection Failed ❌</h1>";
}
?>
