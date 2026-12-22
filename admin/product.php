<?php

require 'includes/conn.php';

session_start();

if (!isset($_SESSION['admin_email'])) {
    echo "<script> location.href='/ecommerce/admin/login.php'; </script>";
    exit();
}

$mail = '';
if (isset($_SESSION['admin_email'])) {
    $mail = $_SESSION["admin_email"];
}
$name = '';

$query = 'SELECT * FROM `admin`';
$result = mysqli_query($conn, $query);
if ($result) {
    while ($row = mysqli_fetch_array($result)) {
        if ($row['email'] == $mail) {
            $name = $row['name'];
        }
    }
}

$categoryOptions = [
    1001 => 'Flowering Indoor Plants',
    1002 => 'Colourful Foliage Indoor Plants',
    1003 => 'Low-Light Indoor Plants',
    1004 => 'Air Purifying Indoor Plants',
    1005 => 'Trailing Indoor Plants',
    1006 => 'Small Indoor Plants',
    1007 => 'Large Indoor Plants',
    1008 => 'Moisture Loving Indoor Plants',
    1009 => 'Succulents & Cacti',
    1010 => 'Air Plants',
];

$catQuery = mysqli_query($conn, 'SELECT `id`, `title` FROM `categories` ORDER BY `id` ASC');
if ($catQuery) {
    while ($catRow = mysqli_fetch_assoc($catQuery)) {
        $cid = (int)$catRow['id'];
        $ctitle = trim((string)$catRow['title']);
        if ($cid > 0 && $ctitle !== '') {
            $categoryOptions[$cid] = $ctitle;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Product - Aranoz Plant E-Commerce</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php
    if (file_exists("includes/header.php")) {
        require_once "includes/header.php";
    }
    ?>
    <style>
        :root {
            --aranoz-forest: #183D2B;
            --aranoz-primary: #285C3A;
            --aranoz-sage: #E6EEE2;
            --aranoz-bg: #F8FAF6;
            --aranoz-white: #FFFFFF;
            --aranoz-text: #222222;
            --aranoz-muted: #777777;
            --aranoz-accent: #E98A48;
            --aranoz-border: #E5EAE3;
            --sidebar-width: 264px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', 'Poppins', sans-serif;
            background-color: var(--aranoz-bg);
            color: var(--aranoz-text);
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5, h6, .brand-title {
            font-family: 'Poppins', 'Inter', sans-serif;
            color: var(--aranoz-text);
        }

        .mainContainer {
            display: flex;
            min-height: 100vh;
            width: 100%;
            position: relative;
        }

        .aranoz-sidebar {
            width: var(--sidebar-width);
            min-width: var(--sidebar-width);
            background-color: var(--aranoz-forest);
            color: rgba(255, 255, 255, 0.88);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1040;
            transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
            box-shadow: 6px 0 24px rgba(16, 42, 29, 0.08);
        }

        .sidebar-brand {
            padding: 22px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .brand-logo-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--aranoz-white);
            min-width: 0;
        }

        .brand-icon-badge {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background-color: var(--aranoz-primary);
            color: var(--aranoz-sage);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .brand-title {
            font-size: 0.98rem;
            font-weight: 700;
            letter-spacing: 0.6px;
            color: var(--aranoz-white);
            margin: 0;
            line-height: 1.2;
        }

        .brand-subtitle {
            font-size: 0.73rem;
            color: rgba(230, 238, 226, 0.72);
            display: block;
            margin-top: 2px;
            line-height: 1.2;
        }

        .sidebar-close-btn {
            background: transparent;
            border: none;
            color: rgba(255, 255, 255, 0.75);
            padding: 6px;
            border-radius: 8px;
            line-height: 1;
            cursor: pointer;
        }

        .sidebar-close-btn:hover {
            color: var(--aranoz-white);
            background-color: rgba(255, 255, 255, 0.08);
        }

        .sidebar-nav {
            padding: 8px 14px 16px;
            flex: 1;
            overflow-y: auto;
        }

        .sidebar-menu {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .sidebar-link {
            position: relative;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            border-radius: 10px;
            color: rgba(255, 255, 255, 0.78);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: background-color 0.2s ease, color 0.2s ease, padding-left 0.2s ease;
        }

        .sidebar-link i {
            width: 18px;
            text-align: center;
            font-size: 0.92rem;
            color: rgba(230, 238, 226, 0.72);
            flex-shrink: 0;
            transition: color 0.2s ease;
        }

        .sidebar-link:hover {
            background-color: rgba(255, 255, 255, 0.06);
            color: var(--aranoz-white);
            padding-left: 16px;
        }

        .sidebar-link:hover i {
            color: var(--aranoz-white);
        }

        .sidebar-link.active {
            background-color: var(--aranoz-primary);
            color: var(--aranoz-white);
            font-weight: 600;
        }

        .sidebar-link.active::before {
            content: "";
            position: absolute;
            left: 0;
            top: 8px;
            bottom: 8px;
            width: 3px;
            border-radius: 0 3px 3px 0;
            background-color: var(--aranoz-sage);
        }

        .sidebar-link.active i {
            color: var(--aranoz-white);
        }

        .sidebar-bottom {
            padding: 14px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .sidebar-admin-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 10px;
            border-radius: 10px;
            background-color: rgba(255, 255, 255, 0.04);
        }

        .sidebar-admin-avatar {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background-color: var(--aranoz-primary);
            color: var(--aranoz-sage);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        .sidebar-admin-info {
            min-width: 0;
            flex: 1;
        }

        .sidebar-admin-name {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--aranoz-white);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.25;
        }

        .sidebar-admin-role {
            font-size: 0.72rem;
            color: rgba(230, 238, 226, 0.68);
            line-height: 1.2;
        }

        .sidebar-logout-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            border-radius: 10px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 500;
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        .sidebar-logout-link i {
            width: 18px;
            text-align: center;
            font-size: 0.9rem;
            color: rgba(230, 238, 226, 0.72);
            transition: color 0.2s ease;
        }

        .sidebar-logout-link:hover {
            background-color: rgba(255, 255, 255, 0.07);
            color: var(--aranoz-white);
        }

        .sidebar-logout-link:hover i {
            color: var(--aranoz-accent);
        }

        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background-color: rgba(24, 61, 43, 0.45);
            z-index: 1035;
        }

        .sidebar-backdrop.show {
            display: block;
        }

        .allContainer {
            flex: 1;
            margin-left: var(--sidebar-width);
            min-width: 0;
            width: calc(100% - var(--sidebar-width));
            display: flex;
            flex-direction: column;
        }

        .admin-topbar {
            background-color: var(--aranoz-white);
            border-bottom: 1px solid var(--aranoz-border);
            padding: 16px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .mobile-menu-btn {
            display: none;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 1px solid var(--aranoz-border);
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            cursor: pointer;
            flex-shrink: 0;
        }

        .page-title-wrap {
            min-width: 0;
        }

        .page-title {
            font-size: 1.35rem;
            font-weight: 700;
            margin: 0;
            color: var(--aranoz-forest);
            line-height: 1.25;
        }

        .aranoz-breadcrumb {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            margin: 4px 0 0;
            padding: 0;
            list-style: none;
            font-size: 0.8rem;
            color: var(--aranoz-muted);
        }

        .aranoz-breadcrumb a {
            color: var(--aranoz-primary);
            text-decoration: none;
            font-weight: 500;
        }

        .aranoz-breadcrumb a:hover {
            text-decoration: underline;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .admin-user-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
            border: 1px solid var(--aranoz-border);
        }

        .admin-user-pill i {
            color: var(--aranoz-primary);
        }

        .dashboard-content {
            padding: 24px 28px 40px;
            max-width: 1440px;
            width: 100%;
            margin: 0 auto;
        }

        .page-intro-banner {
            background-color: var(--aranoz-white);
            border: 1px solid var(--aranoz-border);
            border-radius: 16px;
            padding: 20px 24px;
            margin-bottom: 24px;
            box-shadow: 0 6px 20px rgba(24, 61, 43, 0.04);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .intro-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--aranoz-forest);
            margin: 0 0 4px;
        }

        .intro-subtitle {
            font-size: 0.88rem;
            color: var(--aranoz-muted);
            margin: 0;
        }

        .btn-aranoz-outline {
            background-color: var(--aranoz-white);
            color: var(--aranoz-forest);
            border: 1px solid var(--aranoz-border);
            border-radius: 10px;
            padding: 9px 16px;
            font-size: 0.86rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
        }

        .btn-aranoz-outline:hover {
            background-color: var(--aranoz-sage);
            border-color: var(--aranoz-primary);
            color: var(--aranoz-forest);
        }

        .form-card {
            background-color: var(--aranoz-white);
            border: 1px solid var(--aranoz-border);
            border-radius: 16px;
            box-shadow: 0 6px 20px rgba(24, 61, 43, 0.05);
            overflow: hidden;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .form-card-header {
            padding: 18px 24px;
            border-bottom: 1px solid var(--aranoz-border);
            background-color: var(--aranoz-white);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .form-card-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background-color: var(--aranoz-sage);
            color: var(--aranoz-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
        }

        .form-card-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--aranoz-forest);
            margin: 0;
        }

        .form-card-desc {
            font-size: 0.8rem;
            color: var(--aranoz-muted);
            margin: 2px 0 0;
        }

        .form-card-body {
            padding: 24px;
            flex: 1;
        }

        .aranoz-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--aranoz-text);
            margin-bottom: 7px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .aranoz-label i {
            color: var(--aranoz-primary);
            font-size: 0.82rem;
        }

        .aranoz-control,
        .aranoz-select {
            border: 1px solid var(--aranoz-border);
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 0.92rem;
            color: var(--aranoz-text);
            background-color: var(--aranoz-bg);
            transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
        }

        .aranoz-control:focus,
        .aranoz-select:focus {
            background-color: var(--aranoz-white);
            border-color: var(--aranoz-primary);
            box-shadow: 0 0 0 3px rgba(40, 92, 58, 0.14);
            outline: none;
        }

        .aranoz-control::placeholder {
            color: #9aa398;
            font-size: 0.88rem;
        }

        .input-group-aranoz .input-group-text {
            background-color: var(--aranoz-sage);
            border: 1px solid var(--aranoz-border);
            border-right: none;
            border-radius: 10px 0 0 10px;
            color: var(--aranoz-forest);
            font-weight: 600;
            font-size: 0.9rem;
            padding: 0 14px;
        }

        .input-group-aranoz .aranoz-control {
            border-radius: 0 10px 10px 0;
        }

        .field-hint {
            font-size: 0.78rem;
            color: var(--aranoz-muted);
            margin-top: 6px;
            display: block;
        }

        .upload-dropzone {
            position: relative;
            border: 2px dashed #c8d6c3;
            border-radius: 14px;
            background-color: var(--aranoz-bg);
            padding: 26px 18px;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.2s ease, background-color 0.2s ease;
        }

        .upload-dropzone:hover,
        .upload-dropzone.dragover {
            border-color: var(--aranoz-primary);
            background-color: rgba(230, 238, 226, 0.45);
        }

        .upload-file-input {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
            z-index: 2;
        }

        .upload-icon-circle {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background-color: var(--aranoz-sage);
            color: var(--aranoz-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            margin-bottom: 12px;
            border: 1px solid var(--aranoz-border);
        }

        .upload-title {
            font-size: 0.94rem;
            font-weight: 600;
            color: var(--aranoz-forest);
            margin: 0 0 4px;
        }

        .upload-title span {
            color: var(--aranoz-primary);
            text-decoration: underline;
        }

        .upload-meta {
            font-size: 0.78rem;
            color: var(--aranoz-muted);
            margin: 0;
            line-height: 1.45;
        }

        .image-preview-card {
            display: none;
            margin-top: 16px;
            border: 1px solid var(--aranoz-border);
            border-radius: 12px;
            background-color: var(--aranoz-bg);
            padding: 12px;
        }

        .image-preview-card.has-file {
            display: block;
        }

        .preview-thumb-wrap {
            width: 100%;
            height: 190px;
            border-radius: 10px;
            overflow: hidden;
            background-color: var(--aranoz-white);
            border: 1px solid var(--aranoz-border);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
        }

        .preview-thumb-wrap img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            display: block;
        }

        .preview-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .preview-file-info {
            min-width: 0;
            flex: 1;
        }

        .preview-file-name {
            font-size: 0.83rem;
            font-weight: 600;
            color: var(--aranoz-text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .preview-file-size {
            font-size: 0.74rem;
            color: var(--aranoz-muted);
        }

        .btn-clear-image {
            background-color: rgba(233, 138, 72, 0.14);
            color: #b85c1d;
            border: 1px solid rgba(233, 138, 72, 0.35);
            border-radius: 8px;
            padding: 6px 11px;
            font-size: 0.78rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            flex-shrink: 0;
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        .btn-clear-image:hover {
            background-color: var(--aranoz-accent);
            color: var(--aranoz-white);
            border-color: var(--aranoz-accent);
        }

        .form-actions-bar {
            background-color: var(--aranoz-white);
            border: 1px solid var(--aranoz-border);
            border-radius: 16px;
            padding: 18px 24px;
            margin-top: 24px;
            box-shadow: 0 6px 20px rgba(24, 61, 43, 0.04);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .form-actions-note {
            font-size: 0.82rem;
            color: var(--aranoz-muted);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-actions-note i {
            color: var(--aranoz-primary);
        }

        .form-buttons-group {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn-aranoz-primary {
            background-color: var(--aranoz-primary);
            color: var(--aranoz-white);
            border: 1px solid var(--aranoz-primary);
            border-radius: 10px;
            padding: 11px 22px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-aranoz-primary:hover {
            background-color: var(--aranoz-forest);
            border-color: var(--aranoz-forest);
            color: var(--aranoz-white);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(24, 61, 43, 0.18);
        }

        .btn-aranoz-reset {
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            border: 1px solid var(--aranoz-border);
            border-radius: 10px;
            padding: 11px 18px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: background-color 0.2s ease, border-color 0.2s ease;
        }

        .btn-aranoz-reset:hover {
            background-color: #d8e5d2;
            border-color: #c2d4ba;
        }

        @media (max-width: 1024px) {
            .admin-topbar {
                padding: 14px 20px;
            }

            .dashboard-content {
                padding: 20px 20px 32px;
            }
        }

        @media (max-width: 991.98px) {
            .aranoz-sidebar {
                transform: translateX(-100%);
            }

            .aranoz-sidebar.show {
                transform: translateX(0);
            }

            .allContainer {
                margin-left: 0;
                width: 100%;
            }

            .mobile-menu-btn {
                display: inline-flex;
            }
        }

        @media (max-width: 768px) {
            .form-card-header,
            .form-card-body {
                padding: 18px;
            }

            .form-actions-bar {
                padding: 16px 18px;
            }
        }

        @media (max-width: 425px) {
            .admin-topbar {
                padding: 12px 14px;
            }

            .page-title {
                font-size: 1.1rem;
            }

            .admin-user-pill span {
                display: none;
            }

            .admin-user-pill {
                padding: 8px 10px;
            }

            .dashboard-content {
                padding: 14px 12px 28px;
            }

            .page-intro-banner {
                padding: 16px;
                border-radius: 12px;
            }

            .form-card {
                border-radius: 12px;
            }

            .form-buttons-group {
                width: 100%;
            }

            .btn-aranoz-primary,
            .btn-aranoz-reset,
            .btn-aranoz-outline {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 375px) {
            .page-title {
                font-size: 1rem;
            }

            .aranoz-breadcrumb {
                font-size: 0.74rem;
            }
        }

        @media (max-width: 320px) {
            .admin-topbar {
                padding: 10px;
                gap: 8px;
            }

            .mobile-menu-btn {
                width: 36px;
                height: 36px;
            }

            .dashboard-content {
                padding: 12px 10px 24px;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleAdminSidebar(false)"></div>

    <div class="mainContainer">
        <aside class="aranoz-sidebar" id="aranozSidebar" aria-label="Admin Sidebar Navigation">
            <div>
                <div class="sidebar-brand">
                    <a href="index.php" class="brand-logo-wrap">
                        <span class="brand-icon-badge">
                            <i class="fa-solid fa-seedling"></i>
                        </span>
                        <div>
                            <h2 class="brand-title">ARANOZ ADMIN</h2>
                            <span class="brand-subtitle">Plant Store Management</span>
                        </div>
                    </a>
                    <button type="button" class="sidebar-close-btn d-lg-none" onclick="toggleAdminSidebar(false)" aria-label="Close navigation">
                        <i class="fa-solid fa-xmark fs-5"></i>
                    </button>
                </div>

                <nav class="sidebar-nav">
                    <ul class="sidebar-menu">
                        <li>
                            <a href="index.php" class="sidebar-link">
                                <i class="fa-solid fa-gauge-high"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="add_product.php" class="sidebar-link active">
                                <i class="fa-solid fa-plus-circle"></i>
                                <span>Add Product</span>
                            </a>
                        </li>
                        <li>
                            <a href="products.php" class="sidebar-link">
                                <i class="fa-solid fa-boxes-stacked"></i>
                                <span>All Products</span>
                            </a>
                        </li>
                        <li>
                            <a href="orders.php" class="sidebar-link">
                                <i class="fa-solid fa-bag-shopping"></i>
                                <span>Customer Orders</span>
                            </a>
                        </li>
                        <li>
                            <a href="customers.php" class="sidebar-link">
                                <i class="fa-solid fa-users"></i>
                                <span>All Customers</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>

            <div class="sidebar-bottom">
                <div class="sidebar-admin-profile">
                    <span class="sidebar-admin-avatar">
                        <i class="fa-solid fa-user-shield"></i>
                    </span>
                    <div class="sidebar-admin-info">
                        <div class="sidebar-admin-name"><?php echo htmlspecialchars($name !== '' ? $name : $mail, ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="sidebar-admin-role">Administrator</div>
                    </div>
                </div>
                <a href="logout.php" class="sidebar-logout-link">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Logout</span>
                </a>
            </div>
        </aside>

        <div class="allContainer">
            <header class="admin-topbar">
                <div class="topbar-left">
                    <button type="button" class="mobile-menu-btn" onclick="toggleAdminSidebar(true)" aria-label="Open navigation">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div class="page-title-wrap">
                        <h1 class="page-title">Add New Product</h1>
                        <ol class="aranoz-breadcrumb">
                            <li><a href="index.php"><i class="fa-solid fa-house me-1"></i>Admin</a></li>
                            <li><i class="fa-solid fa-chevron-right" style="font-size: 0.65rem;"></i></li>
                            <li><a href="products.php">Products</a></li>
                            <li><i class="fa-solid fa-chevron-right" style="font-size: 0.65rem;"></i></li>
                            <li aria-current="page">Add Product</li>
                        </ol>
                    </div>
                </div>

                <div class="topbar-right">
                    <div class="admin-user-pill">
                        <i class="fa-solid fa-leaf"></i>
                        <span><?php echo htmlspecialchars($name !== '' ? $name : $mail, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>
            </header>

            <main class="dashboard-content">
                <div class="page-intro-banner">
                    <div>
                        <h2 class="intro-title">Create Plant Listing</h2>
                        <p class="intro-subtitle">Add a new indoor plant to your Aranoz store catalog with pricing, stock quantity, and product photography.</p>
                    </div>
                    <a href="products.php" class="btn-aranoz-outline">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>Back to All Products</span>
                    </a>
                </div>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success d-flex align-items-center gap-2 rounded-3 border-0 shadow-sm mb-4" role="alert">
                        <i class="fa-solid fa-circle-check"></i>
                        <div><?php echo htmlspecialchars($_GET['success'], ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2 rounded-3 border-0 shadow-sm mb-4" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <div><?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                <?php endif; ?>

                <form action="manage/addproduct.php" method="POST" enctype="multipart/form-data" id="addProductForm">
                    <div class="row g-4">
                        <div class="col-12 col-lg-7">
                            <div class="form-card">
                                <div class="form-card-header">
                                    <span class="form-card-icon">
                                        <i class="fa-solid fa-leaf"></i>
                                    </span>
                                    <div>
                                        <h3 class="form-card-title">Product Information</h3>
                                        <p class="form-card-desc">Enter the botanical title, category, pricing, and inventory details</p>
                                    </div>
                                </div>

                                <div class="form-card-body">
                                    <div class="row g-3">
                                        <div class="col-12 col-md-6">
                                            <label for="title" class="form-label aranoz-label">
                                                <i class="fa-solid fa-tag"></i>
                                                <span>Product Name / Title</span>
                                            </label>
                                            <input type="text" name="title" class="form-control aranoz-control" id="title" placeholder="e.g. Monstera Deliciosa" required>
                                        </div>

                                        <div class="col-12 col-md-6">
                                            <label for="category" class="form-label aranoz-label">
                                                <i class="fa-solid fa-layer-group"></i>
                                                <span>Category</span>
                                            </label>
                                            <select id="category" name="category" class="form-select aranoz-select" required>
                                                <option value="" selected disabled>Select a category</option>
                                                <?php foreach ($categoryOptions as $catId => $catTitle): ?>
                                                    <option value="<?php echo (int)$catId; ?>">
                                                        <?php echo htmlspecialchars($catTitle, ENT_QUOTES, 'UTF-8'); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="col-12 col-md-6">
                                            <label for="price" class="form-label aranoz-label">
                                                <i class="fa-solid fa-indian-rupee-sign"></i>
                                                <span>Price</span>
                                            </label>
                                            <div class="input-group input-group-aranoz">
                                                <span class="input-group-text">₹</span>
                                                <input type="number" name="price" class="form-control aranoz-control" id="price" min="0" step="any" placeholder="0.00" required>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6">
                                            <label for="qty" class="form-label aranoz-label">
                                                <i class="fa-solid fa-cubes"></i>
                                                <span>Quantity / Stock</span>
                                            </label>
                                            <input type="number" name="qty" class="form-control aranoz-control" id="qty" min="0" placeholder="e.g. 25" required>
                                        </div>

                                        <div class="col-12">
                                            <label for="desc" class="form-label aranoz-label">
                                                <i class="fa-solid fa-align-left"></i>
                                                <span>Product Description</span>
                                            </label>
                                            <input type="text" name="desc" class="form-control aranoz-control" id="desc" placeholder="Enter plant care notes, light requirements, and key features" required>
                                            <span class="field-hint">Provide a clear, concise summary displayed to customers on the product page.</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-5">
                            <div class="form-card">
                                <div class="form-card-header">
                                    <span class="form-card-icon">
                                        <i class="fa-solid fa-image"></i>
                                    </span>
                                    <div>
                                        <h3 class="form-card-title">Product Image</h3>
                                        <p class="form-card-desc">Upload a clear, high-resolution plant photo</p>
                                    </div>
                                </div>

                                <div class="form-card-body d-flex flex-column justify-content-between">
                                    <div>
                                        <label for="image" class="form-label aranoz-label">
                                            <i class="fa-solid fa-cloud-arrow-up"></i>
                                            <span>Image File</span>
                                        </label>

                                        <div class="upload-dropzone" id="uploadDropzone">
                                            <input type="file" name="image" class="upload-file-input" id="image" accept="image/*" required>
                                            <div class="upload-icon-circle">
                                                <i class="fa-solid fa-cloud-arrow-up"></i>
                                            </div>
                                            <p class="upload-title">Drag & drop plant image here, or <span>browse</span></p>
                                            <p class="upload-meta">Supported formats: JPG, JPEG, PNG, WEBP<br>Recommended square or portrait framing</p>
                                        </div>

                                        <div class="image-preview-card" id="imagePreviewCard">
                                            <div class="preview-thumb-wrap">
                                                <img src="" alt="Selected plant preview" id="imagePreviewImg">
                                            </div>
                                            <div class="preview-footer">
                                                <div class="preview-file-info">
                                                    <div class="preview-file-name" id="previewFileName"></div>
                                                    <div class="preview-file-size" id="previewFileSize"></div>
                                                </div>
                                                <button type="button" class="btn-clear-image" id="clearImageBtn">
                                                    <i class="fa-solid fa-xmark"></i>
                                                    <span>Remove</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <span class="field-hint mt-3">
                                        <i class="fa-solid fa-circle-info me-1 text-success"></i>
                                        Use a clean, well-lit background so the plant stands out in the store grid.
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions-bar">
                        <div class="form-actions-note">
                            <i class="fa-solid fa-shield-halved"></i>
                            <span>All fields will be saved directly to your Aranoz store inventory.</span>
                        </div>
                        <div class="form-buttons-group">
                            <button type="reset" class="btn-aranoz-reset" id="resetFormBtn">
                                <i class="fa-solid fa-rotate-left"></i>
                                <span>Reset Form</span>
                            </button>
                            <button type="submit" class="btn-aranoz-primary">
                                <i class="fa-solid fa-plus-circle"></i>
                                <span>Add Product</span>
                            </button>
                        </div>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script>
        function toggleAdminSidebar(open) {
            const sidebar = document.getElementById('aranozSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (!sidebar || !backdrop) return;

            if (open) {
                sidebar.classList.add('show');
                backdrop.classList.add('show');
            } else {
                sidebar.classList.remove('show');
                backdrop.classList.remove('show');
            }
        }

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992) {
                toggleAdminSidebar(false);
            }
        });

        (function () {
            const fileInput = document.getElementById('image');
            const dropzone = document.getElementById('uploadDropzone');
            const previewCard = document.getElementById('imagePreviewCard');
            const previewImg = document.getElementById('imagePreviewImg');
            const fileNameEl = document.getElementById('previewFileName');
            const fileSizeEl = document.getElementById('previewFileSize');
            const clearBtn = document.getElementById('clearImageBtn');
            const resetBtn = document.getElementById('resetFormBtn');

            function formatBytes(bytes) {
                if (!bytes) return '0 KB';
                const k = 1024;
                const sizes = ['Bytes', 'KB', 'MB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
            }

            function renderPreview(file) {
                if (!file) {
                    clearPreview();
                    return;
                }
                fileNameEl.textContent = file.name;
                fileSizeEl.textContent = formatBytes(file.size);

                const reader = new FileReader();
                reader.onload = function (e) {
                    previewImg.src = e.target.result;
                    previewCard.classList.add('has-file');
                };
                reader.readAsDataURL(file);
            }

            function clearPreview() {
                fileInput.value = '';
                previewImg.src = '';
                fileNameEl.textContent = '';
                fileSizeEl.textContent = '';
                previewCard.classList.remove('has-file');
            }

            fileInput.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    renderPreview(this.files[0]);
                } else {
                    clearPreview();
                }
            });

            ['dragenter', 'dragover'].forEach(function (evtName) {
                dropzone.addEventListener(evtName, function (e) {
                    e.preventDefault();
                    dropzone.classList.add('dragover');
                });
            });

            ['dragleave', 'drop'].forEach(function (evtName) {
                dropzone.addEventListener(evtName, function (e) {
                    e.preventDefault();
                    dropzone.classList.remove('dragover');
                });
            });

            dropzone.addEventListener('drop', function (e) {
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                    fileInput.files = e.dataTransfer.files;
                    renderPreview(e.dataTransfer.files[0]);
                }
            });

            clearBtn.addEventListener('click', clearPreview);
            resetBtn.addEventListener('click', clearPreview);
        })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
</body>
</html>