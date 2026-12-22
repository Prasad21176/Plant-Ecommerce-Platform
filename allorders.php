<?php
session_start();
require "./includes/head.php";
require './includes/conn.php';

if (!isset($_SESSION['email']) || !isset($_SESSION['user_id'])) {
    echo "<script> location.href='login.php'; </script>";
    exit();
}

$user_id = (int)$_SESSION['user_id'];
?>

<section class="breadcrumb breadcrumb_bg">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="breadcrumb_iner">
          <div class="breadcrumb_iner_item">
            <h2>My Orders</h2>
            <p>Home <span>-</span> All Orders</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="confirmation_part padding_top">
  <div class="container">
    <div class="row">
      <div class="col-lg-12">
        <div class="order_details_iner">
          <h3>My Order</h3>
          <br><br>
          <table class="table table-borderless">
            <thead>
              <tr>
                <th scope="col">Order Id</th>
                <th scope="col">Order Date</th>
                <th scope="col">Product</th>
                <th scope="col">Quantity</th>
                <th scope="col">Order Total</th>
                <th scope="col">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $allOrdersStmt = mysqli_prepare(
                  $con,
                  "SELECT `orders`.`id`, `orders`.`order_date`, `products`.`title`, `orders`.`product_qty`, `orders`.`order_amount`, `orders`.`status`
                   FROM `orders`
                   INNER JOIN `products` ON `orders`.`product_id` = `products`.`id`
                   WHERE `orders`.`user_id` = ?
                   ORDER BY `orders`.`id` DESC"
              );
              if ($allOrdersStmt) {
                  mysqli_stmt_bind_param($allOrdersStmt, "i", $user_id);
                  mysqli_stmt_execute($allOrdersStmt);
                  $orderresult = mysqli_stmt_get_result($allOrdersStmt);
                  if ($orderresult) {
                      while ($row = mysqli_fetch_assoc($orderresult)) {
                          echo '<tr>
                                  <th><span>' . (int)$row['id'] . '</span></th>
                                  <th><span>' . htmlspecialchars((string)$row['order_date'], ENT_QUOTES, 'UTF-8') . '</span></th>
                                  <th><span>' . htmlspecialchars((string)$row['title'], ENT_QUOTES, 'UTF-8') . '</span></th>
                                  <th>' . (int)$row['product_qty'] . '</th>
                                  <th><span>Rs. ' . htmlspecialchars((string)$row['order_amount'], ENT_QUOTES, 'UTF-8') . '</span></th>
                                  <th><span>' . htmlspecialchars((string)$row['status'], ENT_QUOTES, 'UTF-8') . '</span></th>
                                </tr>';
                      }
                  }
                  mysqli_stmt_close($allOrdersStmt);
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require './includes/footer.php' ?>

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
</body>
</html>