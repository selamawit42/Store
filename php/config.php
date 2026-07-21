<?php


$host = "127.0.0.1";

$user = "root";

$password = "";

$database = "store_management";


$conn = mysqli_connect(
    $host,
    $user,
    $password,
    $database
);



if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");



?>