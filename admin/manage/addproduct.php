<?php
require_once __DIR__ . "/../includes/conn.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_email'])) {
    header("Location: ../login.php");
    exit();
}

$db = $conn ?? $con ?? null;
if (!$db) {
    die("Database connection failed.");
}

$title = "";
$category = 0;
$price = 0;
$qty = 0;
$desc = "";
$image = "";

$categoryNameToId = [
    'flowering' => 1001,
    'colourful foliage' => 1002,
    'colorful foliage' => 1002,
    'low-light' => 1003,
    'low light' => 1003,
    'air-purifying' => 1004,
    'air purifying' => 1004,
    'trailing' => 1005,
    'small indoor' => 1006,
    'large indoor' => 1007,
    'succulents' => 1008,
    'moisture-loving' => 1009,
    'moisture loving' => 1009,
    'air plants' => 1010,
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $rawTitle = isset($_POST['title']) ? trim((string)$_POST['title']) : '';
    $rawCategory = isset($_POST['category']) ? trim((string)$_POST['category']) : '';
    $rawPrice = isset($_POST['price']) ? trim((string)$_POST['price']) : '';
    $rawQty = isset($_POST['qty']) ? trim((string)$_POST['qty']) : '';
    $rawDesc = isset($_POST['desc']) ? trim((string)$_POST['desc']) : '';

    if (is_numeric($rawCategory)) {
        $category = (int)$rawCategory;
    } elseif ($rawCategory !== '') {
        $catKey = strtolower($rawCategory);
        if (isset($categoryNameToId[$catKey])) {
            $category = $categoryNameToId[$catKey];
        } else {
            $catLookupSql = "SELECT `id` FROM `categories` WHERE LOWER(TRIM(`title`)) = ? LIMIT 1";
            $catStmt = mysqli_prepare($db, $catLookupSql);
            if ($catStmt) {
                $catLower = strtolower($rawCategory);
                mysqli_stmt_bind_param($catStmt, "s", $catLower);
                mysqli_stmt_execute($catStmt);
                $catRes = mysqli_stmt_get_result($catStmt);
                if ($catRes && ($catRow = mysqli_fetch_assoc($catRes))) {
                    $category = (int)$catRow['id'];
                }
                mysqli_stmt_close($catStmt);
            }
        }
    }

    if (
        $rawTitle === '' ||
        $category <= 0 ||
        !is_numeric($rawPrice) ||
        (float)$rawPrice < 0 ||
        !is_numeric($rawQty) ||
        (int)$rawQty < 0 ||
        $rawDesc === ''
    ) {
        header("Location: ../addproduct.php?error=invalid_input");
        exit();
    }

    $title = $rawTitle;
    $price = (int)round((float)$rawPrice);
    $qty = (int)$rawQty;
    $desc = $rawDesc;

    if (!isset($_FILES['image']) || !is_array($_FILES['image']) || (int)$_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        header("Location: ../addproduct.php?error=invalid_image");
        exit();
    }

    $tmpName = (string)$_FILES['image']['tmp_name'];
    $origName = basename((string)$_FILES['image']['name']);
    $fileSize = (int)$_FILES['image']['size'];
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedMime = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
    ];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = $finfo ? finfo_file($finfo, $tmpName) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    if (
        $fileSize <= 0 ||
        $fileSize > 5 * 1024 * 1024 ||
        !isset($allowedMime[$ext]) ||
        $mimeType !== $allowedMime[$ext] ||
        getimagesize($tmpName) === false
    ) {
        header("Location: ../addproduct.php?error=invalid_image");
        exit();
    }

    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $origName);
    $safeName = time() . '_' . ($safeName !== '' ? $safeName : ('product.' . $ext));
    $targetDir = __DIR__ . "/../../img/product/";

    if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true)) {
        header("Location: ../addproduct.php?error=upload_failed");
        exit();
    }

    $targetPath = $targetDir . $safeName;
    if (!move_uploaded_file($tmpName, $targetPath)) {
        header("Location: ../addproduct.php?error=upload_failed");
        exit();
    }
    $image = $safeName;

    $insertSql = "INSERT INTO `products` (`category`, `title`, `price`, `qty`, `desc`, `image`) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($db, $insertSql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "isiiss", $category, $title, $price, $qty, $desc, $image);
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: ../products.php");
            exit();
        }
        mysqli_stmt_close($stmt);
    }

    @unlink($targetPath);
    header("Location: ../addproduct.php?error=insert_failed");
    exit();
}

header("Location: ../products.php");
exit();