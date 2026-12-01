<?php
$servername = "localhost";   // server yako
$username   = "root";        // default MySQL username
$password   = "";            // password ya MySQL (weka yako ikiwa ipo)
$dbname     = "online auction system"; // database tuliyotengeneza

// Create connection
$conn = mysqli_connect($servername, $username, $password, $dbname);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
