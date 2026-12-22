<?php

$server = "localhost";
$username = "root";
$password = "";
$db = "plantshop";

$con = mysqli_connect($server, $username, $password, $db);
$conn = $con;

if (!$con || mysqli_connect_error()) {
    die("Connection failed: " . mysqli_connect_error());
}