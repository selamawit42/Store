<?php


include "config.php";



// total items

$item = mysqli_query(

    $conn,

    "SELECT COUNT(*) as total FROM items"

);


$itemData = mysqli_fetch_assoc($item);




// employees

$emp = mysqli_query(

    $conn,

    "SELECT COUNT(*) as total FROM employees"

);


$empData = mysqli_fetch_assoc($emp);




// low stock

$low = mysqli_query(

    $conn,

    "SELECT COUNT(*) as total 

FROM items 

WHERE quantity < 2"

);


$lowData = mysqli_fetch_assoc($low);





$data = [


    "items" => $itemData['total'],


    "employees" => $empData['total'],


    "lowStock" => $lowData['total']


];



echo json_encode($data);



?>