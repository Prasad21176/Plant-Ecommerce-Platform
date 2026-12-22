<?php
    session_start();
    require "./includes/head.php";

    if (isset($_SESSION['email'])) {
        echo "<script> location.href='/ecommerce'; </script>";
        exit();
    }
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">

<style>
/* ==========================================================================
   Aranoz Plant E-Commerce — Single-File Registration Page Styles
   ========================================================================== */

:root {
    --aranoz-forest: #183D2B;
    --aranoz-primary: #285C3A;
    --aranoz-sage: #E6EEE2;
    --aranoz-bg-light: #F8FAF6;
    --aranoz-white: #FFFFFF;
    --aranoz-text-dark: #222222;
    --aranoz-text-muted: #777777;
    --aranoz-border: #E5EAE3;
    --aranoz-accent: #E98A48;
    --aranoz-botanical-img: url("img/aranoz-botanical-register.jpg");
}

.aranoz-register-page,
.aranoz-register-page * {
    box-sizing: border-box;
}

.aranoz-register-page {
    background-color: var(--aranoz-bg-light);
    font-family: "Inter", "DM Sans", "Poppins", sans-serif;
    color: var(--aranoz-text-dark);
    padding: 40px 16px;
    overflow-x: hidden;
}

.aranoz-register-shell {
    max-width: 1200px;
    margin: 0 auto;
    width: 100%;
}

.aranoz-register-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.08fr);
    background-color: var(--aranoz-white);
    border: 1px solid var(--aranoz-border);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(24, 61, 43, 0.08);
}

/* Left Botanical Visual Section */
.aranoz-botanical-panel {
    position: relative;
    background-color: var(--aranoz-forest);
    background-image:
        radial-gradient(circle at 20% 20%, rgba(233, 138, 72, 0.16), transparent 45%),
        var(--aranoz-botanical-img);
    background-size: cover;
    background-position: center;
    color: var(--aranoz-white);
    padding: 44px 38px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 580px;
}

.aranoz-botanical-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(
        165deg,
        rgba(24, 61, 43, 0.88) 0%,
        rgba(24, 61, 43, 0.72) 55%,
        rgba(15, 39, 28, 0.90) 100%
    );
    z-index: 1;
}

.aranoz-botanical-content {
    position: relative;
    z-index: 2;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 100%;
    gap: 32px;
}

.aranoz-brand-badge {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    width: fit-content;
    padding: 8px 16px 8px 10px;
    border-radius: 999px;
    background-color: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(230, 238, 226, 0.25);
    color: var(--aranoz-white);
    text-decoration: none;
    backdrop-filter: blur(6px);
    transition: background-color 0.2s ease, transform 0.2s ease;
}

.aranoz-brand-badge:hover {
    background-color: rgba(255, 255, 255, 0.2);
    color: var(--aranoz-white);
    text-decoration: none;
    transform: translateY(-1px);
}

.aranoz-leaf-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background-color: var(--aranoz-sage);
    color: var(--aranoz-forest);
}

.aranoz-brand-name {
    font-family: "Poppins", "DM Sans", sans-serif;
    font-weight: 600;
    font-size: 17px;
    letter-spacing: 0.2px;
}

.aranoz-eyebrow {
    display: inline-block;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1.2px;
    color: var(--aranoz-accent);
    margin-bottom: 10px;
}

.aranoz-botanical-copy h1 {
    font-family: "Poppins", "DM Sans", sans-serif;
    font-size: 38px;
    line-height: 1.18;
    font-weight: 700;
    color: var(--aranoz-white);
    margin: 0 0 14px;
}

.aranoz-botanical-copy p {
    font-size: 15px;
    line-height: 1.65;
    color: var(--aranoz-sage);
    margin: 0;
    max-width: 410px;
}

.aranoz-botanical-highlights {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding-top: 20px;
    border-top: 1px solid rgba(230, 238, 226, 0.2);
}

.aranoz-highlight-item {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13.5px;
    color: var(--aranoz-sage);
}

.aranoz-highlight-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background-color: var(--aranoz-accent);
    flex-shrink: 0;
}

/* Right Registration Form Section */
.aranoz-form-panel {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 44px 40px;
    background-color: var(--aranoz-white);
}

.aranoz-form-card {
    width: 100%;
    max-width: 460px;
}

.aranoz-form-header {
    margin-bottom: 24px;
}

.aranoz-form-header h2 {
    font-family: "Poppins", "DM Sans", sans-serif;
    font-size: 30px;
    line-height: 1.25;
    font-weight: 700;
    color: var(--aranoz-forest);
    margin: 0 0 8px;
}

.aranoz-form-header p {
    font-size: 14.5px;
    line-height: 1.55;
    color: var(--aranoz-text-muted);
    margin: 0;
}

.aranoz-register-form {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.aranoz-name-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.aranoz-field-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 0;
}

.aranoz-label {
    font-size: 13px;
    font-weight: 600;
    color: var(--aranoz-text-dark);
    margin: 0;
}

.aranoz-input-wrap {
    position: relative;
    display: flex;
    align-items: center;
    width: 100%;
}

.aranoz-input-icon {
    position: absolute;
    left: 14px;
    color: var(--aranoz-primary);
    font-size: 14px;
    pointer-events: none;
    z-index: 2;
}

.aranoz-register-form .form-control.aranoz-input {
    width: 100%;
    height: 46px;
    padding: 10px 14px 10px 40px;
    font-size: 14.5px;
    font-family: inherit;
    color: var(--aranoz-text-dark);
    background-color: var(--aranoz-bg-light);
    border: 1.5px solid var(--aranoz-border);
    border-radius: 12px;
    box-shadow: none;
    transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
}

.aranoz-register-form .form-control.aranoz-input::placeholder {
    color: #969f94;
}

.aranoz-register-form .form-control.aranoz-input:focus {
    outline: none;
    background-color: var(--aranoz-white);
    border-color: var(--aranoz-primary);
    box-shadow: 0 0 0 4px rgba(40, 92, 58, 0.12);
}

.aranoz-register-form input[type="number"].aranoz-input::-webkit-inner-spin-button,
.aranoz-register-form input[type="number"].aranoz-input::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

.aranoz-register-form input[type="number"].aranoz-input {
    -moz-appearance: textfield;
}

.aranoz-register-form .form-control.aranoz-password-input {
    padding-right: 44px;
}

.aranoz-toggle-password {
    position: absolute;
    right: 6px;
    top: 50%;
    transform: translateY(-50%);
    width: 36px;
    height: 36px;
    border: none;
    background: transparent;
    color: var(--aranoz-text-muted);
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: color 0.2s ease, background-color 0.2s ease;
}

.aranoz-toggle-password:hover,
.aranoz-toggle-password:focus-visible {
    color: var(--aranoz-forest);
    background-color: var(--aranoz-sage);
    outline: none;
}

.aranoz-submit-wrap {
    margin-top: 6px;
}

.aranoz-register-form .btn_3.aranoz-submit-btn {
    width: 100%;
    min-height: 48px;
    padding: 12px 24px;
    border: none;
    border-radius: 12px;
    background-color: var(--aranoz-primary);
    color: var(--aranoz-white);
    font-family: "Poppins", "DM Sans", sans-serif;
    font-size: 15px;
    font-weight: 600;
    letter-spacing: 0.2px;
    cursor: pointer;
    box-shadow: 0 10px 22px rgba(40, 92, 58, 0.22);
    transition: background-color 0.2s ease, transform 0.15s ease, box-shadow 0.2s ease;
}

.aranoz-register-form .btn_3.aranoz-submit-btn:hover {
    background-color: var(--aranoz-forest);
    color: var(--aranoz-white);
    transform: translateY(-1px);
    box-shadow: 0 12px 26px rgba(24, 61, 43, 0.28);
}

.aranoz-register-form .btn_3.aranoz-submit-btn:active {
    transform: translateY(0);
}

.aranoz-auth-footer {
    margin-top: 6px;
    padding-top: 16px;
    border-top: 1px solid var(--aranoz-border);
    text-align: center;
    font-size: 14px;
    color: var(--aranoz-text-muted);
}

.aranoz-login-link {
    color: var(--aranoz-primary);
    font-weight: 600;
    text-decoration: none;
    margin-left: 4px;
    border-bottom: 1px solid transparent;
    transition: color 0.2s ease, border-color 0.2s ease;
}

.aranoz-login-link:hover {
    color: var(--aranoz-accent);
    border-bottom-color: var(--aranoz-accent);
    text-decoration: none;
}

/* ==========================================================================
   Responsive Breakpoints: 1440px, 1366px, 1024px, 768px, 425px, 375px, 320px
   ========================================================================== */

@media (max-width: 1366px) {
    .aranoz-register-shell {
        max-width: 1140px;
    }

    .aranoz-botanical-copy h1 {
        font-size: 35px;
    }
}

@media (max-width: 1024px) {
    .aranoz-register-page {
        padding: 32px 16px;
    }

    .aranoz-botanical-panel,
    .aranoz-form-panel {
        padding: 34px 28px;
    }

    .aranoz-botanical-copy h1 {
        font-size: 31px;
    }
}

@media (max-width: 768px) {
    .aranoz-register-page {
        padding: 24px 14px;
    }

    .aranoz-register-grid {
        grid-template-columns: 1fr;
        border-radius: 20px;
    }

    .aranoz-botanical-panel {
        min-height: auto;
        padding: 30px 24px;
    }

    .aranoz-botanical-content {
        gap: 20px;
    }

    .aranoz-botanical-copy h1 {
        font-size: 28px;
    }

    .aranoz-form-panel {
        padding: 30px 24px;
    }

    .aranoz-form-header h2 {
        font-size: 26px;
    }
}

@media (max-width: 425px) {
    .aranoz-register-page {
        padding: 16px 10px;
    }

    .aranoz-register-grid {
        border-radius: 16px;
    }

    .aranoz-botanical-panel,
    .aranoz-form-panel {
        padding: 22px 16px;
    }

    .aranoz-botanical-copy h1 {
        font-size: 24px;
    }

    .aranoz-botanical-copy p {
        font-size: 14px;
    }

    .aranoz-form-header h2 {
        font-size: 23px;
    }

    .aranoz-name-row {
        grid-template-columns: 1fr;
        gap: 14px;
    }

    .aranoz-register-form .form-control.aranoz-input {
        height: 44px;
        font-size: 14px;
    }
}

@media (max-width: 375px) {
    .aranoz-register-page {
        padding: 14px 8px;
    }

    .aranoz-botanical-panel,
    .aranoz-form-panel {
        padding: 20px 14px;
    }

    .aranoz-botanical-copy h1 {
        font-size: 22px;
    }

    .aranoz-form-header h2 {
        font-size: 21px;
    }
}

@media (max-width: 320px) {
    .aranoz-register-page {
        padding: 12px 6px;
    }

    .aranoz-botanical-panel,
    .aranoz-form-panel {
        padding: 18px 12px;
    }

    .aranoz-brand-badge {
        padding: 6px 12px 6px 8px;
    }

    .aranoz-brand-name {
        font-size: 15px;
    }

    .aranoz-botanical-copy h1 {
        font-size: 20px;
    }

    .aranoz-form-header h2 {
        font-size: 19px;
    }

    .aranoz-register-form .form-control.aranoz-input {
        padding-left: 36px;
        font-size: 13.5px;
    }

    .aranoz-input-icon {
        left: 12px;
        font-size: 13px;
    }
}
</style>

<main class="aranoz-register-page">
    <div class="aranoz-register-shell">
        <div class="aranoz-register-grid">
            <!-- Left Botanical Visual Panel -->
            <aside class="aranoz-botanical-panel" aria-label="Aranoz Botanical Showcase">
                <div class="aranoz-botanical-overlay"></div>
                <div class="aranoz-botanical-content">
                    <a href="/ecommerce" class="aranoz-brand-badge" aria-label="Aranoz Home">
                        <span class="aranoz-leaf-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"></path>
                                <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"></path>
                            </svg>
                        </span>
                        <span class="aranoz-brand-name">Aranoz</span>
                    </a>

                    <div class="aranoz-botanical-copy">
                        <span class="aranoz-eyebrow">Botanical Collection</span>
                        <h1>Grow Your Green Space.</h1>
                        <p>
                            Join Aranoz Plant Store to discover curated indoor greens, planters, and everyday care essentials tailored for calm, living spaces.
                        </p>
                    </div>

                    <div class="aranoz-botanical-highlights">
                        <div class="aranoz-highlight-item">
                            <span class="aranoz-highlight-dot"></span>
                            <span>Healthy, nursery-grown indoor plants</span>
                        </div>
                        <div class="aranoz-highlight-item">
                            <span class="aranoz-highlight-dot"></span>
                            <span>Fast order tracking &amp; saved preferences</span>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Right Registration Form Card -->
            <section class="aranoz-form-panel" aria-labelledby="aranoz-register-heading">
                <div class="aranoz-form-card">
                    <div class="aranoz-form-header">
                        <h2 id="aranoz-register-heading">Create Your Account</h2>
                        <p>Join Aranoz and bring nature closer to your home.</p>
                    </div>

                    <form class="aranoz-register-form contact_form" action="scripts/signup_script.php" method="post">
                        <div class="aranoz-name-row">
                            <div class="aranoz-field-group">
                                <label for="fname" class="aranoz-label">First Name</label>
                                <div class="aranoz-input-wrap">
                                    <i class="fa fa-user aranoz-input-icon" aria-hidden="true"></i>
                                    <input
                                        type="text"
                                        class="form-control aranoz-input"
                                        required
                                        id="fname"
                                        name="fname"
                                        value=""
                                        placeholder="First Name"
                                        autocomplete="given-name"
                                    />
                                </div>
                            </div>

                            <div class="aranoz-field-group">
                                <label for="lname" class="aranoz-label">Last Name</label>
                                <div class="aranoz-input-wrap">
                                    <i class="fa fa-user aranoz-input-icon" aria-hidden="true"></i>
                                    <input
                                        type="text"
                                        class="form-control aranoz-input"
                                        required
                                        id="lname"
                                        name="lname"
                                        value=""
                                        placeholder="Last Name"
                                        autocomplete="family-name"
                                    />
                                </div>
                            </div>
                        </div>

                        <div class="aranoz-field-group">
                            <label for="mobile" class="aranoz-label">Mobile Number</label>
                            <div class="aranoz-input-wrap">
                                <i class="fa fa-phone aranoz-input-icon" aria-hidden="true"></i>
                                <input
                                    type="number"
                                    class="form-control aranoz-input"
                                    required
                                    id="mobile"
                                    name="mobile"
                                    value=""
                                    placeholder="Mobile Number"
                                    autocomplete="tel"
                                />
                            </div>
                        </div>

                        <div class="aranoz-field-group">
                            <label for="email" class="aranoz-label">Email Address</label>
                            <div class="aranoz-input-wrap">
                                <i class="fa fa-envelope aranoz-input-icon" aria-hidden="true"></i>
                                <input
                                    type="email"
                                    class="form-control aranoz-input"
                                    required
                                    id="email"
                                    name="email"
                                    value=""
                                    placeholder="Email Address"
                                    autocomplete="email"
                                />
                            </div>
                        </div>

                        <div class="aranoz-field-group">
                            <label for="password" class="aranoz-label">Password</label>
                            <div class="aranoz-input-wrap aranoz-password-wrap">
                                <i class="fa fa-lock aranoz-input-icon" aria-hidden="true"></i>
                                <input
                                    type="password"
                                    class="form-control aranoz-input aranoz-password-input"
                                    required
                                    id="password"
                                    name="password"
                                    value=""
                                    placeholder="Password"
                                    autocomplete="new-password"
                                />
                                <button
                                    type="button"
                                    class="aranoz-toggle-password"
                                    id="togglePasswordBtn"
                                    aria-label="Show password"
                                    aria-pressed="false"
                                >
                                    <i class="fa fa-eye" id="togglePasswordIcon" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <div class="aranoz-submit-wrap">
                            <button type="submit" value="submit" class="btn_3 aranoz-submit-btn">
                                Create Account
                            </button>
                        </div>

                        <div class="aranoz-auth-footer">
                            <span>Already have an account?</span>
                            <a href="login.php" class="aranoz-login-link">Login</a>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>
</main>

<?php require "./includes/footer.php" ?>

<script src="js/jquery-1.12.1.min.js"></script>
<script src="js/popper.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/jquery.magnific-popup.js"></script>
<script src="js/swiper.min.js"></script>
<script src="js/masonry.pkgd.js"></script>
<script src="js/owl.carousel.min.js"></script>
<script src="js/jquery.nice-select.min.js"></script>
<script src="js/slick.min.js"></script>
<script src="js/jquery.counterup.min.js"></script>
<script src="js/waypoints.min.js"></script>
<script src="js/contact.js"></script>
<script src="js/jquery.ajaxchimp.min.js"></script>
<script src="js/jquery.form.js"></script>
<script src="js/jquery.validate.min.js"></script>
<script src="js/mail-script.js"></script>
<script src="js/stellar.js"></script>
<script src="js/price_rangs.js"></script>
<script src="js/custom.js"></script>

<script>
    (function () {
        var toggleBtn = document.getElementById("togglePasswordBtn");
        var passwordInput = document.getElementById("password");
        var toggleIcon = document.getElementById("togglePasswordIcon");

        if (toggleBtn && passwordInput) {
            toggleBtn.addEventListener("click", function () {
                var isPassword = passwordInput.getAttribute("type") === "password";
                passwordInput.setAttribute("type", isPassword ? "text" : "password");
                toggleBtn.setAttribute("aria-pressed", isPassword ? "true" : "false");
                toggleBtn.setAttribute("aria-label", isPassword ? "Hide password" : "Show password");

                if (toggleIcon) {
                    toggleIcon.classList.toggle("fa-eye", !isPassword);
                    toggleIcon.classList.toggle("fa-eye-slash", isPassword);
                }
            });
        }
    })();
</script>

<script async src="https://www.googletagmanager.com/gtag/js?id=UA-23581568-13"></script>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag() { dataLayer.push(arguments); }
    gtag('js', new Date());
    gtag('config', 'UA-23581568-13');
</script>
<script defer src="https://static.cloudflareinsights.com/beacon.min.js/vaafb692b2aea4879b33c060e79fe94621666317369993" integrity="sha512-0ahDYl866UMhKuYcW078ScMalXqtFJggm7TmlUtp0UlD4eQk0Ixfnm5ykXKvGJNFjLMoortdseTfsRT8oCfgGA==" data-cf-beacon='{"rayId":"7721ac11f91d3390","token":"cd0b4b3a733644fc843ef0b185f98241","version":"2022.11.3","si":100}' crossorigin="anonymous"></script>
</body>

</html>