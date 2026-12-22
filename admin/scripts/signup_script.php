<?php
require "../includes/conn.php";
session_start();

$email = isset($_POST['email']) ? mysqli_real_escape_string($conn, trim($_POST['email'])) : '';
$rawPassword = isset($_POST['password']) ? $_POST['password'] : '';
$name = isset($_POST['name']) ? mysqli_real_escape_string($conn, trim($_POST['name'])) : '';
$mobile = isset($_POST['mobile']) ? mysqli_real_escape_string($conn, trim($_POST['mobile'])) : '';

if ($name === '' || $mobile === '' || $email === '' || $rawPassword === '') {
    $m = "Please fill in all required fields";
    header('location: ../register.php?error=' . urlencode($m));
    exit();
}

$pass = mysqli_real_escape_string($conn, md5($rawPassword));

$query = "SELECT * FROM admin WHERE email='$email'";
$result = mysqli_query($conn, $query);
$num = $result ? mysqli_num_rows($result) : 0;

if ($num != 0) {
    $m = "Email Already Exists";
    header('location: ../register.php?error=' . urlencode($m));
    exit();
} else {
    $quer = "INSERT INTO `admin`(`name`, `mobile`, `email`, `password`) VALUES ('$name','$mobile','$email','$pass')";
    if (mysqli_query($conn, $quer)) {
        $user_id = mysqli_insert_id($conn);
        $_SESSION['admin_email'] = $email;
        $_SESSION['admin_id'] = $user_id;
        header('location: ../index.php');
        exit();
    } else {
        $m = "Could not register admin account";
        header('location: ../register.php?error=' . urlencode($m));
        exit();
    }
}