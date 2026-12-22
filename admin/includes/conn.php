<?php

$server = "localhost";
$username = "root";
$password = "";
$db = "plantshop";

$conn = mysqli_connect($server, $username, $password, $db);
$con = $conn;

if (!$conn || mysqli_connect_error()) {
    die("Could Not Connect to database: " . mysqli_connect_error());
}