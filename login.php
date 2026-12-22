<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require "./includes/head.php";

if (isset($_SESSION['email'])) {
    echo "<script> location.href='/ecommerce'; </script>";
    exit();
}
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --lux-forest: #123D2B;
    --lux-botanical: #285B3D;
    --lux-sage: #A5B89A;
    --lux-ivory: #F8F7F1;
    --lux-white: #FFFFFF;
    --lux-gold: #C6A66B;
    --lux-gold-light: #DFC48E;
    --lux-ink: #12241B;
    --lux-body: #2C3E34;
    --lux-muted: #5A6D62;
    --lux-line: #E2DFD3;
}

.aranoz-luxury-login {
    width: 100%;
    overflow-x: clip;
    background-color: var(--lux-ivory);
    font-family: 'Inter', 'Poppins', sans-serif;
}

.luxury-split-container {
    display: flex;
    min-height: 820px;
    width: 100%;
}

.luxury-botanical-pane {
    position: relative;
    flex: 0 0 55%;
    width: 55%;
    min-height: 760px;
    background-color: var(--lux-forest);
    overflow: hidden;
    display: flex;
    align-items: stretch;
}

.luxury-botanical-photo {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    transform: scale(1.02);
    transition: transform 1.2s cubic-bezier(0.22, 1, 0.36, 1);
    z-index: 0;
}

.luxury-botanical-pane:hover .luxury-botanical-photo {
    transform: scale(1.05);
}

.luxury-botanical-scrim {
    position: absolute;
    inset: 0;
    background:
        linear-gradient(180deg, rgba(18, 61, 43, 0.72) 0%, rgba(18, 61, 43, 0.46) 45%, rgba(12, 36, 25, 0.88) 100%),
        linear-gradient(90deg, rgba(18, 61, 43, 0.52) 0%, rgba(40, 91, 61, 0.25) 100%);
    z-index: 1;
}

.luxury-botanical-border {
    position: absolute;
    inset: 22px;
    border: 1px solid rgba(198, 166, 107, 0.34);
    border-radius: 20px;
    pointer-events: none;
    z-index: 2;
}

.luxury-botanical-content {
    position: relative;
    z-index: 3;
    width: 100%;
    padding: 48px 52px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    color: var(--lux-white);
    animation: luxFadeSlide 0.65s ease both;
}

@keyframes luxFadeSlide {
    from {
        opacity: 0;
        transform: translateY(16px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.luxury-top-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}

.luxury-brand-mark {
    display: inline-flex;
    align-items: center;
    gap: 14px;
    text-decoration: none;
    color: var(--lux-white);
}

.luxury-brand-emblem {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.14);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(198, 166, 107, 0.55);
    color: var(--lux-gold-light);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    box-shadow: 0 10px 24px rgba(0, 0, 0, 0.2);
}

.luxury-brand-name {
    display: block;
    font-family: 'Poppins', sans-serif;
    font-size: 1.25rem;
    font-weight: 700;
    letter-spacing: 2.6px;
    color: var(--lux-white);
    line-height: 1.1;
}

.luxury-brand-sub {
    display: block;
    font-size: 0.75rem;
    letter-spacing: 1.1px;
    text-transform: uppercase;
    color: var(--lux-sage);
    margin-top: 3px;
    font-weight: 600;
}

.luxury-edition-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 999px;
    background: rgba(18, 61, 43, 0.65);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(198, 166, 107, 0.45);
    color: var(--lux-gold-light);
    font-size: 0.78rem;
    font-weight: 600;
    letter-spacing: 0.6px;
    text-transform: uppercase;
}

.luxury-hero-copy {
    max-width: 560px;
    margin: auto 0;
    padding: 36px 0;
}

.luxury-gold-rule {
    width: 58px;
    height: 3px;
    border-radius: 99px;
    background: linear-gradient(90deg, var(--lux-gold) 0%, var(--lux-gold-light) 100%);
    margin-bottom: 20px;
}

.luxury-hero-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: clamp(2.35rem, 3.8vw, 3.55rem);
    font-weight: 700;
    line-height: 1.13;
    letter-spacing: -0.4px;
    color: var(--lux-white);
    margin: 0 0 18px;
    text-shadow: 0 8px 28px rgba(0, 0, 0, 0.32);
}

.luxury-hero-title span {
    font-style: italic;
    color: var(--lux-gold-light);
}

.luxury-hero-desc {
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    font-weight: 400;
    line-height: 1.72;
    color: rgba(248, 247, 241, 0.92);
    margin: 0;
    max-width: 500px;
}

.luxury-glass-footer {
    display: flex;
    align-items: center;
    gap: 24px;
    flex-wrap: wrap;
    padding: 18px 24px;
    border-radius: 16px;
    background: rgba(18, 61, 43, 0.62);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.18);
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.22);
}

.luxury-glass-metric {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.metric-label {
    font-size: 0.72rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    color: var(--lux-sage);
}

.metric-value {
    font-family: 'Poppins', sans-serif;
    font-size: 0.92rem;
    font-weight: 600;
    color: var(--lux-white);
}

.luxury-glass-divider {
    width: 1px;
    height: 32px;
    background-color: rgba(198, 166, 107, 0.35);
}

.luxury-form-pane {
    flex: 1 1 45%;
    width: 45%;
    background-color: var(--lux-ivory);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 52px 44px;
}

.luxury-form-inner {
    width: 100%;
    max-width: 430px;
    background-color: var(--lux-white);
    border: 1px solid var(--lux-line);
    border-radius: 24px;
    padding: 42px 38px;
    box-shadow:
        0 24px 54px rgba(18, 61, 43, 0.08),
        0 2px 8px rgba(18, 61, 43, 0.04);
    animation: luxFadeSlide 0.65s 0.08s ease both;
}

.luxury-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 13px;
    border-radius: 999px;
    background-color: rgba(165, 184, 154, 0.24);
    border: 1px solid rgba(40, 91, 61, 0.18);
    color: var(--lux-botanical);
    font-size: 0.74rem;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: 14px;
}

.luxury-welcome-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: clamp(2rem, 2.8vw, 2.55rem);
    font-weight: 700;
    color: var(--lux-forest);
    line-height: 1.15;
    letter-spacing: -0.3px;
    margin: 0 0 8px;
}

.luxury-welcome-subtitle {
    font-family: 'Inter', sans-serif;
    font-size: 0.95rem;
    font-weight: 500;
    color: var(--lux-muted);
    margin: 0 0 30px;
    line-height: 1.55;
}

.luxury-input-group {
    margin-bottom: 22px;
}

.luxury-label-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 8px;
}

.luxury-label {
    display: block;
    font-family: 'Poppins', sans-serif;
    font-size: 0.83rem;
    font-weight: 600;
    color: var(--lux-ink);
    letter-spacing: 0.2px;
    margin-bottom: 8px;
}

.luxury-label-bar .luxury-label {
    margin-bottom: 0;
}

.luxury-forgot {
    font-family: 'Inter', sans-serif;
    font-size: 0.82rem;
    font-weight: 600;
    color: var(--lux-botanical);
    text-decoration: none;
    transition: color 0.2s ease;
}

.luxury-forgot:hover {
    color: var(--lux-gold);
    text-decoration: underline;
}

.luxury-field-box {
    position: relative;
    display: flex;
    align-items: center;
}

.luxury-field-icon {
    position: absolute;
    left: 16px;
    color: var(--lux-botanical);
    font-size: 0.94rem;
    pointer-events: none;
    transition: color 0.22s ease, transform 0.22s ease;
    z-index: 2;
}

.luxury-input.form-control {
    height: 52px;
    width: 100%;
    border-radius: 14px;
    border: 1.5px solid #D9DDD2;
    background-color: var(--lux-ivory);
    color: var(--lux-ink);
    font-family: 'Inter', sans-serif;
    font-size: 0.94rem;
    font-weight: 500;
    padding: 12px 16px 12px 44px;
    box-shadow: inset 0 1px 2px rgba(18, 61, 43, 0.03);
    transition: border-color 0.22s ease, background-color 0.22s ease, box-shadow 0.22s ease;
}

.luxury-field-box.has-eye .luxury-input.form-control {
    padding-right: 48px;
}

.luxury-input.form-control::placeholder {
    color: #7E8F85;
    font-weight: 400;
}

.luxury-input.form-control:focus {
    background-color: var(--lux-white);
    border-color: var(--lux-forest);
    box-shadow: 0 0 0 4px rgba(40, 91, 61, 0.14);
    outline: none;
}

.luxury-field-box:focus-within .luxury-field-icon {
    color: var(--lux-forest);
    transform: scale(1.06);
}

.luxury-eye-btn {
    position: absolute;
    right: 10px;
    width: 36px;
    height: 36px;
    border: none;
    border-radius: 10px;
    background: transparent;
    color: var(--lux-muted);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background-color 0.2s ease, color 0.2s ease;
    z-index: 2;
}

.luxury-eye-btn:hover {
    background-color: rgba(165, 184, 154, 0.25);
    color: var(--lux-forest);
}

.luxury-meta-row {
    margin-bottom: 26px;
}

.luxury-remember {
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.luxury-checkbox {
    width: 18px;
    height: 18px;
    accent-color: var(--lux-forest);
    border-radius: 5px;
    cursor: pointer;
    margin: 0;
}

.luxury-checkbox-label {
    font-size: 0.88rem;
    font-weight: 500;
    color: var(--lux-body);
    cursor: pointer;
    margin: 0;
}

.luxury-submit-btn.btn_3 {
    position: relative;
    width: 100%;
    height: 54px;
    border: 1px solid rgba(198, 166, 107, 0.45);
    border-radius: 14px;
    background: linear-gradient(135deg, var(--lux-forest) 0%, var(--lux-botanical) 100%);
    color: var(--lux-white);
    font-family: 'Poppins', sans-serif;
    font-size: 0.98rem;
    font-weight: 600;
    letter-spacing: 0.4px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    cursor: pointer;
    box-shadow: 0 14px 28px rgba(18, 61, 43, 0.24);
    transition: transform 0.24s ease, box-shadow 0.24s ease, filter 0.24s ease;
}

.luxury-submit-btn.btn_3:hover {
    transform: translateY(-2px);
    box-shadow: 0 18px 34px rgba(18, 61, 43, 0.32);
    filter: brightness(1.05);
}

.luxury-submit-btn.btn_3:active {
    transform: translateY(0);
}

.luxury-btn-loading {
    display: none;
    align-items: center;
    gap: 8px;
}

.luxury-submit-btn.is-submitting .luxury-btn-label,
.luxury-submit-btn.is-submitting .luxury-btn-arrow {
    display: none;
}

.luxury-submit-btn.is-submitting .luxury-btn-loading {
    display: inline-flex;
}

.luxury-register-cta {
    margin-top: 28px;
    padding-top: 22px;
    border-top: 1px solid var(--lux-line);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    flex-wrap: wrap;
    font-size: 0.9rem;
    color: var(--lux-muted);
}

.luxury-register-link {
    font-family: 'Poppins', sans-serif;
    font-weight: 600;
    color: var(--lux-forest);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-bottom: 1.5px solid var(--lux-gold);
    padding-bottom: 2px;
    transition: color 0.2s ease, border-color 0.2s ease;
}

.luxury-register-link:hover {
    color: var(--lux-botanical);
    border-bottom-color: var(--lux-botanical);
}

@media (max-width: 1199.98px) {
    .luxury-botanical-pane {
        flex: 0 0 52%;
        width: 52%;
    }

    .luxury-form-pane {
        flex: 1 1 48%;
        width: 48%;
        padding: 40px 28px;
    }

    .luxury-botanical-content {
        padding: 36px 34px;
    }
}

@media (max-width: 991.98px) {
    .luxury-split-container {
        flex-direction: column;
        min-height: auto;
    }

    .luxury-botanical-pane,
    .luxury-form-pane {
        flex: none;
        width: 100%;
    }

    .luxury-botanical-pane {
        min-height: 400px;
    }

    .luxury-botanical-content {
        padding: 32px 28px;
        gap: 18px;
    }

    .luxury-hero-copy {
        padding: 12px 0;
    }

    .luxury-form-pane {
        padding: 36px 24px 48px;
    }
}

@media (max-width: 575.98px) {
    .luxury-botanical-pane {
        min-height: 270px;
    }

    .luxury-botanical-border {
        inset: 12px;
        border-radius: 14px;
    }

    .luxury-botanical-content {
        padding: 20px 18px;
        gap: 12px;
    }

    .luxury-brand-emblem {
        width: 38px;
        height: 38px;
        font-size: 1rem;
        border-radius: 10px;
    }

    .luxury-brand-name {
        font-size: 1.02rem;
        letter-spacing: 2px;
    }

    .luxury-edition-badge {
        display: none;
    }

    .luxury-gold-rule {
        width: 42px;
        margin-bottom: 10px;
    }

    .luxury-hero-copy {
        padding: 4px 0;
    }

    .luxury-hero-title {
        font-size: 1.65rem;
        margin-bottom: 8px;
    }

    .luxury-hero-desc {
        font-size: 0.84rem;
        line-height: 1.5;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .luxury-glass-footer {
        display: none;
    }

    .luxury-form-pane {
        padding: 24px 14px 40px;
    }

    .luxury-form-inner {
        padding: 28px 20px;
        border-radius: 18px;
    }

    .luxury-welcome-title {
        font-size: 1.75rem;
    }

    .luxury-input.form-control {
        height: 48px;
    }

    .luxury-submit-btn.btn_3 {
        height: 50px;
    }
}
</style>

<main class="aranoz-luxury-login" id="aranozLuxuryLogin">
    <div class="luxury-split-container">
        <aside class="luxury-botanical-pane" aria-label="Aranoz Botanical Showcase">
            <img src="img/banner2.png"
                 data-fallback-local="img/product/product_8.png"
                 data-fallback-remote="https://images.unsplash.com/photo-1545241047-6083a3684587?auto=format&fit=crop&w=1600&q=85"
                 alt="Lush tropical indoor plants and botanical interior at Aranoz"
                 class="luxury-botanical-photo"
                 id="aranozBotanicalPhoto"
                 loading="eager" />
            <div class="luxury-botanical-scrim" aria-hidden="true"></div>
            <div class="luxury-botanical-border" aria-hidden="true"></div>

            <div class="luxury-botanical-content">
                <div class="luxury-top-row">
                    <a href="index.php" class="luxury-brand-mark">
                        <span class="luxury-brand-emblem">
                            <i class="fas fa-spa"></i>
                        </span>
                        <span class="luxury-brand-text">
                            <span class="luxury-brand-name">ARANOZ</span>
                            <span class="luxury-brand-sub">Atelier Botanical</span>
                        </span>
                    </a>
                    <span class="luxury-edition-badge">
                        <i class="fas fa-leaf"></i> Curated Living
                    </span>
                </div>

                <div class="luxury-hero-copy">
                    <div class="luxury-gold-rule" aria-hidden="true"></div>
                    <h1 class="luxury-hero-title">
                        Bring Nature Into Your <span>Living Space.</span>
                    </h1>
                    <p class="luxury-hero-desc">
                        Hand-selected indoor botanicals, sculptural foliage, and serene green companions cultivated to turn everyday rooms into quiet sanctuaries.
                    </p>
                </div>

                <div class="luxury-glass-footer">
                    <div class="luxury-glass-metric">
                        <span class="metric-label">Nursery Guarantee</span>
                        <span class="metric-value">100% Healthy &amp; Acclimated</span>
                    </div>
                    <div class="luxury-glass-divider" aria-hidden="true"></div>
                    <div class="luxury-glass-metric">
                        <span class="metric-label">Complimentary Shipping</span>
                        <span class="metric-value">Orders Above &#8377;499</span>
                    </div>
                </div>
            </div>
        </aside>

        <section class="luxury-form-pane" aria-label="Sign In Form">
            <div class="luxury-form-inner">
                <div class="luxury-form-header">
                    <span class="luxury-eyebrow">Member Access</span>
                    <h2 class="luxury-welcome-title">Welcome Back</h2>
                    <p class="luxury-welcome-subtitle">Sign in to discover the beauty of nature.</p>
                </div>

                <form class="contact_form luxury-form" id="aranozLoginForm" action="scripts/login_script.php" method="post" novalidate="novalidate">
                    <div class="luxury-input-group p_star">
                        <label for="email" class="luxury-label">Email or Username</label>
                        <div class="luxury-field-box">
                            <i class="fas fa-envelope luxury-field-icon" aria-hidden="true"></i>
                            <input type="text"
                                   class="form-control luxury-input"
                                   id="email"
                                   name="email"
                                   value=""
                                   placeholder="you@example.com"
                                   autocomplete="username email"
                                   required />
                        </div>
                    </div>

                    <div class="luxury-input-group p_star">
                        <div class="luxury-label-bar">
                            <label for="password" class="luxury-label">Password</label>
                            <a class="lost_pass luxury-forgot" href="#">Forgot Password?</a>
                        </div>
                        <div class="luxury-field-box has-eye">
                            <i class="fas fa-lock luxury-field-icon" aria-hidden="true"></i>
                            <input type="password"
                                   class="form-control luxury-input"
                                   id="password"
                                   name="password"
                                   value=""
                                   placeholder="Enter your password"
                                   autocomplete="current-password"
                                   required />
                            <button type="button"
                                    class="luxury-eye-btn"
                                    id="togglePasswordBtn"
                                    aria-label="Show password"
                                    aria-pressed="false">
                                <i class="fas fa-eye" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="luxury-meta-row">
                        <div class="creat_account luxury-remember">
                            <input type="checkbox" id="f-option" name="selector" class="luxury-checkbox" />
                            <label for="f-option" class="luxury-checkbox-label">Remember Me</label>
                        </div>
                    </div>

                    <button type="submit" value="submit" class="btn_3 luxury-submit-btn" id="luxurySubmitBtn">
                        <span class="luxury-btn-label">Sign In</span>
                        <span class="luxury-btn-loading" aria-hidden="true">
                            <i class="fas fa-circle-notch fa-spin"></i> Signing In...
                        </span>
                        <i class="fas fa-arrow-right luxury-btn-arrow" aria-hidden="true"></i>
                    </button>
                </form>

                <div class="luxury-register-cta">
                    <span>New to Aranoz?</span>
                    <a href="register.php" class="luxury-register-link">
                        Create an Account <i class="fas fa-arrow-up-right-from-square"></i>
                    </a>
                </div>
            </div>
        </section>
    </div>
</main>

<?php require "./includes/footer.php"; ?>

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
    "use strict";

    var photoEl = document.getElementById("aranozBotanicalPhoto");
    if (photoEl) {
        var triedLocalFallback = false;
        var triedRemoteFallback = false;

        photoEl.addEventListener("error", function () {
            var localFallback = photoEl.getAttribute("data-fallback-local");
            var remoteFallback = photoEl.getAttribute("data-fallback-remote");

            if (!triedLocalFallback && localFallback) {
                triedLocalFallback = true;
                photoEl.src = localFallback;
                return;
            }

            if (!triedRemoteFallback && remoteFallback) {
                triedRemoteFallback = true;
                photoEl.src = remoteFallback;
            }
        });
    }

    var toggleBtn = document.getElementById("togglePasswordBtn");
    var passwordInput = document.getElementById("password");
    var toggleIcon = document.getElementById("togglePasswordIcon");

    if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener("click", function () {
            var reveal = passwordInput.getAttribute("type") === "password";
            passwordInput.setAttribute("type", reveal ? "text" : "password");
            toggleBtn.setAttribute("aria-pressed", reveal ? "true" : "false");
            toggleBtn.setAttribute("aria-label", reveal ? "Hide password" : "Show password");

            if (toggleIcon) {
                toggleIcon.classList.toggle("fa-eye", !reveal);
                toggleIcon.classList.toggle("fa-eye-slash", reveal);
            }
        });
    }

    var loginForm = document.getElementById("aranozLoginForm");
    var submitBtn = document.getElementById("luxurySubmitBtn");

    if (loginForm && submitBtn) {
        loginForm.addEventListener("submit", function () {
            submitBtn.classList.add("is-submitting");
            submitBtn.setAttribute("disabled", "disabled");
        });
    }
})();
</script>

<script async src="https://www.googletagmanager.com/gtag/js?id=UA-23581568-13"></script>
<script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
        dataLayer.push(arguments);
    }
    gtag('js', new Date());

    gtag('config', 'UA-23581568-13');
</script>
<script defer src="https://static.cloudflareinsights.com/beacon.min.js/vaafb692b2aea4879b33c060e79fe94621666317369993" integrity="sha512-0ahDYl866UMhKuYcW078ScMalXqtFJggm7TmlUtp0UlD4eQk0Ixfnm5ykXKvGJNFjLMoortdseTfsRT8oCfgGA==" data-cf-beacon='{"rayId":"7721ac11f91d3390","token":"cd0b4b3a733644fc843ef0b185f98241","version":"2022.11.3","si":100}'
    crossorigin="anonymous"></script>
</body>

</html>