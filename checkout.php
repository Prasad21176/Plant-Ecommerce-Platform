<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/conn.php';

if (!isset($_SESSION['email']) || !isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$dbLink = $con ?? $conn ?? null;
if (!$dbLink) {
    die('Database connection not available.');
}

$user_id = (int)$_SESSION['user_id'];
$checkoutError = '';

$formData = [
    'first_name'   => '',
    'last_name'    => '',
    'number'       => '',
    'compemailany' => (string)$_SESSION['email'],
    'add1'         => '',
    'add2'         => '',
    'city'         => '',
    'district'     => '',
    'zip'          => '',
    'country'      => '',
];

if (!empty($_SESSION['aranoz_pending_checkout']['fields']) && is_array($_SESSION['aranoz_pending_checkout']['fields'])) {
    foreach ($formData as $k => $defaultVal) {
        if (isset($_SESSION['aranoz_pending_checkout']['fields'][$k])) {
            $formData[$k] = (string)$_SESSION['aranoz_pending_checkout']['fields'][$k];
        }
    }
}

$sum = 0;
$quantity = 0;
$checkoutItems = [];

$stmt = mysqli_prepare(
    $dbLink,
    "SELECT `products`.`price`, `products`.`id`, `products`.`title`, `products`.`image`, `cart`.`qty`
     FROM `cart`
     INNER JOIN `products` ON `products`.`id` = `cart`.`product_id`
     WHERE `cart`.`user_id` = ?"
);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $checkoutItems[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['continue_to_payment'])) {
    foreach ($formData as $k => $_) {
        $formData[$k] = isset($_POST[$k]) ? trim((string)$_POST[$k]) : '';
    }

    if (empty($checkoutItems)) {
        $checkoutError = 'Your cart is empty. Please add items before continuing to payment.';
    } elseif (
        $formData['first_name'] === '' ||
        $formData['last_name'] === '' ||
        $formData['number'] === '' ||
        $formData['compemailany'] === '' ||
        $formData['add1'] === '' ||
        $formData['city'] === '' ||
        $formData['district'] === '' ||
        $formData['zip'] === '' ||
        $formData['country'] === ''
    ) {
        $checkoutError = 'Please complete all required billing and shipping fields before continuing to payment.';
    } elseif (!filter_var($formData['compemailany'], FILTER_VALIDATE_EMAIL)) {
        $checkoutError = 'Please enter a valid email address.';
    } else {
        $serverSubtotal = 0.0;
        $serverQty = 0;
        foreach ($checkoutItems as $cRow) {
            $q = (int)$cRow['qty'];
            $p = (float)$cRow['price'];
            if ($q <= 0 || $p < 0) {
                $checkoutError = 'Invalid cart item quantity or price.';
                break;
            }
            $serverSubtotal += ($p * $q);
            $serverQty += $q;
        }

        if ($checkoutError === '') {
            $serverShipping = 49 * $serverQty;
            $serverTotal = $serverSubtotal + $serverShipping;

            $_SESSION['aranoz_pending_checkout'] = [
                'user_id'       => $user_id,
                'fields'        => $formData,
                'subtotal'      => $serverSubtotal,
                'shipping'      => $serverShipping,
                'payable_total' => $serverTotal,
                'payment_token' => bin2hex(random_bytes(24)),
                'created_at'    => time(),
            ];

            session_write_close();
            header('Location: payment.php');
            exit();
        }
    }
}

require_once __DIR__ . '/includes/head.php';
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --lux-forest: #123D2B;
    --lux-botanical: #285B3D;
    --lux-sage: #E6EEE2;
    --lux-ivory: #F8F7F1;
    --lux-white: #FFFFFF;
    --lux-gold: #C6A66B;
    --lux-ink: #14261D;
    --lux-muted: #5C6E63;
    --lux-line: #E2E8DF;
    --lux-danger: #B42318;
    --lux-danger-soft: #FEF3F2;
}
.aranoz-lux-page { background-color: var(--lux-ivory); padding: 36px 0 78px; font-family: 'Inter', 'Poppins', sans-serif; color: var(--lux-ink); }
.aranoz-lux-hero { background: linear-gradient(135deg, #FFFFFF 0%, #EEF4EA 100%); border: 1px solid var(--lux-line); border-radius: 24px; padding: 28px 32px; margin-bottom: 26px; box-shadow: 0 14px 36px rgba(18, 61, 43, 0.05); }
.aranoz-lux-h1 { font-family: 'Playfair Display', Georgia, serif; font-size: clamp(1.75rem, 2.9vw, 2.35rem); font-weight: 700; color: var(--lux-forest); margin: 0 0 4px; }
.aranoz-lux-card { background-color: var(--lux-white); border: 1px solid var(--lux-line); border-radius: 22px; padding: 28px; margin-bottom: 22px; box-shadow: 0 12px 32px rgba(18, 61, 43, 0.05); }
.aranoz-lux-label { display: block; font-family: 'Poppins', sans-serif; font-size: 0.82rem; font-weight: 600; color: var(--lux-ink); margin-bottom: 6px; }
.aranoz-lux-control.form-control { height: 48px; width: 100%; border-radius: 12px; border: 1.5px solid #D8E0D4; background-color: var(--lux-ivory); color: var(--lux-ink); font-size: 0.92rem; padding: 10px 14px; }
.aranoz-lux-control.form-control:focus { background-color: var(--lux-white); border-color: var(--lux-forest); box-shadow: 0 0 0 4px rgba(40, 91, 61, 0.12); outline: none; }
.aranoz-lux-control.is-invalid { border-color: var(--lux-danger); background-color: var(--lux-danger-soft); }
.aranoz-lux-summary { position: sticky; top: 24px; background-color: var(--lux-white); border: 1px solid var(--lux-line); border-radius: 22px; padding: 28px 26px; box-shadow: 0 18px 42px rgba(18, 61, 43, 0.08); }
.aranoz-lux-submit-btn.btn_3 { width: 100%; height: 54px; border-radius: 14px; border: 1px solid rgba(198, 166, 107, 0.45); background: linear-gradient(135deg, var(--lux-forest) 0%, var(--lux-botanical) 100%); color: var(--lux-white); font-family: 'Poppins', sans-serif; font-size: 0.95rem; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; gap: 10px; cursor: pointer; }
.aranoz-lux-submit-btn.btn_3:disabled { opacity: 0.72; cursor: not-allowed; }
@media (max-width: 991.98px) { .aranoz-lux-summary { position: static; } }
</style>

<main class="aranoz-lux-page">
  <div class="container">
    <div class="aranoz-lux-hero">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
          <span class="badge bg-success bg-opacity-10 text-success mb-2">ARANOZ Secure Checkout</span>
          <h1 class="aranoz-lux-h1">Product Checkout</h1>
          <p class="text-muted mb-0">Step 1: Cart &rarr; Step 2: Delivery Information &rarr; Step 3: Payment &rarr; Step 4: Confirmation</p>
        </div>
        <a href="cart.php" class="btn btn-outline-success btn-sm">Back to Cart</a>
      </div>
    </div>

    <?php if ($checkoutError !== ''): ?>
      <div class="alert alert-danger rounded-4 mb-4" role="alert">
        <?php echo htmlspecialchars($checkoutError, ENT_QUOTES, 'UTF-8'); ?>
      </div>
    <?php endif; ?>

    <form class="row g-4 contact_form" id="aranozCheckoutForm" action="checkout.php" method="post" novalidate="novalidate">
      <div class="col-lg-8">
        <div class="aranoz-lux-card">
          <h2 class="h5 fw-bold mb-3" style="color: var(--lux-forest);">Billing &amp; Shipping Details</h2>
          <div class="row g-3">
            <div class="col-md-6">
              <label for="first" class="aranoz-lux-label">First Name</label>
              <input type="text" class="form-control aranoz-lux-control" id="first" name="first_name" value="<?php echo htmlspecialchars($formData['first_name'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="First name" required />
            </div>
            <div class="col-md-6">
              <label for="last" class="aranoz-lux-label">Last Name</label>
              <input type="text" class="form-control aranoz-lux-control" id="last" name="last_name" value="<?php echo htmlspecialchars($formData['last_name'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Last name" required />
            </div>
            <div class="col-md-6">
              <label for="number" class="aranoz-lux-label">Phone Number</label>
              <input type="text" class="form-control aranoz-lux-control" id="number" name="number" value="<?php echo htmlspecialchars($formData['number'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Phone number" required />
            </div>
            <div class="col-md-6">
              <label for="email" class="aranoz-lux-label">Email Address</label>
              <input type="email" class="form-control aranoz-lux-control" id="email" name="compemailany" value="<?php echo htmlspecialchars($formData['compemailany'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Email Address" required />
            </div>
            <div class="col-12">
              <label for="add1" class="aranoz-lux-label">Address Line 01</label>
              <input type="text" class="form-control aranoz-lux-control" id="add1" name="add1" value="<?php echo htmlspecialchars($formData['add1'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Address line 01" required />
            </div>
            <div class="col-12">
              <label for="add2" class="aranoz-lux-label">Address Line 02</label>
              <input type="text" class="form-control aranoz-lux-control" id="add2" name="add2" value="<?php echo htmlspecialchars($formData['add2'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Address line 02" />
            </div>
            <div class="col-md-6">
              <label for="city" class="aranoz-lux-label">Town / City</label>
              <input type="text" class="form-control aranoz-lux-control" id="city" name="city" value="<?php echo htmlspecialchars($formData['city'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Town/City" required />
            </div>
            <div class="col-md-6">
              <label for="district" class="aranoz-lux-label">District</label>
              <input type="text" class="form-control aranoz-lux-control" id="district" name="district" value="<?php echo htmlspecialchars($formData['district'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="District" required />
            </div>
            <div class="col-md-6">
              <label for="zip" class="aranoz-lux-label">Postcode / ZIP</label>
              <input type="text" class="form-control aranoz-lux-control" id="zip" name="zip" value="<?php echo htmlspecialchars($formData['zip'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Postcode/ZIP" required />
            </div>
            <div class="col-md-6">
              <label for="country" class="aranoz-lux-label">Country</label>
              <input type="text" class="form-control aranoz-lux-control" id="country" name="country" value="<?php echo htmlspecialchars($formData['country'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Country" required />
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <aside class="aranoz-lux-summary order_box">
          <h2 class="h5 fw-bold pb-2 mb-3 border-bottom" style="color: var(--lux-forest);">Order Summary</h2>
          <?php
          foreach ($checkoutItems as $row) {
              $linePrice = (float)$row['price'] * (int)$row['qty'];
              $itemQty = (int)$row['qty'];
              $titleEsc = htmlspecialchars((string)$row['title'], ENT_QUOTES, 'UTF-8');
              $imgEsc = htmlspecialchars((string)$row['image'], ENT_QUOTES, 'UTF-8');
              echo '<div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                      <div class="d-flex align-items-center gap-2">
                        <img src="img/product/' . $imgEsc . '" alt="' . $titleEsc . '" style="width:46px;height:46px;object-fit:cover;border-radius:8px;">
                        <div>
                          <div class="small fw-semibold">' . $titleEsc . '</div>
                          <div class="text-muted small">Qty: ' . $itemQty . '</div>
                        </div>
                      </div>
                      <strong class="small">Rs. ' . htmlspecialchars((string)$linePrice, ENT_QUOTES, 'UTF-8') . '</strong>
                    </div>';
              $sum += $linePrice;
              $quantity += $itemQty;
          }
          $shippingCost = 49 * $quantity;
          $grandTotal = $sum + $shippingCost;
          ?>
          <hr>
          <div class="d-flex justify-content-between small mb-2">
            <span>Subtotal</span>
            <strong>Rs. <?php echo htmlspecialchars((string)$sum, ENT_QUOTES, 'UTF-8'); ?></strong>
          </div>
          <div class="d-flex justify-content-between small mb-3">
            <span>Shipping (Rs. 49/product)</span>
            <strong>Rs. <?php echo htmlspecialchars((string)$shippingCost, ENT_QUOTES, 'UTF-8'); ?></strong>
          </div>
          <hr>
          <div class="d-flex justify-content-between fw-bold fs-5 mb-4">
            <span>Total</span>
            <span>Rs. <?php echo htmlspecialchars((string)$grandTotal, ENT_QUOTES, 'UTF-8'); ?></span>
          </div>

          <button type="submit" name="continue_to_payment" value="1" id="continuePaymentBtn" class="btn_3 aranoz-lux-submit-btn">
            <span id="continuePaymentLabel">CONTINUE TO PAYMENT &rarr;</span>
            <span id="continuePaymentBusy" style="display:none;">Opening Payment...</span>
          </button>
        </aside>
      </div>
    </form>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
(function () {
  "use strict";
  var form = document.getElementById("aranozCheckoutForm");
  var btn = document.getElementById("continuePaymentBtn");
  var lbl = document.getElementById("continuePaymentLabel");
  var busy = document.getElementById("continuePaymentBusy");
  var submitted = false;

  if (form && btn) {
    form.addEventListener("submit", function (event) {
      var requiredFields = form.querySelectorAll("[required]");
      var firstInvalid = null;

      requiredFields.forEach(function (field) {
        var val = (field.value || "").trim();
        var valid = val.length > 0;
        if (valid && field.type === "email") {
          valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val);
        }
        if (!valid) {
          field.classList.add("is-invalid");
          if (!firstInvalid) {
            firstInvalid = field;
          }
        } else {
          field.classList.remove("is-invalid");
        }
      });

      if (firstInvalid) {
        event.preventDefault();
        firstInvalid.focus();
        return;
      }

      if (submitted) {
        return;
      }
      submitted = true;
      if (lbl) lbl.style.display = "none";
      if (busy) busy.style.display = "inline";
      window.setTimeout(function () {
        btn.disabled = true;
      }, 0);
    });
  }
})();
</script>
</body>
</html>