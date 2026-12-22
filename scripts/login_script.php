<?php
require "../includes/conn.php";
session_start();

$email = isset($_POST['email']) ? mysqli_real_escape_string($con, trim($_POST['email'])) : '';
$rawPassword = isset($_POST['password']) ? $_POST['password'] : '';

if ($email === '' || $rawPassword === '') {
    $m = "Please enter correct E-mail id and Password";
    header('location: ../login.php?errorl=' . urlencode($m));
    exit();
}

$password = mysqli_real_escape_string($con, md5($rawPassword));

$query = "SELECT id, email, password FROM users WHERE email='" . $email . "' AND password='" . $password . "'";
$result = mysqli_query($con, $query);
$num = $result ? mysqli_num_rows($result) : 0;

if ($num == 0) {
    $m = "Please enter correct E-mail id and Password";
    header('location: ../login.php?errorl=' . urlencode($m));
    exit();
} else {
    $row = mysqli_fetch_array($result);
    $_SESSION['email'] = $row['email'];
    $_SESSION['user_id'] = $row['id'];

    header('location: ../index.php');
    exit();
}