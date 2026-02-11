<?php
// Railway provides these variables automatically if you have a MySQL service in your project
$host     = getenv('MYSQLHOST');     // e.g., mysql.railway.internal
$user     = getenv('MYSQLUSER');     // your database username
$password = getenv('MYSQLPASSWORD'); // your database password
$database = getenv('MYSQLDATABASE'); // the name of your database
$port     = getenv('MYSQLPORT');     // usually 3306

// Attempt to connect to the MySQL database
$conn = mysqli_connect($host, $user, $password, $database, $port);

// Check if the connection was successful
if (!$conn) {
    // If it fails, this will show why in your Railway Logs
    die("Connection failed: " . mysqli_connect_error());
}

// Success! Your app is now connected to the database.
?>