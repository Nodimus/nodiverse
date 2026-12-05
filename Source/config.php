<?php
//Fill this information
$host     = ""; // Database Host
$user     = ""; // Database Username
$password = ""; // Database's user Password
$database = ""; // Database Name

//------------------------------------------------------------

$mysqli = mysqli_connect($host, $user, $password, $database);

// Checking Connection
if (mysqli_connect_errno()) {
    echo "Failed to connect with MySQL: " . mysqli_connect_error();
}

mysqli_set_charset($mysqli, "utf8mb4");

if(!session_id()){
    @session_start([
		'cookie_lifetime' => 2592000,
	]);
}

// Set longer maxlifetime of the session (30 days)
@ini_set( "session.gc_maxlifetime", '2592000');

// Set longer cookie lifetime of the session (30 days)
@ini_set( "session.cookie_lifetime", '2592000');
?>