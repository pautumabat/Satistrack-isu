<?php


$servername = "localhost";  
$username   = "root";        
$password   = "";           
$dbname     = "system_db"; 


$conn = new mysqli($servername, $username, $password, $dbname);


if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
} else {
    
}


$conn->set_charset("utf8mb4");
?>
