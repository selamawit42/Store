<?php


include "config.php";


$id = $_GET['id'];



$sql = "

DELETE FROM employees

WHERE id='$id'


";



if (mysqli_query($conn, $sql)) {


    echo "Employee Deleted";


} else {


    echo "Delete Error";


}



?>