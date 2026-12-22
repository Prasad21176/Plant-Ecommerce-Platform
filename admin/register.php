<?php require "includes/conn.php" ?>
<?php require "includes/header.php";

require 'includes/conn.php';

session_start();

if (isset($_SESSION['admin_email'])) {
    echo "<script> location.href='/ecommerce/admin'; </script>";
    exit();
}

$signupError = '';
if (isset($_GET['error']) && trim($_GET['error']) !== '') {
    $signupError = trim($_GET['error']);
} elseif (isset($_SESSION['signup_error']) && trim($_SESSION['signup_error']) !== '') {
    $signupError = trim($_SESSION['signup_error']);
    unset($_SESSION['signup_error']);
}

$signupSuccess = '';
if (isset($_GET['success']) && trim($_GET['success']) !== '') {
    $signupSuccess = trim($_GET['success']);
} elseif (isset($_SESSION['signup_success']) && trim($_SESSION['signup_success']) !== '') {
    $signupSuccess = trim($_SESSION['signup_success']);
    unset($_SESSION['signup_success']);
}

$loginUrl = 'login.php';
if (!file_exists('login.php') && file_exists('../login.php')) {
    $loginUrl = '../login.php';
}

$brandVisualPath = '';
$candidateImages = [
    '../img/login-plant.jpg',
    '../img/login-plant.png',
    '../img/banner_img.png',
    '../img/banner_img.jpg'
];
foreach ($candidateImages as $imgCandidate) {
    if (file_exists($imgCandidate)) {
        $brandVisualPath = $imgCandidate;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Aranoz Plant Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Poppins', 'Inter', sans-serif;
            color: var(--aranoz-text);
        }

        .allContainer {
            min-height: 100vh;
            width: 100%;
            background-color: var(--aranoz-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 18px;
        }

        .aranoz-auth-shell {
            width: 100%;
            max-width: 1060px;
            background-color: var(--aranoz-white);
            border: 1px solid var(--aranoz-border);
            border-radius: 20px;
            box-shadow: 0 14px 36px rgba(24, 61, 43, 0.08);
            overflow: hidden;
            display: grid;
            grid-template-columns: 1fr 1.12fr;
        }

        /* Left Section: Botanical Branding & Visual */
        .aranoz-brand-panel {
            background-color: var(--aranoz-forest);
            color: var(--aranoz-white);
            padding: 40px 36px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 24px;
        }

        .aranoz-brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background-color: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(230, 238, 226, 0.22);
            color: var(--aranoz-sage);
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 600;
            letter-spacing: 0.3px;
            width: fit-content;
        }

        .aranoz-brand-badge i {
            color: var(--aranoz-accent);
        }

        .aranoz-brand-heading {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--aranoz-white);
            line-height: 1.22;
            margin: 16px 0 12px;
        }

        .aranoz-brand-copy {
            font-size: 0.94rem;
            color: rgba(230, 238, 226, 0.85);
            line-height: 1.6;
            margin: 0;
        }

        .aranoz-plant-frame {
            margin-top: 20px;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid rgba(230, 238, 226, 0.18);
            background-color: var(--aranoz-primary);
            padding: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 165px;
        }

        .aranoz-plant-frame img {
            max-width: 100%;
            max-height: 180px;
            width: auto;
            height: auto;
            object-fit: contain;
            border-radius: 10px;
            display: block;
        }

        .aranoz-plant-emblem {
            display: flex;
            align-items: center;
            gap: 14px;
            color: var(--aranoz-white);
        }

        .aranoz-plant-emblem-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            background-color: var(--aranoz-sage);
            color: var(--aranoz-forest);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            flex-shrink: 0;
        }

        .aranoz-plant-emblem-title {
            font-size: 0.96rem;
            font-weight: 600;
            color: var(--aranoz-white);
            margin: 0 0 3px;
        }

        .aranoz-plant-emblem-sub {
            font-size: 0.8rem;
            color: rgba(230, 238, 226, 0.78);
            margin: 0;
        }

        .aranoz-brand-footer {
            font-size: 0.8rem;
            color: rgba(230, 238, 226, 0.7);
            border-top: 1px solid rgba(255, 255, 255, 0.12);
            padding-top: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Right Section: Registration Form */
        .aranoz-form-panel {
            padding: 40px 38px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background-color: var(--aranoz-white);
        }

        .aranoz-form-header {
            margin-bottom: 22px;
        }

        .aranoz-form-title {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--aranoz-forest);
            margin: 0 0 6px;
        }

        .aranoz-form-subtitle {
            font-size: 0.89rem;
            color: var(--aranoz-muted);
            margin: 0;
        }

        .aranoz-alert-error {
            background-color: #fff5f5;
            border: 1px solid #f5c2c7;
            color: #b42318;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 0.86rem;
            font-weight: 500;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .aranoz-alert-success {
            background-color: #e9f6ee;
            border: 1px solid #b6dfc5;
            color: var(--aranoz-forest);
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 0.86rem;
            font-weight: 500;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .aranoz-field-group {
            margin-bottom: 16px;
        }

        .aranoz-label {
            display: block;
            font-size: 0.84rem;
            font-weight: 600;
            color: var(--aranoz-text);
            margin-bottom: 6px;
        }

        .aranoz-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .aranoz-input-icon {
            position: absolute;
            left: 14px;
            color: var(--aranoz-primary);
            font-size: 0.9rem;
            pointer-events: none;
        }

        .aranoz-form-control {
            width: 100%;
            height: 45px;
            padding: 10px 42px 10px 42px;
            font-size: 0.9rem;
            color: var(--aranoz-text);
            background-color: var(--aranoz-bg);
            border: 1px solid var(--aranoz-border);
            border-radius: 12px;
            transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
        }

        .aranoz-form-control:not(.has-toggle) {
            padding-right: 14px;
        }

        .aranoz-form-control:focus {
            outline: none;
            background-color: var(--aranoz-white);
            border-color: var(--aranoz-primary);
            box-shadow: 0 0 0 3px rgba(40, 92, 58, 0.14);
        }

        .aranoz-toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: var(--aranoz-muted);
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: color 0.2s ease, background-color 0.2s ease;
        }

        .aranoz-toggle-password:hover {
            color: var(--aranoz-forest);
            background-color: var(--aranoz-sage);
        }

        .aranoz-btn-register {
            width: 100%;
            height: 48px;
            margin-top: 6px;
            background-color: var(--aranoz-primary);
            border: 1px solid var(--aranoz-primary);
            border-radius: 12px;
            color: var(--aranoz-white);
            font-family: 'Poppins', 'Inter', sans-serif;
            font-size: 0.95rem;
            font-weight: 600;
            letter-spacing: 0.3px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }

        .aranoz-btn-register:hover {
            background-color: var(--aranoz-forest);
            border-color: var(--aranoz-forest);
            color: var(--aranoz-white);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(24, 61, 43, 0.2);
        }

        .aranoz-btn-register:active {
            transform: translateY(0);
        }

        .aranoz-login-prompt {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid var(--aranoz-border);
            text-align: center;
            font-size: 0.88rem;
            color: var(--aranoz-muted);
        }

        .aranoz-inline-link {
            color: var(--aranoz-primary);
            font-weight: 600;
            text-decoration: none;
        }

        .aranoz-inline-link:hover {
            color: var(--aranoz-forest);
            text-decoration: underline;
        }

        /* Responsive Breakpoints */
        @media (max-width: 1024px) {
            .aranoz-auth-shell {
                max-width: 960px;
            }

            .aranoz-brand-panel,
            .aranoz-form-panel {
                padding: 32px 28px;
            }
        }

        @media (max-width: 991.98px) {
            .aranoz-auth-shell {
                grid-template-columns: 1fr;
                max-width: 540px;
            }

            .aranoz-brand-panel {
                padding: 26px 24px;
            }

            .aranoz-plant-frame {
                min-height: 115px;
                padding: 12px;
            }

            .aranoz-form-panel {
                padding: 30px 24px;
            }
        }

        @media (max-width: 425px) {
            .allContainer {
                padding: 16px 12px;
            }

            .aranoz-auth-shell {
                border-radius: 16px;
            }

            .aranoz-brand-panel,
            .aranoz-form-panel {
                padding: 22px 18px;
            }

            .aranoz-brand-heading {
                font-size: 1.42rem;
            }

            .aranoz-form-title {
                font-size: 1.38rem;
            }
        }

        @media (max-width: 375px) {
            .aranoz-brand-heading {
                font-size: 1.3rem;
            }

            .aranoz-form-title {
                font-size: 1.26rem;
            }

            .aranoz-form-control {
                font-size: 0.88rem;
            }
        }

        @media (max-width: 320px) {
            .allContainer {
                padding: 12px 10px;
            }

            .aranoz-brand-panel,
            .aranoz-form-panel {
                padding: 20px 14px;
            }

            .aranoz-btn-register {
                font-size: 0.88rem;
            }
        }
    </style>
</head>
<body>
    <div class="allContainer">
        <div class="aranoz-auth-shell">
            <!-- Left Section: Botanical Branding & Visual -->
            <div class="aranoz-brand-panel">
                <div>
                    <div class="aranoz-brand-badge">
                        <i class="fa-solid fa-seedling"></i>
                        <span>Aranoz Plant Store</span>
                    </div>
                    <h2 class="aranoz-brand-heading">Grow Your Botanical Collection With Us</h2>
                    <p class="aranoz-brand-copy">
                        Create your Aranoz account to discover healthy indoor plants, track your orders, and bring natural calm into your home.
                    </p>

                    <div class="aranoz-plant-frame">
                        <?php if ($brandVisualPath !== ''): ?>
                            <img src="<?php echo htmlspecialchars($brandVisualPath, ENT_QUOTES, 'UTF-8'); ?>" alt="Aranoz Plant Store Botanical Showcase">
                        <?php else: ?>
                            <div class="aranoz-plant-emblem">
                                <span class="aranoz-plant-emblem-icon">
                                    <i class="fa-solid fa-leaf"></i>
                                </span>
                                <div>
                                    <p class="aranoz-plant-emblem-title">Aranoz Plant Store</p>
                                    <p class="aranoz-plant-emblem-sub">Fresh foliage &amp; simple account setup</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="aranoz-brand-footer">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>Protected registration flow for Aranoz</span>
                </div>
            </div>

            <!-- Right Section: Registration Form -->
            <div class="aranoz-form-panel">
                <div class="aranoz-form-header">
                    <h1 class="aranoz-form-title">Create Account</h1>
                    <p class="aranoz-form-subtitle">Enter your details to register your account.</p>
                </div>

                <?php if ($signupSuccess !== ''): ?>
                    <div class="aranoz-alert-success" role="status">
                        <i class="fa-solid fa-circle-check"></i>
                        <span><?php echo htmlspecialchars($signupSuccess, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($signupError !== ''): ?>
                    <div class="aranoz-alert-error" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?php echo htmlspecialchars($signupError, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                <?php endif; ?>

                <form action="scripts/signup_script.php" method="POST">
                    <div class="aranoz-field-group">
                        <label for="name" class="aranoz-label">Name</label>
                        <div class="aranoz-input-wrap">
                            <i class="fa-solid fa-user aranoz-input-icon"></i>
                            <input type="text" name="name" class="aranoz-form-control has-toggle" id="name" placeholder="Enter your name" required>
                        </div>
                    </div>

                    <div class="aranoz-field-group">
                        <label for="mobile" class="aranoz-label">Mobile</label>
                        <div class="aranoz-input-wrap">
                            <i class="fa-solid fa-phone aranoz-input-icon"></i>
                            <input type="number" name="mobile" class="aranoz-form-control has-toggle" id="mobile" placeholder="Enter your mobile number" required>
                        </div>
                    </div>

                    <div class="aranoz-field-group">
                        <label for="email" class="aranoz-label">Email</label>
                        <div class="aranoz-input-wrap">
                            <i class="fa-solid fa-envelope aranoz-input-icon"></i>
                            <input type="text" name="email" class="aranoz-form-control has-toggle" id="email" placeholder="Enter your email address" required>
                        </div>
                    </div>

                    <div class="aranoz-field-group">
                        <label for="password" class="aranoz-label">Password</label>
                        <div class="aranoz-input-wrap">
                            <i class="fa-solid fa-lock aranoz-input-icon"></i>
                            <input type="password" name="password" class="aranoz-form-control" id="password" placeholder="Create a password" required>
                            <button type="button" class="aranoz-toggle-password" id="toggleRegisterPasswordBtn" aria-label="Show or hide password" title="Show or hide password">
                                <i class="fa-solid fa-eye" id="toggleRegisterPasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="aranoz-btn-register">
                        <i class="fa-solid fa-user-plus"></i>
                        <span>Register</span>
                    </button>

                    <div class="aranoz-login-prompt">
                        <span>Already have an account?</span>
                        <a href="<?php echo htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8'); ?>" class="aranoz-inline-link ms-1">Login</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const toggleBtn = document.getElementById('toggleRegisterPasswordBtn');
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleRegisterPasswordIcon');

            if (toggleBtn && passwordInput && toggleIcon) {
                toggleBtn.addEventListener('click', function () {
                    const isHidden = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isHidden ? 'text' : 'password');
                    toggleIcon.classList.toggle('fa-eye', !isHidden);
                    toggleIcon.classList.toggle('fa-eye-slash', isHidden);
                });
            }
        })();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
</body>
</html>