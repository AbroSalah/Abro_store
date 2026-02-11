<?php
session_start();
include 'db.php';
include 'helpers.php';

// Only allow admins
if (!is_admin()) {
    header('Location: index.php');
    exit;
}

$msg = '';
$msg_type = 'success'; // 'success' or 'error'
$current_page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF validation
    if (!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) {
        $msg = 'Invalid CSRF token.';
        $msg_type = 'error';
    } else {
        // Update Order Status
        if (isset($_POST['update_order_status']) && isset($_POST['order_id'])) {
            $order_id = intval($_POST['order_id']);
            $status = trim($_POST['order_status']);
            $allowed_statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
            
            if (in_array($status, $allowed_statuses)) {
                if ($stmt = mysqli_prepare($conn, "UPDATE orders SET status = ? WHERE id = ?")) {
                    mysqli_stmt_bind_param($stmt, 'si', $status, $order_id);
                    if (mysqli_stmt_execute($stmt)) {
                        $msg = 'Order status updated successfully.';
                        $msg_type = 'success';
                    } else {
                        $msg = 'Error: ' . mysqli_error($conn);
                        $msg_type = 'error';
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        }

        // Delete single product (with image cleanup)
        if (isset($_POST['delete_btn']) && isset($_POST['delete_id'])) {
            $id = intval($_POST['delete_id']);
            $img = null;
            if ($s = mysqli_prepare($conn, "SELECT image FROM products WHERE id = ?")) {
                mysqli_stmt_bind_param($s, 'i', $id);
                mysqli_stmt_execute($s);
                mysqli_stmt_bind_result($s, $img);
                mysqli_stmt_fetch($s);
                mysqli_stmt_close($s);
            }

            if ($stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?")) {
                mysqli_stmt_bind_param($stmt, 'i', $id);
                if (mysqli_stmt_execute($stmt)) {
                    if (!empty($img) && file_exists(__DIR__ . '/uploads/' . $img)) { @unlink(__DIR__ . '/uploads/' . $img); }
                    $msg = 'Product deleted successfully.';
                    $msg_type = 'success';
                } else {
                    $msg = 'Error: ' . mysqli_error($conn);
                    $msg_type = 'error';
                }
                mysqli_stmt_close($stmt);
            } else {
                $msg = 'Error: ' . mysqli_error($conn);
                $msg_type = 'error';
            }
        }

        // Bulk delete
        if (isset($_POST['bulk_delete']) && isset($_POST['delete_ids']) && is_array($_POST['delete_ids'])) {
            $deleted = 0;
            foreach ($_POST['delete_ids'] as $did) {
                $did = intval($did);
                $img = null;
                if ($s = mysqli_prepare($conn, "SELECT image FROM products WHERE id = ?")) {
                    mysqli_stmt_bind_param($s, 'i', $did);
                    mysqli_stmt_execute($s);
                    mysqli_stmt_bind_result($s, $img);
                    mysqli_stmt_fetch($s);
                    mysqli_stmt_close($s);
                }

                if ($stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?")) {
                    mysqli_stmt_bind_param($stmt, 'i', $did);
                    if (mysqli_stmt_execute($stmt)) {
                        if (!empty($img) && file_exists(__DIR__ . '/uploads/' . $img)) { @unlink(__DIR__ . '/uploads/' . $img); }
                        $deleted++;
                    }
                    mysqli_stmt_close($stmt);
                }
            }
            $msg = $deleted . ' product(s) deleted.';
            $msg_type = 'success';
        }

        // Add product (accepts optional image and description)
        if (isset($_POST['add_product'])) {
            $name = trim($_POST['p_name']);
            $cat = trim($_POST['p_category']);
            $price = $_POST['p_price'];
            $description = trim($_POST['p_description'] ?? '');
            
            // Valid categories
            $valid_categories = [
                'Home Appliances',
                'Computers & Laptops',
                'Smartphones & Tablets',
                'Audio & Headphones',
                'Gaming',
                'Smart Home',
                'TVs & Monitors',
                'Cameras & Photography',
                'Kitchen Appliances',
                'Wearables',
                'Accessories'
            ];

            // Basic validation
            if (strlen($name) < 2 || strlen($name) > 255) {
                $msg = 'Product name must be 2-255 characters.';
                $msg_type = 'error';
            } elseif (!in_array($cat, $valid_categories)) {
                $msg = 'Invalid category selected.';
                $msg_type = 'error';
            } elseif (!is_numeric($price) || floatval($price) < 0) {
                $msg = 'Invalid price.';
                $msg_type = 'error';
            } else {
                $price = floatval($price);
                $imageFile = null;

                // Handle image upload if provided
                if (isset($_FILES['p_image']) && $_FILES['p_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $file = $_FILES['p_image'];
                    if ($file['error'] === UPLOAD_ERR_OK) {
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mime = finfo_file($finfo, $file['tmp_name']);
                        finfo_close($finfo);

                        // Accept any image MIME type
                        if (strpos($mime, 'image/') !== 0) {
                            $msg = 'Invalid image file. Please upload a valid image.';
                            $msg_type = 'error';
                        } elseif ($file['size'] > 2 * 1024 * 1024) {
                            $msg = 'Image too large (max 2MB).';
                            $msg_type = 'error';
                        } else {
                            // Sanitize extension; if missing derive from mime
                            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                            $ext = preg_replace('/[^a-z0-9]+/', '', $ext);
                            if ($ext === '') {
                                $mime_ext_map = [
                                    'image/jpeg' => 'jpg', 'image/pjpeg' => 'jpg',
                                    'image/png'  => 'png', 'image/gif' => 'gif',
                                    'image/webp' => 'webp', 'image/bmp' => 'bmp',
                                    'image/x-icon' => 'ico', 'image/svg+xml' => 'svg'
                                ];
                                $ext = isset($mime_ext_map[$mime]) ? $mime_ext_map[$mime] : 'img';
                            }

                            $filename = uniqid('prod_') . '.' . $ext;
                            $dest = __DIR__ . '/uploads/' . $filename;
                            if (move_uploaded_file($file['tmp_name'], $dest)) {
                                $imageFile = $filename;
                            } else {
                                $msg = 'Failed to move uploaded file.';
                                $msg_type = 'error';
                            }
                        }
                    } else {
                        $msg = 'Upload error.';
                        $msg_type = 'error';
                    }
                }

                if (empty($msg)) {
                    if ($stmt = mysqli_prepare($conn, "INSERT INTO products (name, category, price, image, description) VALUES (?, ?, ?, ?, ?)") ) {
                        $imgParam = $imageFile;
                        // types: name (s), category (s), price (d), image (s), description (s)
                        mysqli_stmt_bind_param($stmt, 'ssdss', $name, $cat, $price, $imgParam, $description);
                        if (mysqli_stmt_execute($stmt)) {
                            $msg = 'Product added successfully.';
                            $msg_type = 'success';
                        } else {
                            $msg = 'Error: ' . mysqli_error($conn);
                            $msg_type = 'error';
                            if (!empty($imageFile) && file_exists(__DIR__ . '/uploads/' . $imageFile)) { @unlink(__DIR__ . '/uploads/' . $imageFile); }
                        }
                        mysqli_stmt_close($stmt);
                    } else {
                        $msg = 'Error: ' . mysqli_error($conn);
                        $msg_type = 'error';
                        if (!empty($imageFile) && file_exists(__DIR__ . '/uploads/' . $imageFile)) { @unlink(__DIR__ . '/uploads/' . $imageFile); }
                    }
                }
            }
        }

        // Toggle admin status for a user (admin management)
        if (isset($_POST['toggle_admin']) && isset($_POST['user_id'])) {
            $uid = intval($_POST['user_id']);
            // Prevent changing your own admin status
            if ($uid == $_SESSION['user_id']) {
                $msg = 'You cannot change your own admin status.';
                $msg_type = 'error';
            } else {
                $make = (isset($_POST['make_admin']) && $_POST['make_admin'] == '1') ? 1 : 0;
                if ($stmt = mysqli_prepare($conn, "UPDATE users SET is_admin = ? WHERE id = ?")) {
                    mysqli_stmt_bind_param($stmt, 'ii', $make, $uid);
                    if (mysqli_stmt_execute($stmt)) {
                        $msg = 'User updated successfully.';
                        $msg_type = 'success';
                    } else {
                        $msg = 'Error: ' . mysqli_error($conn);
                        $msg_type = 'error';
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    $msg = 'Error: ' . mysqli_error($conn);
                    $msg_type = 'error';
                }
            }
        }
    }
}

// ========== DASHBOARD DATA ==========
// Get total users
$total_users = 0;
if ($res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM users")) {
    $row = mysqli_fetch_assoc($res);
    $total_users = $row['cnt'];
}

// Get total products
$total_products = 0;
if ($res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM products")) {
    $row = mysqli_fetch_assoc($res);
    $total_products = $row['cnt'];
}

// Get total orders
$total_orders = 0;
if ($res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM orders")) {
    $row = mysqli_fetch_assoc($res);
    $total_orders = $row['cnt'];
}

// Get pending orders count
$pending_orders = 0;
if ($res = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM orders WHERE status = 'pending'")) {
    $row = mysqli_fetch_assoc($res);
    $pending_orders = $row['cnt'];
}

// ========== ORDERS PAGE DATA ==========
$orders = [];
$search = trim(isset($_GET['order_search']) ? $_GET['order_search'] : '');

if ($current_page === 'orders') {
    $query = "SELECT o.id, o.user_id, o.total, o.status, o.created_at, u.username, u.email 
              FROM orders o 
              JOIN users u ON o.user_id = u.id 
              WHERE u.username LIKE ? OR u.email LIKE ? OR o.id LIKE ?
              ORDER BY o.created_at DESC";
    $like = '%' . $search . '%';
    
    if ($stmt = mysqli_prepare($conn, $query)) {
        mysqli_stmt_bind_param($stmt, 'sss', $like, $like, $like);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $orders[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
}

// ========== PRODUCTS PAGE DATA ==========
$products = [];
$search_prod = trim(isset($_GET['search']) ? $_GET['search'] : '');
$page_num = max(1, intval(isset($_GET['page_num']) ? $_GET['page_num'] : 1));
$perPage = 12;
$offset = ($page_num - 1) * $perPage;
$total_prods = 0;
$totalPages = 1;
$like_prod = '%' . $search_prod . '%';

if ($current_page === 'products') {
    // total count
    if ($countStmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM products WHERE name LIKE ? OR category LIKE ?")) {
        mysqli_stmt_bind_param($countStmt, 'ss', $like_prod, $like_prod);
        mysqli_stmt_execute($countStmt);
        mysqli_stmt_bind_result($countStmt, $total_prods);
        mysqli_stmt_fetch($countStmt);
        mysqli_stmt_close($countStmt);
    }

    $totalPages = ($total_prods > 0) ? ceil($total_prods / $perPage) : 1;

    // fetch page
    if ($stmt = mysqli_prepare($conn, "SELECT id, name, category, price, image FROM products WHERE name LIKE ? OR category LIKE ? ORDER BY id DESC LIMIT ? OFFSET ?")) {
        mysqli_stmt_bind_param($stmt, 'ssii', $like_prod, $like_prod, $perPage, $offset);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($r = mysqli_fetch_assoc($res)) {
            $products[] = $r;
        }
        mysqli_stmt_close($stmt);
    }
}

// ========== USERS PAGE DATA ==========
$users = [];
if ($current_page === 'users') {
    $ures = mysqli_query($conn, "SELECT id, username, email, is_admin FROM users ORDER BY id DESC");
    if ($ures) {
        while ($u = mysqli_fetch_assoc($ures)) {
            $users[] = $u;
        }
    }
}

// ========== ORDERS WITH ITEMS ==========
$order_details = [];
if ($current_page === 'orders' && isset($_GET['order_id'])) {
    $oid = intval($_GET['order_id']);
    $query = "SELECT oi.*, p.name, p.image FROM order_items oi 
              JOIN products p ON oi.product_id = p.id 
              WHERE oi.order_id = ?";
    if ($stmt = mysqli_prepare($conn, $query)) {
        mysqli_stmt_bind_param($stmt, 'i', $oid);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $order_details[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - ABRO STORE</title>
    <link rel="stylesheet" href="style.css">
    <style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: #f5f7fa;
    color: #333;
}

.admin-container {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */
.admin-sidebar {
    width: 260px;
    background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
    color: white;
    padding: 20px 0;
    position: fixed;
    left: 0;
    top: 0;
    height: 100vh;
    overflow-y: auto;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
}

.admin-logo {
    padding: 20px;
    text-align: center;
    border-bottom: 2px solid rgba(255,255,255,0.1);
    margin-bottom: 20px;
}

.admin-logo h2 {
    font-size: 1.5em;
    color: #3498db;
    margin-bottom: 5px;
}

.admin-logo p {
    font-size: 0.85em;
    color: #bdc3c7;
}

.admin-nav {
    list-style: none;
}

.admin-nav li {
    margin: 0;
}

.admin-nav a {
    display: block;
    padding: 15px 20px;
    color: #ecf0f1;
    text-decoration: none;
    transition: all 0.3s ease;
    border-left: 4px solid transparent;
}

.admin-nav a:hover {
    background: rgba(255,255,255,0.1);
    border-left-color: #3498db;
    padding-left: 25px;
}

.admin-nav a.active {
    background: #3498db;
    border-left-color: #2ecc71;
    color: white;
}

.admin-nav a .icon {
    margin-right: 10px;
    font-size: 1.1em;
}

.admin-logout {
    position: absolute;
    bottom: 20px;
    width: 100%;
    padding: 0 20px;
}

.admin-logout a {
    display: block;
    padding: 12px;
    background: #e74c3c;
    color: white;
    text-align: center;
    border-radius: 5px;
    text-decoration: none;
    transition: all 0.3s ease;
}

.admin-logout a:hover {
    background: #c0392b;
}

/* MAIN CONTENT */
.admin-content {
    margin-left: 260px;
    flex: 1;
    padding: 30px;
}

.admin-header {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    margin-bottom: 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.admin-header h1 {
    font-size: 2em;
    color: #2c3e50;
}

.admin-user {
    color: #7f8c8d;
    font-size: 0.95em;
}

.admin-user strong {
    color: #2ecc71;
}

/* MESSAGE */
.admin-message {
    padding: 15px 20px;
    border-radius: 6px;
    margin-bottom: 20px;
    border-left: 4px solid;
}

.admin-message.success {
    background: #d4edda;
    color: #155724;
    border-color: #28a745;
}

.admin-message.error {
    background: #f8d7da;
    color: #721c24;
    border-color: #f5c6cb;
}

/* DASHBOARD CARDS */
.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.dashboard-card {
    background: white;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    text-align: center;
    transition: all 0.3s ease;
}

.dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}

.dashboard-card .number {
    font-size: 2.5em;
    font-weight: bold;
    color: #3498db;
    margin: 10px 0;
}

.dashboard-card .label {
    color: #7f8c8d;
    font-size: 0.95em;
}

.dashboard-card.warning .number {
    color: #f39c12;
}

.dashboard-card.danger .number {
    color: #e74c3c;
}

.dashboard-card.success .number {
    color: #27ae60;
}

/* SECTIONS */
.admin-section {
    display: none;
    animation: fadeIn 0.3s ease;
}

.admin-section.active {
    display: block;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.section-card {
    background: white;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    margin-bottom: 25px;
    border-top: 4px solid #667eea;
    transition: box-shadow 0.3s ease;
}

.section-card:hover {
    box-shadow: 0 4px 16px rgba(0,0,0,0.1);
}

.section-card h2 {
    color: #2c3e50;
    margin-bottom: 20px;
    font-size: 1.5em;
    font-weight: 600;
    letter-spacing: -0.5px;
    position: relative;
    padding-bottom: 12px;
}

.section-card h2::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 50px;
    height: 3px;
    background: linear-gradient(90deg, #667eea, #764ba2);
    border-radius: 2px;
}

/* FORMS */
.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #2c3e50;
    font-size: 0.95em;
    letter-spacing: 0.3px;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 11px 13px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-family: inherit;
    font-size: 0.95em;
    transition: all 0.3s ease;
    background: #f9fafb;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    background: white;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: #3498db;
    box-shadow: 0 0 5px rgba(52, 152, 219, 0.3);
}

/* TABLES */
.admin-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    background: white;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border-radius: 6px;
    overflow: hidden;
}

.admin-table thead {
    background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
    border-bottom: 3px solid #1a252f;
}

.admin-table th {
    padding: 16px 12px;
    text-align: left;
    color: white;
    font-weight: 600;
    font-size: 0.9em;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}

.admin-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #ecf0f1;
    color: #2c3e50;
    font-size: 0.95em;
}

.admin-table tbody tr {
    transition: background-color 0.2s ease, box-shadow 0.2s ease;
}

.admin-table tbody tr:hover {
    background: #f8fafc;
    box-shadow: inset 0 0 8px rgba(0,0,0,0.03);
}

.admin-table tbody tr:last-child td {
    border-bottom: none;
}

/* BUTTONS */
.btn {
    padding: 10px 15px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 500;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s ease;
    font-size: 0.9em;
}

.btn-primary {
    background: #3498db;
    color: white;
}

.btn-primary:hover {
    background: #2980b9;
}

.btn-success {
    background: #27ae60;
    color: white;
}

.btn-success:hover {
    background: #229954;
}

.btn-warning {
    background: #f39c12;
    color: white;
}

.btn-warning:hover {
    background: #d68910;
}

.btn-danger {
    background: #e74c3c;
    color: white;
}

.btn-danger:hover {
    background: #c0392b;
}

.btn-sm {
    padding: 6px 10px;
    font-size: 0.85em;
}

/* PRODUCT GRID */
.product-grid-admin {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 15px;
    margin-top: 20px;
}

.product-card {
    background: white;
    border-radius: 6px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}

.product-card:hover {
    box-shadow: 0 5px 15px rgba(0,0,0,0.15);
    transform: translateY(-3px);
}

.product-card img {
    width: 100%;
    height: 150px;
    object-fit: cover;
    background: #ecf0f1;
}

.product-card-content {
    padding: 12px;
}

.product-card-content h3 {
    font-size: 0.95em;
    margin-bottom: 5px;
    color: #2c3e50;
}

.product-card-content .price {
    color: #27ae60;
    font-weight: bold;
    margin: 5px 0;
}

.product-card-content .actions {
    display: flex;
    gap: 5px;
    margin-top: 10px;
}

/* SEARCH */
.search-box {
    margin-bottom: 20px;
}

.search-box input {
    padding: 10px 15px;
    border: 2px solid #ddd;
    border-radius: 5px;
    width: 100%;
    max-width: 400px;
    font-size: 0.95em;
}

.search-box button {
    margin-left: 10px;
}

/* ORDER DETAILS */
.order-summary {
    background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
    padding: 25px;
    border-radius: 8px;
    margin: 20px 0;
    border-left: 5px solid #667eea;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.order-summary p {
    margin: 12px 0;
    font-size: 0.95em;
    line-height: 1.6;
    display: flex;
    align-items: center;
}

.order-summary strong {
    display: inline-block;
    min-width: 130px;
    color: #2c3e50;
    font-weight: 600;
}

.order-summary span {
    color: #34495e;
}

.badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.8em;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.badge-pending {
    background: #fef08a;
    color: #92400e;
    border: 1px solid #fed7aa;
}

.badge-processing {
    background: #bfdbfe;
    color: #1e3a8a;
    border: 1px solid #93c5fd;
}

.badge-shipped {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #a7f3d0;
}

.badge-delivered {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
}

.badge-cancelled {
    background: #fee2e2;
    color: #7c2d12;
    border: 1px solid #fecaca;
}

/* PAGINATION */
.pagination {
    margin-top: 20px;
    display: flex;
    gap: 5px;
}

.pagination a,
.pagination span {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    text-decoration: none;
    color: #3498db;
    transition: all 0.3s ease;
}

.pagination a:hover,
.pagination .active {
    background: #3498db;
    color: white;
    border-color: #3498db;
}

.pagination .active {
    cursor: default;
}

@media (max-width: 768px) {
    .admin-sidebar {
        width: 200px;
    }

    .admin-content {
        margin-left: 200px;
        padding: 15px;
    }

    .dashboard-grid {
        grid-template-columns: 1fr;
    }

    .admin-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }

    .product-grid-admin {
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    }
}
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- SIDEBAR -->
        <div class="admin-sidebar">
            <div class="admin-logo">
                <h2>ABRO STORE</h2>
                <p>Admin Panel</p>
            </div>

            <ul class="admin-nav">
                <li>
                    <a href="?page=dashboard" class="<?php echo ($current_page === 'dashboard') ? 'active' : ''; ?>">
                        <span class="icon">📊</span> Dashboard
                    </a>
                </li>
                <li>
                    <a href="?page=orders" class="<?php echo ($current_page === 'orders') ? 'active' : ''; ?>">
                        <span class="icon">📦</span> Order Management
                    </a>
                </li>
                <li>
                    <a href="?page=products" class="<?php echo ($current_page === 'products') ? 'active' : ''; ?>">
                        <span class="icon">🛍️</span> Products
                    </a>
                </li>
                <li>
                    <a href="?page=users" class="<?php echo ($current_page === 'users') ? 'active' : ''; ?>">
                        <span class="icon">👥</span> User Management
                    </a>
                </li>
            </ul>

            <div class="admin-logout">
                <a href="logout.php">🚪 Logout</a>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="admin-content">
            <div class="admin-header">
                <h1><?php 
                    switch($current_page) {
                        case 'dashboard': echo 'Dashboard'; break;
                        case 'orders': echo 'Order Management'; break;
                        case 'products': echo 'Products Management'; break;
                        case 'users': echo 'User Management'; break;
                        default: echo 'Admin Panel'; break;
                    }
                ?></h1>
                <div class="admin-user">
                    Logged in as: <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
                </div>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="admin-message <?php echo $msg_type; ?>">
                    <?php echo htmlspecialchars($msg); ?>
                </div>
            <?php endif; ?>

            <!-- ========== DASHBOARD PAGE ========== -->
            <div class="admin-section <?php echo ($current_page === 'dashboard') ? 'active' : ''; ?>">
                <div class="dashboard-grid">
                    <div class="dashboard-card success">
                        <div class="label">Total Users</div>
                        <div class="number"><?php echo $total_users; ?></div>
                    </div>
                    <div class="dashboard-card">
                        <div class="label">Total Products</div>
                        <div class="number"><?php echo $total_products; ?></div>
                    </div>
                    <div class="dashboard-card">
                        <div class="label">Total Orders</div>
                        <div class="number"><?php echo $total_orders; ?></div>
                    </div>
                    <div class="dashboard-card warning">
                        <div class="label">Pending Orders</div>
                        <div class="number"><?php echo $pending_orders; ?></div>
                    </div>
                </div>

                <div class="section-card">
                    <h2>📈 Quick Stats</h2>
                    <p style="margin: 10px 0;"><strong>Total Users:</strong> <?php echo $total_users; ?> registered users</p>
                    <p style="margin: 10px 0;"><strong>Total Products:</strong> <?php echo $total_products; ?> products in store</p>
                    <p style="margin: 10px 0;"><strong>Total Orders:</strong> <?php echo $total_orders; ?> orders received</p>
                    <p style="margin: 10px 0; color: #f39c12;"><strong>⚠️ Pending Orders:</strong> <?php echo $pending_orders; ?> orders awaiting action</p>
                </div>
            </div>

            <!-- ========== ORDER MANAGEMENT PAGE ========== -->
            <div class="admin-section <?php echo ($current_page === 'orders') ? 'active' : ''; ?>">
                <?php if (isset($_GET['order_id']) && isset($_GET['view']) && $_GET['view'] === 'details'): ?>
                    <!-- ORDER DETAILS VIEW -->
                    <div class="section-card">
                        <h2>Order #<?php echo intval($_GET['order_id']); ?> Details</h2>
                        <div><a href="?page=orders" class="btn btn-primary">← Back to Orders</a></div>

                        <?php
                        $order_id = intval($_GET['order_id']);
                        $order_info = null;
                        if ($res = mysqli_query($conn, "SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = $order_id")) {
                            $order_info = mysqli_fetch_assoc($res);
                        }
                        ?>

                        <?php if ($order_info): ?>
                            <div class="order-summary">
                                <p><strong>Order ID:</strong> #<?php echo $order_info['id']; ?></p>
                                <p><strong>Customer:</strong> <?php echo htmlspecialchars($order_info['username']); ?> (<?php echo htmlspecialchars($order_info['email']); ?>)</p>
                                <p><strong>Total:</strong> Tsh <?php echo number_format((float)$order_info['total'], 2); ?></p>
                                <p><strong>Status:</strong> <span class="badge badge-<?php echo htmlspecialchars($order_info['status']); ?>"><?php echo htmlspecialchars($order_info['status']); ?></span></p>
                                <p><strong>Order Date:</strong> <?php echo date('M d, Y H:i', strtotime($order_info['created_at'])); ?></p>
                            </div>

                            <!-- UPDATE STATUS FORM -->
                            <form method="POST" style="margin: 20px 0;">
                                <?php echo csrf_input(); ?>
                                <input type="hidden" name="order_id" value="<?php echo $order_info['id']; ?>">
                                <div class="form-group" style="max-width: 300px;">
                                    <label>Update Order Status</label>
                                    <select name="order_status" required>
                                        <option value="pending" <?php echo ($order_info['status'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                                        <option value="processing" <?php echo ($order_info['status'] === 'processing') ? 'selected' : ''; ?>>Processing</option>
                                        <option value="shipped" <?php echo ($order_info['status'] === 'shipped') ? 'selected' : ''; ?>>Shipped</option>
                                        <option value="delivered" <?php echo ($order_info['status'] === 'delivered') ? 'selected' : ''; ?>>Delivered</option>
                                        <option value="cancelled" <?php echo ($order_info['status'] === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                    <button type="submit" name="update_order_status" class="btn btn-success" style="margin-top: 10px;">Update Status</button>
                                </div>
                            </form>

                            <!-- ORDER ITEMS TABLE -->
                            <h3 style="margin-top: 25px; margin-bottom: 15px;">📋 Items in Order</h3>
                            <?php if (count($order_details) > 0): ?>
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Quantity</th>
                                            <th>Price</th>
                                            <th>Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($order_details as $item): ?>
                                            <tr>
                                                <td>
                                                    <?php if (!empty($item['image']) && file_exists(__DIR__ . '/uploads/' . $item['image'])): ?>
                                                        <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px; margin-right: 10px;">
                                                    <?php endif; ?>
                                                    <?php echo htmlspecialchars($item['name']); ?>
                                                </td>
                                                <td><?php echo intval($item['qty']); ?></td>
                                                <td>Tsh <?php echo number_format((float)$item['price'], 2); ?></td>
                                                <td><strong>Tsh <?php echo number_format((float)($item['qty'] * $item['price']), 2); ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <div style="text-align: right; margin-top: 15px; font-size: 1.2em;">
                                    <strong>Order Total: Tsh <?php echo number_format((float)$order_info['total'], 2); ?></strong>
                                </div>
                            <?php else: ?>
                                <p>No items found in this order.</p>
                            <?php endif; ?>
                        <?php else: ?>
                            <p>Order not found.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <!-- ORDERS LIST VIEW -->
                    <div class="section-card">
                        <div class="search-box">
                            <form method="GET" action="admin.php" style="display: flex; gap: 10px;">
                                <input type="hidden" name="page" value="orders">
                                <input type="text" name="order_search" placeholder="Search by username, email, or order ID..." value="<?php echo htmlspecialchars($search); ?>">
                                <button type="submit" class="btn btn-primary">Search</button>
                            </form>
                        </div>

                        <?php if (count($orders) > 0): ?>
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Email</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td><strong>#<?php echo $order['id']; ?></strong></td>
                                            <td><?php echo htmlspecialchars($order['username']); ?></td>
                                            <td><?php echo htmlspecialchars($order['email']); ?></td>
                                            <td><strong>Tsh <?php echo number_format((float)$order['total'], 2); ?></strong></td>
                                            <td><span class="badge badge-<?php echo htmlspecialchars($order['status']); ?>"><?php echo htmlspecialchars($order['status']); ?></span></td>
                                            <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                            <td><a href="?page=orders&view=details&order_id=<?php echo $order['id']; ?>" class="btn btn-primary btn-sm">View</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p style="color: #7f8c8d; margin-top: 20px;">No orders found.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ========== PRODUCTS PAGE ========== -->
            <div class="admin-section <?php echo ($current_page === 'products') ? 'active' : ''; ?>">
                <!-- ADD PRODUCT FORM -->
                <div class="section-card">
                    <h2>➕ Add New Product</h2>
                    <form method="POST" action="admin.php?page=products" enctype="multipart/form-data">
                        <?php echo csrf_input(); ?>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <div class="form-group">
                                <label>Product Name *</label>
                                <input type="text" name="p_name" placeholder="Product name" required>
                            </div>
                            <div class="form-group">
                                <label>Category *</label>
                                <select name="p_category" required>
                                    <option value="">-- Select a Category --</option>
                                    <option value="Home Appliances">🍳 Home Appliances</option>
                                    <option value="Computers & Laptops">💻 Computers & Laptops</option>
                                    <option value="Smartphones & Tablets">📱 Smartphones & Tablets</option>
                                    <option value="Audio & Headphones">🎧 Audio & Headphones</option>
                                    <option value="Gaming">🎮 Gaming</option>
                                    <option value="Smart Home">🏡 Smart Home</option>
                                    <option value="TVs & Monitors">📺 TVs & Monitors</option>
                                    <option value="Cameras & Photography">📷 Cameras & Photography</option>
                                    <option value="Kitchen Appliances">🥘 Kitchen Appliances</option>
                                    <option value="Wearables">⌚ Wearables</option>
                                    <option value="Accessories">🎁 Accessories</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Price (Tsh) *</label>
                                <input type="number" name="p_price" placeholder="Price" step="0.01" required>
                            </div>
                            <div class="form-group">
                                <label>Product Image (Optional)</label>
                                <input type="file" name="p_image" accept="image/*">
                            </div>
                        </div>
                        <div class="form-group" style="margin-top: 15px;">
                            <label>Description (Optional)</label>
                            <textarea name="p_description" placeholder="Enter detailed product description..." rows="5" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; font-size: 1em;"></textarea>
                        </div>
                        <button type="submit" name="add_product" class="btn btn-success">Upload Product to Store</button>
                    </form>
                </div>

                <!-- PRODUCTS LIST -->
                <div class="section-card">
                    <h2>📦 Products (Total: <?php echo $total_products; ?>)</h2>

                    <div class="search-box">
                        <form method="GET" action="admin.php" style="display: flex; gap: 10px;">
                            <input type="hidden" name="page" value="products">
                            <input type="text" name="search" placeholder="Search products by name or category..." value="<?php echo htmlspecialchars($search_prod); ?>">
                            <button type="submit" class="btn btn-primary">Search</button>
                        </form>
                    </div>

                    <?php if (count($products) > 0): ?>
                        <form method="POST" action="admin.php?page=products" id="bulkForm" onsubmit="return confirmBulkDelete();">
                            <?php echo csrf_input(); ?>
                            <div style="margin-bottom: 15px;">
                                <label style="display: flex; align-items: center; gap: 10px;">
                                    <input type="checkbox" id="select_all"> 
                                    <span>Select All</span>
                                </label>
                                <button type="submit" name="bulk_delete" class="btn btn-danger" style="margin-top: 10px;">🗑️ Delete Selected</button>
                            </div>

                            <div class="product-grid-admin">
                                <?php foreach ($products as $row): ?>
                                    <div class="product-card">
                                        <?php if (!empty($row['image']) && file_exists(__DIR__ . '/uploads/' . $row['image'])): ?>
                                            <img src="uploads/<?php echo htmlspecialchars($row['image']); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>">
                                        <?php else: ?>
                                            <div style="width: 100%; height: 150px; background: #ecf0f1; display: flex; align-items: center; justify-content: center; color: #7f8c8d;">No Image</div>
                                        <?php endif; ?>
                                        <div class="product-card-content">
                                            <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                                            <p style="font-size: 0.85em; color: #7f8c8d;"><?php echo htmlspecialchars($row['category']); ?></p>
                                            <div class="price">Tsh <?php echo number_format((float)$row['price'], 2); ?></div>
                                            <div class="actions">
                                                <label style="margin: 0;"><input type="checkbox" name="delete_ids[]" value="<?php echo $row['id']; ?>"></label>
                                                <a href="edit_product.php?id=<?php echo $row['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                                                <form method="POST" action="admin.php?page=products" style="display: inline; margin: 0;" onsubmit="return confirm('Delete this product?');">
                                                    <?php echo csrf_input(); ?>
                                                    <input type="hidden" name="delete_id" value="<?php echo $row['id']; ?>">
                                                    <button type="submit" name="delete_btn" class="btn btn-danger btn-sm">Delete</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </form>

                        <!-- PAGINATION -->
                        <?php if ($totalPages > 1): ?>
                            <div class="pagination">
                                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                    <?php if ($p == $page_num): ?>
                                        <span class="active"><?php echo $p; ?></span>
                                    <?php else: ?>
                                        <a href="?page=products&page_num=<?php echo $p; ?>&search=<?php echo urlencode($search_prod); ?>"><?php echo $p; ?></a>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p style="color: #7f8c8d; margin-top: 20px;">No products found.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ========== USER MANAGEMENT PAGE ========== -->
            <div class="admin-section <?php echo ($current_page === 'users') ? 'active' : ''; ?>">
                <div class="section-card">
                    <h2>👥 User Management (Total: <?php echo $total_users; ?>)</h2>

                    <?php if (count($users) > 0): ?>
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Admin Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($u['username']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                                        <td>
                                            <?php if ($u['is_admin']): ?>
                                                <span class="badge badge-shipped">Admin</span>
                                            <?php else: ?>
                                                <span class="badge badge-pending">User</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                                <form method="POST" action="admin.php?page=users" style="display: inline; margin: 0;">
                                                    <?php echo csrf_input(); ?>
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <?php if ($u['is_admin']): ?>
                                                        <input type="hidden" name="make_admin" value="0">
                                                        <button type="submit" name="toggle_admin" class="btn btn-warning btn-sm">Revoke Admin</button>
                                                    <?php else: ?>
                                                        <input type="hidden" name="make_admin" value="1">
                                                        <button type="submit" name="toggle_admin" class="btn btn-success btn-sm">Make Admin</button>
                                                    <?php endif; ?>
                                                </form>
                                            <?php else: ?>
                                                <span style="color: #7f8c8d; font-style: italic;">Your Account</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="color: #7f8c8d; margin-top: 20px;">No users found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Select/deselect all checkboxes
        document.getElementById('select_all')?.addEventListener('change', function() {
            const checked = this.checked;
            document.querySelectorAll('input[name="delete_ids[]"]').forEach(function(cb){ cb.checked = checked; });
        });

        function confirmBulkDelete() {
            const anyChecked = Array.from(document.querySelectorAll('input[name="delete_ids[]"]')).some(cb => cb.checked);
            if (!anyChecked) { alert('No items selected.'); return false; }
            return confirm('Delete selected products? This cannot be undone.');
        }

        // Toggle password visibility
        function togglePassword(userId) {
            const pwdField = document.getElementById('pwd_' + userId);
            const hiddenInput = document.getElementById('pwd_hidden_' + userId);
            const visibleInput = document.getElementById('pwd_visible_' + userId);
            const button = event.target;

            if (visibleInput.value === 'hidden') {
                pwdField.textContent = hiddenInput.value;
