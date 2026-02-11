<?php
session_start();
include 'db.php';
include 'helpers.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) {
        $msg = 'Invalid CSRF token.';
    } else {
        // Add to cart
        if (isset($_POST['add_to_cart']) && isset($_POST['product_id'])) {
            $pid = intval($_POST['product_id']);
            $qty = isset($_POST['qty']) ? max(1, intval($_POST['qty'])) : 1;

            if ($stmt = mysqli_prepare($conn, "SELECT id FROM products WHERE id = ? LIMIT 1")) {
                mysqli_stmt_bind_param($stmt, 'i', $pid);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_store_result($stmt);
                if (mysqli_stmt_num_rows($stmt) === 1) {
                    $_SESSION['cart'][$pid] = (isset($_SESSION['cart'][$pid]) ? $_SESSION['cart'][$pid] : 0) + $qty;
                    $msg = 'Added to cart.';
                } else {
                    $msg = 'Product not found.';
                }
                mysqli_stmt_close($stmt);
            }
        }

        // Update cart quantities
        if (isset($_POST['update_cart']) && isset($_POST['qty']) && is_array($_POST['qty'])) {
            foreach ($_POST['qty'] as $id => $q) {
                $id = intval($id);
                $q = intval($q);
                if ($q > 0) {
                    $_SESSION['cart'][$id] = $q;
                } else {
                    unset($_SESSION['cart'][$id]);
                }
            }
            $msg = 'Cart updated.';
        }

        // Remove single item
        if (isset($_POST['remove_item']) && isset($_POST['product_id'])) {
            $id = intval($_POST['product_id']);
            unset($_SESSION['cart'][$id]);
            $msg = 'Item removed.';
        }
    }
}

// Build cart items
$cart = $_SESSION['cart'];
$items = [];
$total = 0.00;
if (!empty($cart)) {
    $ids = array_map('intval', array_keys($cart));
    $in = implode(',', $ids);
    $sql = "SELECT id, name, price FROM products WHERE id IN ($in)";
    $res = mysqli_query($conn, $sql);
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $r['qty'] = $cart[$r['id']];
            $r['subtotal'] = $r['price'] * $r['qty'];
            $total += $r['subtotal'];
            $items[] = $r;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cart - ABRO STORE</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .cart-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .cart-header {
            text-align: center;
            margin-bottom: 40px;
            border-bottom: 3px solid #3498db;
            padding-bottom: 20px;
        }

        .cart-header h1 {
            color: #2c3e50;
            font-size: 2.5em;
            margin: 0 0 10px 0;
        }

        .top-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            gap: 15px;
        }

        .top-actions a {
            color: #3498db;
            text-decoration: none;
            font-weight: 600;
            padding: 10px 20px;
            border: 2px solid #3498db;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .top-actions a:hover {
            background: #3498db;
            color: white;
        }

        .message {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        /* Empty Cart Animations */
        .empty-cart-container {
            text-align: center;
            padding: 80px 20px;
        }

        .empty-cart-icon {
            font-size: 80px;
            margin-bottom: 20px;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); opacity: 1; }
            50% { transform: translateY(-20px); opacity: 0.8; }
        }

        .empty-cart-text h2 {
            color: #2c3e50;
            font-size: 1.8em;
            margin: 20px 0;
        }

        .empty-cart-text p {
            color: #7f8c8d;
            font-size: 1.1em;
            margin-bottom: 30px;
        }

        .empty-cart-text p {
            animation: fadeInOut 3s infinite;
        }

        @keyframes fadeInOut {
            0%, 100% { opacity: 0.6; }
            50% { opacity: 1; }
        }

        /* Cart Table */
        .cart-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            overflow: hidden;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .cart-table thead {
            background: #34495e;
            color: white;
        }

        .cart-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.9em;
            letter-spacing: 1px;
        }

        .cart-table td {
            padding: 15px;
            border-bottom: 1px solid #ecf0f1;
        }

        .cart-table tbody tr {
            transition: background 0.3s ease;
        }

        .cart-table tbody tr:hover {
            background: #f8f9fa;
        }

        .cart-table input[type="number"] {
            width: 70px;
            padding: 8px;
            border: 1px solid #bdc3c7;
            border-radius: 4px;
            text-align: center;
        }

        .cart-table input[type="number"]:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.3);
        }

        .remove-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .remove-btn:hover {
            background: #c0392b;
            transform: scale(1.05);
        }

        /* Cart Summary */
        .cart-summary {
            text-align: right;
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border-right: 4px solid #3498db;
        }

        .cart-summary p {
            margin: 10px 0;
            font-size: 1.1em;
        }

        .cart-summary .total {
            font-size: 1.5em;
            font-weight: bold;
            color: #2c3e50;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid #bdc3c7;
        }

        /* Action Buttons */
        .cart-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 6px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-update {
            background: #3498db;
            color: white;
        }

        .btn-update:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }

        .btn-checkout {
            background: #27ae60;
            color: white;
        }

        .btn-checkout:hover {
            background: #229954;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.3);
        }

        @media (max-width: 768px) {
            .cart-container {
                padding: 20px;
            }

            .cart-table {
                font-size: 0.9em;
            }

            .cart-table th, .cart-table td {
                padding: 10px;
            }

            .cart-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }

            .empty-cart-icon {
                font-size: 60px;
            }
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <?php 
        if(isset($_SESSION['username'])) {
            echo "Logged in as: <strong>" . $_SESSION['username'] . "</strong> | <a href='logout.php'>Logout</a>";
        } else {
            echo "<a href='login.php'>Login</a> | <a href='register.php'>Register</a>";
        }
        ?>
    </div>

    <header class="main-header">
        <h1>ABRO STORE</h1>
        <nav class="main-nav">
            <a href="index.php">Home</a> | 
            <a href="cart.php">Cart</a> | 
            <?php if (isset($_SESSION['user_id'])) { echo '<a href="orders.php">Orders</a> | '; } ?>
            <a href="contacts.php">Contact Us</a>
            <?php if (is_admin()) { echo ' | <a href="admin.php">Admin Panel</a>'; } ?>
        </nav>
    </header>

    <div class="cart-container">
        <div class="cart-header">
            <h1>🛒 Your Shopping Cart</h1>
        </div>

        <div class="top-actions">
            <a href="index.php">← Continue Shopping</a>
        </div>

        <?php if (!empty($msg)) { 
            $msg_class = strpos($msg, 'Error') !== false ? 'error' : 'success';
            echo '<div class="message ' . $msg_class . '">' . htmlspecialchars($msg) . '</div>'; 
        } ?>

        <?php if (empty($items)) { ?>
            <div class="empty-cart-container">
                <div class="empty-cart-icon">📭</div>
                <div class="empty-cart-text">
                    <h2>Your Cart is Empty</h2>
                    <p>Looks like you haven't added anything yet!</p>
                    <a href="index.php" class="btn btn-checkout">Start Shopping</a>
                </div>
            </div>
        <?php } else { ?>
            <form method="POST" action="cart.php">
                <?php echo csrf_input(); ?>
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Unit Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($it['name']); ?></strong></td>
                                <td>Tsh <?php echo number_format($it['price'], 2); ?></td>
                                <td><input type="number" name="qty[<?php echo $it['id']; ?>]" value="<?php echo $it['qty']; ?>" min="1"></td>
                                <td><strong>Tsh <?php echo number_format($it['subtotal'], 2); ?></strong></td>
                                <td>
                                    <form method="POST" action="cart.php" style="display:inline;">
                                        <?php echo csrf_input(); ?>
                                        <input type="hidden" name="product_id" value="<?php echo $it['id']; ?>">
                                        <button type="submit" name="remove_item" class="remove-btn">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="cart-summary">
                    <p>Subtotal: <strong>Tsh <?php echo number_format($total, 2); ?></strong></p>
                    <p class="total">Total: Tsh <?php echo number_format($total, 2); ?></p>
                </div>

                <div class="cart-actions">
                    <button type="submit" name="update_cart" class="btn btn-update">💾 Update Cart</button>
                    <a href="checkout.php" class="btn btn-checkout">✓ Proceed to Checkout</a>
                </div>
            </form>
        <?php } ?>
    </div>
</body>
</html>