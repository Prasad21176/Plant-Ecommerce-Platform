<?php
require "../includes/conn.php";
session_start();

$email = isset($_POST['email']) ? mysqli_real_escape_string($con, trim($_POST['email'])) : '';
$rawPassword = isset($_POST['password']) ? $_POST['password'] : '';
$first = isset($_POST['fname']) ? mysqli_real_escape_string($con, trim($_POST['fname'])) : '';
$last = isset($_POST['lname']) ? mysqli_real_escape_string($con, trim($_POST['lname'])) : '';
$mobile = isset($_POST['mobile']) ? mysqli_real_escape_string($con, trim($_POST['mobile'])) : '';

if ($first === '' || $last === '' || $mobile === '' || $email === '' || $rawPassword === '') {
    $m = "Please fill in all required fields";
    header('location: ../register.php?error=' . urlencode($m));
    exit();
}

$pass = mysqli_real_escape_string($con, md5($rawPassword));

$query = "SELECT * FROM users WHERE email='$email'";
$result = mysqli_query($con, $query);
$num = $result ? mysqli_num_rows($result) : 0;

if ($num != 0) {
    $m = "Email Already Exists";
    header('location: ../register.php?error=' . urlencode($m));
    exit();
} else {
    $quer = "INSERT INTO `users`(`first_name`, `last_name`, `mobile`, `email`, `password`) VALUES ('$first','$last','$mobile','$email','$pass')";
    if (mysqli_query($con, $quer)) {
        $user_id = mysqli_insert_id($con);
        $_SESSION['email'] = $email;
        $_SESSION['user_id'] = $user_id;
        header('location: ../index.php');
        exit();
    } else {
        $m = "Could not register account";
        header('location: ../register.php?error=' . urlencode($m));
        exit();
    }
}