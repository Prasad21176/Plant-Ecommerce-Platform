<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['aranoz_contact_csrf'])) {
    $_SESSION['aranoz_contact_csrf'] = bin2hex(random_bytes(32));
}

$contactAddressTitle = 'Noida, India.';
$contactAddressLine  = 'Jaypee Institute Of Information Technology';
$contactPhoneDisplay = '00 (440) 9865 5692';
$contactPhoneHref    = 'tel:0044098655692';
$contactEmail        = 'support@aranoz.example';
$contactHours        = 'Mon to Fri 9am to 6pm';

require "./includes/head.php";
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --arz-forest: #164B38;
    --arz-emerald: #0E3A2B;
    --arz-mint-tint: #EFF7F3;
    --arz-ivory: #F8F7F1;
    --arz-beige: #EFECE4;
    --arz-white: #FFFFFF;
    --arz-ink: #13241D;
    --arz-muted: #5A6B62;
    --arz-border: #DFE7E2;
    --arz-gold: #C6A66B;
}

html {
    scroll-behavior: smooth;
}

.arz-contact-shell {
    background-color: var(--arz-ivory);
    font-family: 'Inter', 'Poppins', sans-serif;
    color: var(--arz-ink);
    overflow-x: hidden;
}

/* Hero Section */
.arz-hero {
    background: linear-gradient(145deg, var(--arz-forest) 0%, var(--arz-emerald) 100%);
    color: var(--arz-white);
    padding: 72px 0 64px;
    border-bottom: 1px solid rgba(198, 166, 107, 0.35);
}

.arz-hero-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-family: 'Poppins', sans-serif;
    font-size: 0.74rem;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: #E7D2A7;
    margin-bottom: 12px;
}

.arz-hero h1 {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: clamp(2.2rem, 4.2vw, 3.2rem);
    font-weight: 700;
    color: var(--arz-white);
    margin: 0 0 14px;
    line-height: 1.15;
}

.arz-hero-sub {
    max-width: 660px;
    margin: 0 auto 22px;
    font-size: 1rem;
    line-height: 1.65;
    color: rgba(255, 255, 255, 0.88);
}

.arz-crumb {
    font-size: 0.85rem;
    color: rgba(255, 255, 255, 0.75);
}

.arz-crumb a {
    color: #E7D2A7;
    text-decoration: none;
    font-weight: 600;
}

.arz-crumb a:hover {
    color: var(--arz-white);
    text-decoration: underline;
}

/* Shared Section Spacing & Reveal */
.arz-section-pad {
    padding: 56px 0;
}

.arz-reveal {
    opacity: 0;
    transform: translateY(14px);
    transition: opacity 0.45s ease, transform 0.45s ease;
}

.arz-reveal.is-visible {
    opacity: 1;
    transform: translateY(0);
}

/* 4 Contact Info Cards */
.arz-info-grid {
    margin-top: -32px;
    position: relative;
    z-index: 2;
}

.arz-info-card {
    height: 100%;
    background-color: var(--arz-white);
    border: 1px solid var(--arz-border);
    border-radius: 20px;
    padding: 24px 22px;
    box-shadow: 0 14px 32px rgba(22, 75, 56, 0.06);
    transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
}

.arz-info-card:hover {
    transform: translateY(-3px);
    border-color: rgba(22, 75, 56, 0.35);
    box-shadow: 0 18px 36px rgba(22, 75, 56, 0.09);
}

.arz-icon-badge {
    width: 46px;
    height: 46px;
    border-radius: 13px;
    background-color: var(--arz-mint-tint);
    border: 1px solid rgba(22, 75, 56, 0.18);
    color: var(--arz-forest);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 16px;
}

.arz-info-card h2 {
    font-family: 'Poppins', sans-serif;
    font-size: 1rem;
    font-weight: 700;
    color: var(--arz-forest);
    margin: 0 0 6px;
}

.arz-info-desc {
    font-size: 0.82rem;
    color: var(--arz-muted);
    margin: 0 0 10px;
}

.arz-info-primary {
    font-size: 0.92rem;
    font-weight: 600;
    color: var(--arz-ink);
    margin: 0 0 4px;
    word-break: break-word;
}

.arz-info-primary a {
    color: var(--arz-forest);
    text-decoration: none;
}

.arz-info-primary a:hover {
    text-decoration: underline;
}

.arz-info-secondary {
    font-size: 0.84rem;
    color: var(--arz-muted);
    margin: 0;
}

/* Form & Location Cards */
.arz-panel {
    background-color: var(--arz-white);
    border: 1px solid var(--arz-border);
    border-radius: 24px;
    padding: 32px;
    box-shadow: 0 14px 34px rgba(22, 75, 56, 0.06);
}

.arz-heading-serif {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: clamp(1.6rem, 2.6vw, 2.05rem);
    font-weight: 700;
    color: var(--arz-forest);
    margin: 0 0 6px;
}

.arz-subcopy {
    color: var(--arz-muted);
    font-size: 0.92rem;
    margin: 0 0 22px;
}

.arz-field-label {
    display: block;
    font-family: 'Poppins', sans-serif;
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--arz-forest);
    margin-bottom: 6px;
}

.arz-req {
    color: #9E2A2B;
    font-weight: 700;
}

.arz-control {
    width: 100%;
    border: 1.5px solid var(--arz-border);
    background-color: var(--arz-ivory);
    border-radius: 14px;
    padding: 12px 15px;
    font-size: 0.92rem;
    color: var(--arz-ink);
    transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
}

.arz-control:focus {
    outline: none;
    border-color: var(--arz-forest);
    background-color: var(--arz-white);
    box-shadow: 0 0 0 4px rgba(22, 75, 56, 0.1);
}

.arz-control.is-invalid {
    border-color: #B42318;
    background-color: #FFF8F7;
}

.arz-err-msg {
    display: none;
    color: #B42318;
    font-size: 0.78rem;
    font-weight: 500;
    margin-top: 5px;
}

.arz-err-msg.is-visible {
    display: block;
}

.arz-btn-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    min-height: 50px;
    padding: 13px 28px;
    border-radius: 14px;
    border: 1px solid rgba(198, 166, 107, 0.55);
    background: linear-gradient(135deg, var(--arz-forest) 0%, var(--arz-emerald) 100%);
    color: var(--arz-white);
    font-family: 'Poppins', sans-serif;
    font-size: 0.88rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    cursor: pointer;
    box-shadow: 0 12px 24px rgba(22, 75, 56, 0.22);
    transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
}

.arz-btn-primary:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 16px 30px rgba(22, 75, 56, 0.3);
    filter: brightness(1.04);
}

.arz-btn-primary:disabled {
    opacity: 0.7;
    cursor: not-allowed;
}

.arz-spinner {
    width: 16px;
    height: 16px;
    border: 2px solid rgba(255, 255, 255, 0.35);
    border-top-color: #FFFFFF;
    border-radius: 50%;
    display: none;
    animation: arzSpin 0.75s linear infinite;
}

.arz-btn-primary.is-loading .arz-spinner {
    display: inline-block;
}

@keyframes arzSpin {
    to { transform: rotate(360deg); }
}

.arz-alert-box {
    display: none;
    border-radius: 14px;
    padding: 14px 16px;
    margin-bottom: 20px;
    font-size: 0.88rem;
    font-weight: 500;
}

.arz-alert-box.is-visible {
    display: block;
}

.arz-alert-success {
    background-color: var(--arz-mint-tint);
    border: 1px solid rgba(22, 75, 56, 0.3);
    color: var(--arz-forest);
}

.arz-alert-error {
    background-color: #FEF3F2;
    border: 1px solid rgba(180, 35, 24, 0.3);
    color: #B42318;
}

/* Location Card */
.arz-loc-frame {
    background-color: var(--arz-beige);
    border: 1px solid var(--arz-border);
    border-radius: 18px;
    padding: 22px;
}

.arz-dir-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-family: 'Poppins', sans-serif;
    font-size: 0.84rem;
    font-weight: 600;
    color: var(--arz-forest);
    text-decoration: none;
    padding: 10px 16px;
    border-radius: 12px;
    background-color: var(--arz-white);
    border: 1px solid rgba(22, 75, 56, 0.25);
    transition: background-color 0.18s ease, color 0.18s ease;
}

.arz-dir-link:hover {
    background-color: var(--arz-forest);
    color: var(--arz-white);
}

/* Customer Support 3 Cards */
.arz-support-card {
    height: 100%;
    background-color: var(--arz-white);
    border: 1px solid var(--arz-border);
    border-radius: 20px;
    padding: 24px;
    box-shadow: 0 12px 28px rgba(22, 75, 56, 0.05);
    transition: transform 0.2s ease, border-color 0.2s ease;
}

.arz-support-card:hover {
    transform: translateY(-3px);
    border-color: rgba(22, 75, 56, 0.35);
}

.arz-support-card h3 {
    font-family: 'Poppins', sans-serif;
    font-size: 1.02rem;
    font-weight: 700;
    color: var(--arz-forest);
    margin: 0 0 8px;
}

.arz-support-card p {
    font-size: 0.88rem;
    color: var(--arz-muted);
    line-height: 1.55;
    margin: 0 0 14px;
}

.arz-text-link {
    font-family: 'Poppins', sans-serif;
    font-size: 0.84rem;
    font-weight: 600;
    color: var(--arz-forest);
    text-decoration: none;
}

.arz-text-link:hover {
    text-decoration: underline;
}

/* FAQ Accordion */
.arz-faq-item {
    background-color: var(--arz-white);
    border: 1px solid var(--arz-border);
    border-radius: 16px;
    margin-bottom: 12px;
    overflow: hidden;
}

.arz-faq-trigger {
    width: 100%;
    background: transparent;
    border: 0;
    padding: 18px 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    text-align: left;
    font-family: 'Poppins', sans-serif;
    font-size: 0.94rem;
    font-weight: 600;
    color: var(--arz-forest);
    cursor: pointer;
}

.arz-faq-chevron {
    transition: transform 0.2s ease;
    flex-shrink: 0;
}

.arz-faq-trigger[aria-expanded="true"] .arz-faq-chevron {
    transform: rotate(180deg);
}

.arz-faq-panel {
    display: none;
    padding: 0 22px 18px;
    font-size: 0.89rem;
    line-height: 1.6;
    color: var(--arz-muted);
}

.arz-faq-panel.is-open {
    display: block;
}

/* Final CTA */
.arz-final-cta {
    background: linear-gradient(135deg, var(--arz-forest) 0%, var(--arz-emerald) 100%);
    color: var(--arz-white);
    border-radius: 26px;
    padding: 48px 32px;
    text-align: center;
    border: 1px solid rgba(198, 166, 107, 0.4);
    box-shadow: 0 18px 40px rgba(22, 75, 56, 0.16);
}

.arz-final-cta h2 {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: clamp(1.8rem, 3.2vw, 2.5rem);
    font-weight: 700;
    color: var(--arz-white);
    margin: 0 0 10px;
}

.arz-final-cta p {
    max-width: 620px;
    margin: 0 auto 24px;
    color: rgba(255, 255, 255, 0.88);
    font-size: 0.96rem;
    line-height: 1.6;
}

.arz-cta-light-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 14px 28px;
    border-radius: 14px;
    background-color: var(--arz-white);
    color: var(--arz-forest);
    font-family: 'Poppins', sans-serif;
    font-size: 0.88rem;
    font-weight: 700;
    letter-spacing: 0.03em;
    text-decoration: none;
    transition: transform 0.18s ease, background-color 0.18s ease;
}

.arz-cta-light-btn:hover {
    transform: translateY(-2px);
    background-color: var(--arz-ivory);
    color: var(--arz-emerald);
}

@media (max-width: 767.98px) {
    .arz-hero {
        padding: 52px 0 48px;
    }
    .arz-panel,
    .arz-final-cta {
        padding: 22px 18px;
        border-radius: 18px;
    }
    .arz-btn-primary,
    .arz-cta-light-btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<main class="arz-contact-shell">
  <!-- 1. Hero Section -->
  <section class="arz-hero" aria-label="Contact Hero">
    <div class="container text-center">
      <div class="arz-hero-eyebrow">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M12 3C7.5 3 4 6.5 4 11c0 5.5 8 10 8 10s8-4.5 8-10c0-4.5-3.5-8-8-8Z"/>
        </svg>
        <span>ARANOZ CONCIERGE</span>
      </div>
      <h1>Let's Connect</h1>
      <p class="arz-hero-sub">We're here to help you. Have a question, need assistance, or simply want to get in touch? We'd love to hear from you.</p>
      <div class="arz-crumb">
        <a href="index.php">Home</a>
        <span class="mx-2">/</span>
        <span>Contact Us</span>
      </div>
    </div>
  </section>

  <!-- 2. Four Contact Information Cards -->
  <section class="arz-info-grid" aria-label="Contact Information">
    <div class="container">
      <div class="row g-4">
        <div class="col-sm-6 col-lg-3">
          <article class="arz-info-card arz-reveal">
            <span class="arz-icon-badge" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12Z"/><circle cx="12" cy="9" r="2.5"/>
              </svg>
            </span>
            <h2>Visit Our Store</h2>
            <p class="arz-info-desc">Find us and experience ARANOZ.</p>
            <p class="arz-info-primary"><?php echo htmlspecialchars($contactAddressTitle, ENT_QUOTES, 'UTF-8'); ?></p>
            <p class="arz-info-secondary"><?php echo htmlspecialchars($contactAddressLine, ENT_QUOTES, 'UTF-8'); ?></p>
          </article>
        </div>

        <div class="col-sm-6 col-lg-3">
          <article class="arz-info-card arz-reveal">
            <span class="arz-icon-badge" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92Z"/>
              </svg>
            </span>
            <h2>Call Our Team</h2>
            <p class="arz-info-desc">Speak directly with our support team.</p>
            <p class="arz-info-primary">
              <a href="<?php echo htmlspecialchars($contactPhoneHref, ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars($contactPhoneDisplay, ENT_QUOTES, 'UTF-8'); ?>
              </a>
            </p>
            <p class="arz-info-secondary"><?php echo htmlspecialchars($contactHours, ENT_QUOTES, 'UTF-8'); ?></p>
          </article>
        </div>

        <div class="col-sm-6 col-lg-3">
          <article class="arz-info-card arz-reveal">
            <span class="arz-icon-badge" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
              </svg>
            </span>
            <h2>Email Support</h2>
            <p class="arz-info-desc">Send us your query anytime!</p>
            <p class="arz-info-primary">
              <a href="mailto:<?php echo htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8'); ?>
              </a>
            </p>
            <p class="arz-info-secondary">Direct inquiry response</p>
          </article>
        </div>

        <div class="col-sm-6 col-lg-3">
          <article class="arz-info-card arz-reveal">
            <span class="arz-icon-badge" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>
              </svg>
            </span>
            <h2>Business Hours</h2>
            <p class="arz-info-desc">Scheduled support availability.</p>
            <p class="arz-info-primary"><?php echo htmlspecialchars($contactHours, ENT_QUOTES, 'UTF-8'); ?></p>
            <p class="arz-info-secondary">Closed weekends unless stated</p>
          </article>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. Contact Form & Location Section -->
  <section class="arz-section-pad" aria-label="Contact Form and Location">
    <div class="container">
      <div class="row g-4">
        <div class="col-lg-7">
          <div class="arz-panel arz-reveal">
            <h2 class="arz-heading-serif">Send Us a Message</h2>
            <p class="arz-subcopy">Have something on your mind? Tell us how we can help.</p>

            <div id="arzFormBanner" class="arz-alert-box" role="alert" aria-live="polite"></div>

            <form class="form-contact contact_form" action="contact_process.php" method="post" id="contactForm" novalidate>
              <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['aranoz_contact_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
              <input type="text" name="website_hp" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;opacity:0;">

              <div class="row g-3">
                <div class="col-sm-6">
                  <label for="name" class="arz-field-label">Full Name <span class="arz-req">*</span></label>
                  <input class="arz-control" name="name" id="name" type="text" placeholder="Enter your full name" required>
                  <div class="arz-err-msg" id="err-name">Please enter your full name.</div>
                </div>

                <div class="col-sm-6">
                  <label for="email" class="arz-field-label">Email Address <span class="arz-req">*</span></label>
                  <input class="arz-control" name="email" id="email" type="email" placeholder="you@example.com" required>
                  <div class="arz-err-msg" id="err-email">Please enter a valid email address.</div>
                </div>

                <div class="col-sm-6">
                  <label for="phone" class="arz-field-label">Phone Number</label>
                  <input class="arz-control" name="phone" id="phone" type="tel" placeholder="+91 98765 43210">
                  <div class="arz-err-msg" id="err-phone">Please enter a valid phone number.</div>
                </div>

                <div class="col-sm-6">
                  <label for="subject" class="arz-field-label">Subject <span class="arz-req">*</span></label>
                  <input class="arz-control" name="subject" id="subject" type="text" placeholder="How can we help?" required>
                  <div class="arz-err-msg" id="err-subject">Please enter a subject.</div>
                </div>

                <div class="col-12">
                  <label for="message" class="arz-field-label">Message <span class="arz-req">*</span></label>
                  <textarea class="arz-control" name="message" id="message" rows="6" placeholder="Write your message here..." required></textarea>
                  <div class="arz-err-msg" id="err-message">Please enter your message.</div>
                </div>

                <div class="col-12 pt-2">
                  <button type="submit" id="arzContactSubmit" class="arz-btn-primary button-contactForm">
                    <span class="arz-spinner" aria-hidden="true"></span>
                    <span id="arzContactBtnText">SEND MESSAGE</span>
                    <span aria-hidden="true">&rarr;</span>
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="arz-panel arz-reveal h-100 d-flex flex-column justify-content-between">
            <div>
              <h2 class="arz-heading-serif">Find Us Here</h2>
              <p class="arz-subcopy">Our listed location details from ARANOZ.</p>

              <div class="arz-loc-frame mb-4">
                <div class="d-flex align-items-start gap-3">
                  <span class="arz-icon-badge mb-0" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12Z"/><circle cx="12" cy="9" r="2.5"/>
                    </svg>
                  </span>
                  <div>
                    <h3 class="h6 fw-bold mb-1" style="color: var(--arz-forest);"><?php echo htmlspecialchars($contactAddressTitle, ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="mb-2 small" style="color: var(--arz-ink);"><?php echo htmlspecialchars($contactAddressLine, ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="mb-0 small text-muted">Hours: <?php echo htmlspecialchars($contactHours, ENT_QUOTES, 'UTF-8'); ?></p>
                  </div>
                </div>
              </div>
            </div>

            <div>
              <a
                href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($contactAddressLine . ', ' . $contactAddressTitle); ?>"
                target="_blank"
                rel="noopener noreferrer"
                class="arz-dir-link"
              >
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <path d="M3 11l19-9-9 19-2-8-8-2Z"/>
                </svg>
                <span>Get Directions</span>
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 4. Customer Support Section -->
  <section class="arz-section-pad pt-0" aria-label="Customer Support">
    <div class="container">
      <div class="arz-reveal mb-4">
        <h2 class="arz-heading-serif">We're Always Happy to Help</h2>
        <p class="arz-subcopy mb-0">Quick paths across your ARANOZ shopping experience.</p>
      </div>

      <div class="row g-4">
        <div class="col-md-4">
          <article class="arz-support-card arz-reveal">
            <span class="arz-icon-badge" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
              </svg>
            </span>
            <h3>Order Assistance</h3>
            <p>Review your cart, proceed through checkout, or view order confirmation details after placing an order.</p>
            <a href="cart.php" class="arz-text-link">Go to Cart &amp; Checkout &rarr;</a>
          </article>
        </div>

        <div class="col-md-4">
          <article class="arz-support-card arz-reveal">
            <span class="arz-icon-badge" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 22V8"/><path d="M5 12H2a10 10 0 0 0 20 0h-3"/><path d="M12 8a5 5 0 0 1 5-5c0 2.76-2.24 5-5 5Z"/><path d="M12 8a5 5 0 0 0-5-5c0 2.76 2.24 5 5 5Z"/>
              </svg>
            </span>
            <h3>Product Enquiries</h3>
            <p>Explore available varieties, pricing, and details across the ARANOZ catalog before you buy.</p>
            <a href="products.php" class="arz-text-link">Browse Products &rarr;</a>
          </article>
        </div>

        <div class="col-md-4">
          <article class="arz-support-card arz-reveal">
            <span class="arz-icon-badge" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
              </svg>
            </span>
            <h3>Returns &amp; Support</h3>
            <p>Reach our support team directly via phone, email, or the message form above for order or return questions.</p>
            <a href="#contactForm" class="arz-text-link">Message Support &rarr;</a>
          </article>
        </div>
      </div>
    </div>
  </section>

  <!-- 5. FAQ Accordion Section -->
  <section class="arz-section-pad pt-0" aria-label="Frequently Asked Questions">
    <div class="container">
      <div class="arz-panel arz-reveal">
        <h2 class="arz-heading-serif">Frequently Asked Questions</h2>
        <p class="arz-subcopy">Answers based on ARANOZ checkout and support workflows.</p>

        <?php
        $faqs = [
            [
                'q' => 'How can I track my order?',
                'a' => 'After completing checkout, your order reference and summary are shown on the confirmation page (confirmation.php). For live shipment status or help locating an order, contact our team using the form or phone number above.'
            ],
            [
                'q' => 'How can I contact customer support?',
                'a' => 'You can submit the Send Us a Message form on this page, email ' . $contactEmail . ', or call ' . $contactPhoneDisplay . ' during business hours (' . $contactHours . ').'
            ],
            [
                'q' => 'What payment methods are accepted?',
                'a' => 'On the payment page (payment.php), ARANOZ supports online payments through Razorpay (such as UPI, cards, net banking, wallets, and EMI where enabled on your Razorpay account) as well as Cash on Delivery (COD).'
            ],
            [
                'q' => 'How can I request a return?',
                'a' => 'Please reach out to ARANOZ customer support via the contact form above or by phone/email with your order reference so our team can assist you according to current store policy.'
            ],
            [
                'q' => 'How long does delivery take?',
                'a' => 'Delivery timelines depend on your delivery address and order details at checkout. Please contact ARANOZ support with your location details for current dispatch estimates.'
            ],
        ];
        foreach ($faqs as $idx => $faq):
            $btnId = 'arzFaqBtn' . $idx;
            $panelId = 'arzFaqPanel' . $idx;
        ?>
          <div class="arz-faq-item">
            <button
              type="button"
              class="arz-faq-trigger"
              id="<?php echo $btnId; ?>"
              aria-expanded="<?php echo $idx === 0 ? 'true' : 'false'; ?>"
              aria-controls="<?php echo $panelId; ?>"
            >
              <span><?php echo htmlspecialchars($faq['q'], ENT_QUOTES, 'UTF-8'); ?></span>
              <svg class="arz-faq-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="m6 9 6 6 6-6"/>
              </svg>
            </button>
            <div class="arz-faq-panel <?php echo $idx === 0 ? 'is-open' : ''; ?>" id="<?php echo $panelId; ?>" role="region" aria-labelledby="<?php echo $btnId; ?>">
              <?php echo htmlspecialchars($faq['a'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 6. Final Call-to-Action -->
  <section class="arz-section-pad pt-0" aria-label="Explore Collection">
    <div class="container">
      <div class="arz-final-cta arz-reveal">
        <h2>Your Experience Matters to Us</h2>
        <p>At ARANOZ, we're committed to making every interaction as beautiful as your shopping experience.</p>
        <a href="products.php" class="arz-cta-light-btn">
          <span>EXPLORE OUR COLLECTION</span>
          <span aria-hidden="true">&rarr;</span>
        </a>
      </div>
    </div>
  </section>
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
<script src="js/jquery.ajaxchimp.min.js"></script>
<script src="js/jquery.form.js"></script>
<script src="js/jquery.validate.min.js"></script>
<script src="js/mail-script.js"></script>
<script src="js/custom.js"></script>

<script>
(function () {
  "use strict";

  // Viewport fade-in
  var revealEls = document.querySelectorAll(".arz-reveal");
  if ("IntersectionObserver" in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-visible");
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1 });
    revealEls.forEach(function (el) { io.observe(el); });
  } else {
    revealEls.forEach(function (el) { el.classList.add("is-visible"); });
  }

  // FAQ accordion
  document.querySelectorAll(".arz-faq-trigger").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var expanded = btn.getAttribute("aria-expanded") === "true";
      var panelId = btn.getAttribute("aria-controls");
      var panel = panelId ? document.getElementById(panelId) : null;
      btn.setAttribute("aria-expanded", expanded ? "false" : "true");
      if (panel) {
        panel.classList.toggle("is-open", !expanded);
      }
    });
  });

  // Form validation & submission
  var form = document.getElementById("contactForm");
  var submitBtn = document.getElementById("arzContactSubmit");
  var btnText = document.getElementById("arzContactBtnText");
  var banner = document.getElementById("arzFormBanner");

  function showBanner(type, text) {
    if (!banner) return;
    banner.textContent = text;
    banner.className = "arz-alert-box is-visible " + (type === "success" ? "arz-alert-success" : "arz-alert-error");
    banner.scrollIntoView({ behavior: "smooth", block: "nearest" });
  }

  function setFieldError(inputEl, errEl, hasError) {
    if (!inputEl || !errEl) return;
    inputEl.classList.toggle("is-invalid", hasError);
    errEl.classList.toggle("is-visible", hasError);
  }

  function validateForm() {
    var nameEl = document.getElementById("name");
    var emailEl = document.getElementById("email");
    var phoneEl = document.getElementById("phone");
    var subjectEl = document.getElementById("subject");
    var messageEl = document.getElementById("message");

    var nameVal = (nameEl && nameEl.value || "").trim();
    var emailVal = (emailEl && emailEl.value || "").trim();
    var phoneVal = (phoneEl && phoneEl.value || "").trim();
    var subjectVal = (subjectEl && subjectEl.value || "").trim();
    var messageVal = (messageEl && messageEl.value || "").trim();

    var emailOk = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(emailVal);
    var phoneOk = phoneVal === "" || /^[0-9+\-\s()]{7,20}$/.test(phoneVal);

    var eName = !nameVal;
    var eEmail = !emailOk;
    var ePhone = !phoneOk;
    var eSubject = !subjectVal;
    var eMessage = !messageVal;

    setFieldError(nameEl, document.getElementById("err-name"), eName);
    setFieldError(emailEl, document.getElementById("err-email"), eEmail);
    setFieldError(phoneEl, document.getElementById("err-phone"), ePhone);
    setFieldError(subjectEl, document.getElementById("err-subject"), eSubject);
    setFieldError(messageEl, document.getElementById("err-message"), eMessage);

    return !(eName || eEmail || ePhone || eSubject || eMessage);
  }

  if (form) {
    form.addEventListener("submit", function (e) {
      if (!validateForm()) {
        e.preventDefault();
        showBanner("error", "Please check the highlighted fields before sending your message.");
        return;
      }

      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.classList.add("is-loading");
      }
      if (btnText) {
        btnText.textContent = "SENDING...";
      }

      // If contact_process.php returns JSON, handle cleanly; otherwise let standard POST proceed.
      if (window.fetch) {
        e.preventDefault();
        var body = new URLSearchParams(new FormData(form));
        fetch(form.getAttribute("action") || "contact_process.php", {
          method: "POST",
          credentials: "same-origin",
          headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            "X-Requested-With": "XMLHttpRequest"
          },
          body: body.toString()
        })
          .then(function (res) {
            var ct = res.headers.get("content-type") || "";
            if (ct.indexOf("application/json") !== -1) {
              return res.json().then(function (data) {
                return { ok: res.ok && (!data || data.ok !== false), data: data };
              });
            }
            return res.text().then(function (txt) {
              return { ok: res.ok, html: txt };
            });
          })
          .then(function (result) {
            if (submitBtn) {
              submitBtn.disabled = false;
              submitBtn.classList.remove("is-loading");
            }
            if (btnText) {
              btnText.textContent = "SEND MESSAGE";
            }

            if (result.ok) {
              var msg = (result.data && result.data.message)
                ? result.data.message
                : "Thank you. Your message has been sent.";
              showBanner("success", msg);
              form.reset();
            } else {
              var errMsg = (result.data && result.data.message)
                ? result.data.message
                : "Unable to send your message right now. Please try again.";
              showBanner("error", errMsg);
            }
          })
          .catch(function () {
            if (submitBtn) {
              submitBtn.disabled = false;
              submitBtn.classList.remove("is-loading");
            }
            if (btnText) {
              btnText.textContent = "SEND MESSAGE";
            }
            showBanner("error", "Network error while sending your message. Please try again.");
          });
      }
    });
  }
})();
</script>
</body>
</html>