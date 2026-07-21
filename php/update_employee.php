<?php


include "config.php";



$id = $_POST['id'];
$username = $_POST['username'];
$password = $_POST['password'];

$sql = "UPDATE employees SET username='$username', password='$password' WHERE id='$id'";



if (mysqli_query($conn, $sql)) {


    echo "Employee Updated";


} else {


    echo "Failed";


}


?>