<?php
session_start();
include 'db.php';
include 'helpers.php';
require_login();

// Ensure stylesheet path is correct relative to this script and add cache-bust
$css_dir = dirname($_SERVER['SCRIPT_NAME']);
$css_href = ($css_dir === '/' ? '/style.css' : $css_dir . '/style.css');
$css_ver = file_exists(__DIR__ . '/style.css') ? filemtime(__DIR__ . '/style.css') : time();

$msg = '';
$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
if (empty($cart)) {
    header('Location: cart.php');
    exit;
}

// Build items and total
$items = [];
$total = 0.00;
$ids = array_map('intval', array_keys($cart));
$in = implode(',', $ids);
$res = mysqli_query($conn, "SELECT id, name, price FROM products WHERE id IN ($in)");
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $r['qty'] = $cart[$r['id']];
        $r['subtotal'] = $r['price'] * $r['qty'];
        $total += $r['subtotal'];
        $items[] = $r;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) {
        $msg = 'Invalid CSRF token.';
    } else {
        // Start transaction
        mysqli_begin_transaction($conn);
        try {
            $stmt = mysqli_prepare($conn, "INSERT INTO orders (user_id, total, status) VALUES (?, ?, 'pending')");
            mysqli_stmt_bind_param($stmt, 'id', $_SESSION['user_id'], $total);
            mysqli_stmt_execute($stmt);
            $order_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            $stmt_item = mysqli_prepare($conn, "INSERT INTO order_items (order_id, product_id, qty, price) VALUES (?, ?, ?, ?)");
            foreach ($items as $it) {
                mysqli_stmt_bind_param($stmt_item, 'iiid', $order_id, $it['id'], $it['qty'], $it['price']);
                mysqli_stmt_execute($stmt_item);
            }
            mysqli_stmt_close($stmt_item);

            mysqli_commit($conn);
            // Clear cart
            unset($_SESSION['cart']);
            header('Location: orders.php?created=1');
            exit;
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $msg = 'Error creating order: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Checkout - ABRO STORE</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($css_href . '?v=' . $css_ver); ?>">
</head>
<body>
    <div style="max-width:900px; margin:20px auto;">
        <h1>Checkout</h1>
        <p><a href="cart.php">Modify Cart</a></p>

        <?php if (!empty($msg)) { echo '<p style="color:red;">' . htmlspecialchars($msg) . '</p>'; } ?>

        <h3>Order Summary</h3>
        <ul>
            <?php foreach ($items as $it): ?>
                <li><?php echo htmlspecialchars($it['name']); ?> - <?php echo $it['qty']; ?> x Tsh <?php echo number_format($it['price'], 2); ?> = Tsh <?php echo number_format($it['subtotal'], 2); ?></li>
            <?php endforeach; ?>
        </ul>
        <p><strong>Total: Tsh <?php echo number_format($total, 2); ?></strong></p>

        <h3>Payment Methods</h3>
        <p>Choose one of the options below to see the payment number and instructions.</p>

        <div class="payment-grid">
            <button class="payment-method" data-method="NMB Bank" data-number="+255 655 000 000">NMB Bank</button>
            <button class="payment-method" data-method="CRDB Bank" data-number="015289768300">CRDB Bank</button>
            <button class="payment-method" data-method="M-Pesa" data-number="+255 769 085 917">M-Pesa</button>
            <button class="payment-method" data-method="TigoPesa" data-number="+255 711 383 847">TigoPesa</button>
            <button class="payment-method" data-method="HaloPesa" data-number="+255 622 625 917">HaloPesa</button>
            <button class="payment-method" data-method="Airtel Money" data-number="+255 655 555 555">Airtel Money</button>
            <button class="payment-method" data-method="TTCL" data-number="+255 655 666 666">TTCL</button>
            <button class="payment-method" data-method="Selcom Pay" data-number="+255 655 777 777">Selcom Pay</button>
            <button class="payment-method" data-method="Azam Pay" data-number="+255 655 888 888">Azam Pay</button>
        </div>

        <div id="payment-details" class="payment-details hidden">
            <h4 id="pd-method">Method</h4>
            <p><strong>Number:</strong> <span id="pd-number"></span> <button id="copy-number" class="copy-btn">Copy</button></p>
            <p id="pd-instructions"></p>
            <p class="note">After sending payment, keep the transaction ID and then press <strong>Confirm Order</strong> to complete your order.</p>
        </div>

        <form method="POST" action="checkout.php">
            <?php echo csrf_input(); ?>
            <input type="hidden" name="payment_method" id="payment_method" value="">
            <input type="hidden" name="payment_number" id="payment_number" value="">
            <button type="submit" name="confirm_order" class="confirm-order">Confirm Order</button>
        </form>

        <script>
            (function(){
                const methods = document.querySelectorAll('.payment-method');
                const details = document.getElementById('payment-details');
                const pdMethod = document.getElementById('pd-method');
                const pdNumber = document.getElementById('pd-number');
                const pdInstructions = document.getElementById('pd-instructions');
                const copyBtn = document.getElementById('copy-number');
                const inpMethod = document.getElementById('payment_method');
                const inpNumber = document.getElementById('payment_number');
                const totalAmount = '<?php echo number_format($total, 2); ?>';

                function showInfo(name, number){
                    pdMethod.textContent = name;
                    pdNumber.textContent = number;
                    pdInstructions.innerHTML = 'Instructions: Open the relevant app or visit a branch. Send <strong>$'+ totalAmount +'</strong> to <strong>'+ number +'</strong> using the '+ name +' option. Use your name or Order reference as the payment reference.';
                    details.classList.remove('hidden');
                    inpMethod.value = name;
                    inpNumber.value = number;
                }

                methods.forEach(btn => {
                    btn.addEventListener('click', function(){
                        showInfo(this.dataset.method, this.dataset.number);
                        window.scrollTo({ top: details.offsetTop - 20, behavior: 'smooth' });
                    });
                });

                copyBtn.addEventListener('click', function(){
                    const text = pdNumber.textContent.trim();
                    if(!text) return;
                    navigator.clipboard && navigator.clipboard.writeText(text).then(()=>{
                        copyBtn.textContent = 'Copied';
                        setTimeout(()=> copyBtn.textContent = 'Copy', 1500);
                    });
                });
            })();
        </script>
    </div>
</body>
</html>