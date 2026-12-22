<?php
require "../includes/conn.php";
session_start();

$email = isset($_POST['email']) ? mysqli_real_escape_string($conn, trim($_POST['email'])) : '';
$rawPassword = isset($_POST['password']) ? $_POST['password'] : '';

if ($email === '' || $rawPassword === '') {
    $m = "Please enter E-mail id and Password";
    header('location: ../login.php?error=' . urlencode($m));
    exit();
}

$password = mysqli_real_escape_string($conn, md5($rawPassword));

$query = "SELECT id, email, password FROM admin WHERE email='" . $email . "' AND password='" . $password . "'";
$result = mysqli_query($conn, $query);
$num = $result ? mysqli_num_rows($result) : 0;

if ($num == 0) {
    $m = "Please enter correct E-mail id and Password";
    header('location: ../login.php?error=' . urlencode($m));
    exit();
} else {
    $row = mysqli_fetch_array($result);
    $_SESSION['admin_email'] = $row['email'];
    $_SESSION['admin_id'] = $row['id'];

    header('location: ../index.php');
    exit();
}