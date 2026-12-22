<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ob_start();

require_once __DIR__ . '/../includes/conn.php';

// Enforce admin authentication before rendering or approving/rejecting
if (empty($_SESSION['admin_logged_in']) && empty($_SESSION['is_admin'])) {
    http_response_code(403);
    exit('Access denied: Administrator authentication required.');
}

if (empty($_SESSION['aranoz_admin_qr_csrf'])) {
    $_SESSION['aranoz_admin_qr_csrf'] = bin2hex(random_bytes(32));
}

$adminActor = (string)($_SESSION['admin_email'] ?? $_SESSION['email'] ?? 'admin');
$notice = '';
$errMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    $txId = (int)($_POST['tx_id'] ?? 0);
    $decision = (string)($_POST['decision'] ?? '');

    if (!hash_equals((string)$_SESSION['aranoz_admin_qr_csrf'], $csrf)) {
        $errMsg = 'Invalid CSRF token.';
    } elseif ($txId <= 0 || !in_array($decision, ['approve', 'reject'], true)) {
        $errMsg = 'Invalid verification request.';
    } else {
        mysqli_begin_transaction($con);
        $txOk = true;

        $sel = mysqli_prepare(
            $con,
            "SELECT `t`.`id`, `t`.`order_id`, `t`.`verification_status`, `o`.`product_id`, `o`.`product_qty`
             FROM `phonepe_qr_transactions` `t`
             INNER JOIN `orders` `o` ON `t`.`order_id` = `o`.`id`
             WHERE `t`.`id` = ? FOR UPDATE"
        );
        $row = null;
        if ($sel) {
            mysqli_stmt_bind_param($sel, "i", $txId);
            mysqli_stmt_execute($sel);
            $res = mysqli_stmt_get_result($sel);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($sel);
        }

        if (!$row) {
            $txOk = false;
            $errMsg = 'Transaction not found.';
        } elseif ((string)$row['verification_status'] !== 'pending') {
            $txOk = false;
            $errMsg = 'This transaction has already been processed (prevented duplicate verification).';
        } else {
            $orderId = (int)$row['order_id'];
            if ($decision === 'approve') {
                $pid = (int)$row['product_id'];
                $qty = (int)$row['product_qty'];

                $stk = mysqli_prepare($con, "UPDATE `products` SET `qty` = `qty` - ? WHERE `id` = ? AND `qty` >= ?");
                if ($stk) {
                    mysqli_stmt_bind_param($stk, "iii", $qty, $pid, $qty);
                    if (!mysqli_stmt_execute($stk) || mysqli_stmt_affected_rows($stk) < 1) {
                        $txOk = false;
                        $errMsg = 'Insufficient product stock to approve order.';
                    }
                    mysqli_stmt_close($stk);
                } else {
                    $txOk = false;
                }

                if ($txOk) {
                    $updTx = mysqli_prepare(
                        $con,
                        "UPDATE `phonepe_qr_transactions`
                         SET `payment_status` = 'paid', `verification_status` = 'approved', `verified_by` = ?, `verified_at` = NOW()
                         WHERE `id` = ?"
                    );
                    $updOrd = mysqli_prepare(
                        $con,
                        "UPDATE `orders` SET `payment_status` = 'Paid', `status` = 'Confirmed' WHERE `id` = ?"
                    );
                    if ($updTx && $updOrd) {
                        mysqli_stmt_bind_param($updTx, "si", $adminActor, $txId);
                        mysqli_stmt_bind_param($updOrd, "i", $orderId);
                        if (!mysqli_stmt_execute($updTx) || !mysqli_stmt_execute($updOrd)) {
                            $txOk = false;
                        }
                    } else {
                        $txOk = false;
                    }
                    if ($updTx) { mysqli_stmt_close($updTx); }
                    if ($updOrd) { mysqli_stmt_close($updOrd); }
                }
            } else {
                $updTx = mysqli_prepare(
                    $con,
                    "UPDATE `phonepe_qr_transactions`
                     SET `payment_status` = 'rejected', `verification_status` = 'rejected', `verified_by` = ?, `verified_at` = NOW()
                     WHERE `id` = ?"
                );
                $updOrd = mysqli_prepare(
                    $con,
                    "UPDATE `orders` SET `payment_status` = 'Failed', `status` = 'Payment Rejected' WHERE `id` = ?"
                );
                if ($updTx && $updOrd) {
                    mysqli_stmt_bind_param($updTx, "si", $adminActor, $txId);
                    mysqli_stmt_bind_param($updOrd, "i", $orderId);
                    if (!mysqli_stmt_execute($updTx) || !mysqli_stmt_execute($updOrd)) {
                        $txOk = false;
                    }
                } else {
                    $txOk = false;
                }
                if ($updTx) { mysqli_stmt_close($updTx); }
                if ($updOrd) { mysqli_stmt_close($updOrd); }
            }
        }

        if ($txOk) {
            mysqli_commit($con);
            $notice = ($decision === 'approve')
                ? 'Payment approved, order confirmed, and receipt unlocked.'
                : 'Payment rejected; order remains unpaid/failed.';
        } else {
            mysqli_rollback($con);
            if ($errMsg === '') {
                $errMsg = 'Failed to update verification state.';
            }
        }
    }
}

$rows = [];
$listRes = mysqli_query(
    $con,
    "SELECT `t`.*, `o`.`order_amount`, `o`.`product_qty`
     FROM `phonepe_qr_transactions` `t`
     INNER JOIN `orders` `o` ON `t`.`order_id` = `o`.`id`
     ORDER BY `t`.`id` DESC"
);
if ($listRes) {
    while ($r = mysqli_fetch_assoc($listRes)) {
        $rows[] = $r;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>UPI Payment Verification — ARANOZ Admin</title>
<style>
  body { font-family: Arial, sans-serif; background: #F8F7F1; color: #13241D; padding: 24px; }
  table { width: 100%; border-collapse: collapse; background: #FFFFFF; }
  th, td { border: 1px solid #DFE7E2; padding: 10px; font-size: 13px; text-align: left; }
  th { background: #164B38; color: #FFFFFF; }
  .approve { background: #164B38; color: #FFFFFF; border: 0; padding: 6px 12px; border-radius: 6px; cursor: pointer; }
  .reject { background: #B42318; color: #FFFFFF; border: 0; padding: 6px 12px; border-radius: 6px; cursor: pointer; }
</style>
</head>
<body>
  <h1>UPI Payment Verification</h1>
  <?php if ($notice !== ''): ?><p style="color:#164B38;font-weight:700;"><?php echo htmlspecialchars($notice, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
  <?php if ($errMsg !== ''): ?><p style="color:#B42318;font-weight:700;"><?php echo htmlspecialchars($errMsg, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>

  <table>
    <thead>
      <tr>
        <th>Order ID</th>
        <th>User ID</th>
        <th>Amount</th>
        <th>UTR / Reference</th>
        <th>Screenshot Path</th>
        <th>Submitted</th>
        <th>Verification Status</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td>#<?php echo (int)$r['order_id']; ?></td>
          <td><?php echo (int)$r['user_id']; ?></td>
          <td>&#8377;<?php echo htmlspecialchars(number_format((float)$r['amount'], 2), ENT_QUOTES, 'UTF-8'); ?></td>
          <td><?php echo htmlspecialchars((string)$r['transaction_reference'], ENT_QUOTES, 'UTF-8'); ?></td>
          <td><?php echo htmlspecialchars((string)($r['payment_screenshot'] ?? 'None'), ENT_QUOTES, 'UTF-8'); ?></td>
          <td><?php echo htmlspecialchars((string)$r['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
          <td><?php echo htmlspecialchars((string)$r['verification_status'], ENT_QUOTES, 'UTF-8'); ?></td>
          <td>
            <?php if ((string)$r['verification_status'] === 'pending'): ?>
              <form method="post" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['aranoz_admin_qr_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="tx_id" value="<?php echo (int)$r['id']; ?>">
                <input type="hidden" name="decision" value="approve">
                <button type="submit" class="approve">APPROVE PAYMENT</button>
              </form>
              <form method="post" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['aranoz_admin_qr_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="tx_id" value="<?php echo (int)$r['id']; ?>">
                <input type="hidden" name="decision" value="reject">
                <button type="submit" class="reject">REJECT PAYMENT</button>
              </form>
            <?php else: ?>
              <span>Processed by <?php echo htmlspecialchars((string)($r['verified_by'] ?? 'admin'), ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>