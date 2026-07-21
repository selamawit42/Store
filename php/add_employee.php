<?php


include "config.php";



$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    die("Username and Password are required");
}

$sql = "INSERT INTO employees (username, password) VALUES ('$username', '$password')";



if (mysqli_query($conn, $sql)) {


    echo "Employee Added";


} else {


    echo "Error";


}



?>