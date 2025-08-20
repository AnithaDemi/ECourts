<?php  
$servername = "127.0.0.1:3307";  // Include the custom port number
$username = "root"; 
$password = "12345"; 
$dbname = "ecourts1"; 

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
} 
?>