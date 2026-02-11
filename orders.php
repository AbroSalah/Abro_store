<?php
session_start();
include 'db.php';
include 'helpers.php';
require_login();

// Admins can see all orders
$isAdmin = is_admin();

if ($isAdmin) {
    $orders_res = mysqli_query($conn, "SELECT o.*, u.username FROM orders o LEFT JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC");
} else {
    $uid = $_SESSION['user_id'];
    $orders_res = mysqli_prepare($conn, "SELECT o.*, u.username FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.user_id = ? ORDER BY o.created_at DESC");
    mysqli_stmt_bind_param($orders_res, 'i', $uid);
    mysqli_stmt_execute($orders_res);
    $orders_res = mysqli_stmt_get_result($orders_res);
}

$orders = [];
if ($orders_res) {
    while ($o = mysqli_fetch_assoc($orders_res)) {
        $orders[] = $o;
    }
}

// Fetch items for a given order when viewing details (optional simple view)
function get_items($conn, $order_id) {
    $items = [];
    if ($stmt = mysqli_prepare($conn, "SELECT oi.qty, oi.price, p.name FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?")) {
        mysqli_stmt_bind_param($stmt, 'i', $order_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($r = mysqli_fetch_assoc($res)) {
            $items[] = $r;
        }
        mysqli_stmt_close($stmt);
    }
    return $items;
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Orders - ABRO STORE</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #2c3e50;
        }

        .orders-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 40px;
            color: #2c3e50;
        }

        .page-header h1 {
            font-size: 2.5em;
            margin: 0 0 10px 0;
            font-weight: 600;
            letter-spacing: -0.5px;
        }

        .breadcrumb {
            margin-top: 15px;
        }

        .breadcrumb a {
            color: #3498db;
            text-decoration: none;
            font-size: 0.95em;
            transition: color 0.3s ease;
        }

        .breadcrumb a:hover {
            color: #2980b9;
            text-decoration: underline;
        }

        .no-orders {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            font-size: 1.1em;
            color: #7f8c8d;
        }

        .order-item {
            background: white;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: box-shadow 0.3s ease, transform 0.3s ease;
            overflow: hidden;
        }

        .order-item:hover {
            box-shadow: 0 4px 16px rgba(0,0,0,0.15);
            transform: translateY(-2px);
        }

        .order-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .order-header h3 {
            margin: 0;
            font-size: 1.3em;
            font-weight: 600;
        }

        .order-meta {
            font-size: 0.9em;
            opacity: 0.9;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending {
            background-color: rgba(241, 196, 15, 0.3);
            color: #d68910;
        }

        .status-processing {
            background-color: rgba(52, 152, 219, 0.3);
            color: #2980b9;
        }

        .status-shipped {
            background-color: rgba(155, 89, 182, 0.3);
            color: #8e44ad;
        }

        .status-delivered {
            background-color: rgba(46, 204, 113, 0.3);
            color: #27ae60;
        }

        .status-cancelled {
            background-color: rgba(231, 76, 60, 0.3);
            color: #c0392b;
        }

        .order-body {
            padding: 20px;
        }

        .order-items-section {
            margin-top: 15px;
        }

        .order-items-section h4 {
            margin: 0 0 12px 0;
            color: #2c3e50;
            font-size: 0.95em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #ecf0f1;
            padding-bottom: 10px;
        }

        .order-items-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .order-items-list li {
            padding: 10px 0;
            border-bottom: 1px solid #ecf0f1;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .order-items-list li:last-child {
            border-bottom: none;
        }

        .item-name {
            flex: 1;
            color: #2c3e50;
            font-weight: 500;
        }

        .item-qty-price {
            text-align: right;
            color: #7f8c8d;
            font-size: 0.95em;
        }

        .item-qty-price strong {
            color: #2c3e50;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="orders-container">
        <div class="page-header">
            <h1><?php echo $isAdmin ? 'All Orders' : 'My Orders'; ?></h1>
            <p class="breadcrumb"><a href="index.php">← Return to Store</a></p>
        </div>

        <?php if (empty($orders)): ?>
            <div class="no-orders">
                <p>📦 No orders found yet.</p>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $o): ?>
                <div class="order-item">
                    <div class="order-header">
                        <div>
                            <h3>Order #<?php echo $o['id']; ?></h3>
                            <p class="order-meta"><?php echo htmlspecialchars($o['username']); ?> • <?php echo date('M d, Y', strtotime($o['created_at'])); ?></p>
                        </div>
                        <span class="status-badge status-<?php echo htmlspecialchars($o['status']); ?>"><?php echo htmlspecialchars($o['status']); ?></span>
                    </div>
                    <div class="order-body">
                        <div class="order-items-section">
                            <h4>Items Ordered</h4>
                            <?php $items = get_items($conn, $o['id']); ?>
                            <ul class="order-items-list">
                                <?php foreach ($items as $it): ?>
                                    <li>
                                        <span class="item-name"><?php echo htmlspecialchars($it['name']); ?></span>
                                        <span class="item-qty-price"><?php echo $it['qty']; ?> x <strong>Tsh <?php echo number_format($it['price'], 2); ?></strong></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>