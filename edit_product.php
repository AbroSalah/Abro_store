<?php
session_start();
include 'db.php';
include 'helpers.php';

// Only admins
if (!is_admin()) {
    header('Location: index.php');
    exit;
}

$msg = '';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: admin.php');
    exit;
}

$id = intval($_GET['id']);

// Fetch product
if ($stmt = mysqli_prepare($conn, "SELECT id, name, category, price, image, description FROM products WHERE id = ? LIMIT 1")) {
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $pid, $pname, $pcat, $pprice, $pimage, $pdesc);
    if (!mysqli_stmt_fetch($stmt)) {
        mysqli_stmt_close($stmt);
        header('Location: admin.php');
        exit;
    }
    mysqli_stmt_close($stmt);
} else {
    die('DB error: ' . mysqli_error($conn));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) {
        $msg = 'Invalid CSRF token.';
    } else {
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

        if (strlen($name) < 2 || strlen($name) > 255) {
            $msg = 'Product name must be 2-255 characters.';
        } elseif (!in_array($cat, $valid_categories)) {
            $msg = 'Invalid category selected.';
        } elseif (!is_numeric($price) || floatval($price) < 0) {
            $msg = 'Invalid price.';
        } else {
            $price = floatval($price);
            $newImage = $pimage; // default keep old

            // Handle upload (optional)
            if (isset($_FILES['p_image']) && $_FILES['p_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $file = $_FILES['p_image'];
                if ($file['error'] === UPLOAD_ERR_OK) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = finfo_file($finfo, $file['tmp_name']);
                    finfo_close($finfo);

                    if (strpos($mime, 'image/') !== 0) {
                        $msg = 'Invalid image file. Please upload a valid image.';
                    } elseif ($file['size'] > 2 * 1024 * 1024) {
                        $msg = 'Image too large (max 2MB).';
                    } else {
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
                            // remove old image if exists
                            if (!empty($pimage) && file_exists(__DIR__ . '/uploads/' . $pimage)) {
                                @unlink(__DIR__ . '/uploads/' . $pimage);
                            }
                            $newImage = $filename;
                        } else {
                            $msg = 'Failed to move uploaded file.';
                        }
                    }
                } else {
                    $msg = 'Upload error.';
                }
            }

            if (empty($msg)) {
                if ($stmt = mysqli_prepare($conn, "UPDATE products SET name = ?, category = ?, price = ?, image = ?, description = ? WHERE id = ?")) {
                    mysqli_stmt_bind_param($stmt, 'ssdssi', $name, $cat, $price, $newImage, $description, $id);
                    if (mysqli_stmt_execute($stmt)) {
                        $msg = 'Product updated successfully.';
                        // refresh current values
                        $pname = $name; $pcat = $cat; $pprice = $price; $pimage = $newImage; $pdesc = $description;
                    } else {
                        $msg = 'DB error: ' . mysqli_error($conn);
                    }
                    mysqli_stmt_close($stmt);
                } else {
                    $msg = 'DB error: ' . mysqli_error($conn);
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Product - ABRO STORE</title>
    <link rel="stylesheet" href="style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        .edit-container {
            max-width: 700px;
            margin: 40px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .edit-header {
            margin-bottom: 30px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 20px;
        }

        .edit-header h1 {
            color: #2c3e50;
            font-size: 2em;
            margin-bottom: 10px;
        }

        .edit-header a {
            display: inline-block;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            padding: 8px 15px;
            border: 2px solid #667eea;
            border-radius: 6px;
        }

        .edit-header a:hover {
            background: #667eea;
            color: white;
        }

        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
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

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 0.95em;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.95em;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 8px rgba(102, 126, 234, 0.2);
        }

        .current-image {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #ecf0f1;
        }

        .current-image h4 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 0.9em;
        }

        .current-image img {
            max-width: 200px;
            height: auto;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            padding: 5px;
        }

        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 14px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 1em;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: #ecf0f1;
            color: #2c3e50;
        }

        .btn-secondary:hover {
            background: #bdc3c7;
        }

        .required {
            color: #e74c3c;
        }

        @media (max-width: 768px) {
            .edit-container {
                margin: 20px;
                padding: 20px;
            }

            .button-group {
                flex-direction: column;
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
        <h1>🛍️ ABRO STORE</h1>
        <nav class="main-nav">
            <a href="index.php">Home</a> | 
            <a href="cart.php">Cart</a> | 
            <a href="contacts.php">Contact Us</a>
            <a href="admin.php">Admin Panel</a>
        </nav>
    </header>

    <div class="edit-container">
        <div class="edit-header">
            <h1>✏️ Edit Product</h1>
            <a href="admin.php?page=products">⬅️ Back to Products</a>
        </div>

        <?php if (!empty($msg)): ?>
            <div class="message <?php echo (strpos($msg, 'updated') !== false) ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="edit_product.php?id=<?php echo $id; ?>" enctype="multipart/form-data">
            <?php echo csrf_input(); ?>

            <div class="form-group">
                <label for="p_name">Product Name <span class="required">*</span></label>
                <input type="text" id="p_name" name="p_name" value="<?php echo htmlspecialchars($pname); ?>" required placeholder="Enter product name">
            </div>

            <div class="form-group">
                <label for="p_category">Category <span class="required">*</span></label>
                <select id="p_category" name="p_category" required>
                    <option value="">-- Select a Category --</option>
                    <option value="Home Appliances" <?php echo ($pcat === 'Home Appliances') ? 'selected' : ''; ?>>🍳 Home Appliances</option>
                    <option value="Computers & Laptops" <?php echo ($pcat === 'Computers & Laptops') ? 'selected' : ''; ?>>💻 Computers & Laptops</option>
                    <option value="Smartphones & Tablets" <?php echo ($pcat === 'Smartphones & Tablets') ? 'selected' : ''; ?>>📱 Smartphones & Tablets</option>
                    <option value="Audio & Headphones" <?php echo ($pcat === 'Audio & Headphones') ? 'selected' : ''; ?>>🎧 Audio & Headphones</option>
                    <option value="Gaming" <?php echo ($pcat === 'Gaming') ? 'selected' : ''; ?>>🎮 Gaming</option>
                    <option value="Smart Home" <?php echo ($pcat === 'Smart Home') ? 'selected' : ''; ?>>🏡 Smart Home</option>
                    <option value="TVs & Monitors" <?php echo ($pcat === 'TVs & Monitors') ? 'selected' : ''; ?>>📺 TVs & Monitors</option>
                    <option value="Cameras & Photography" <?php echo ($pcat === 'Cameras & Photography') ? 'selected' : ''; ?>>📷 Cameras & Photography</option>
                    <option value="Kitchen Appliances" <?php echo ($pcat === 'Kitchen Appliances') ? 'selected' : ''; ?>>🥘 Kitchen Appliances</option>
                    <option value="Wearables" <?php echo ($pcat === 'Wearables') ? 'selected' : ''; ?>>⌚ Wearables</option>
                    <option value="Accessories" <?php echo ($pcat === 'Accessories') ? 'selected' : ''; ?>>🎁 Accessories</option>
                </select>
            </div>

            <div class="form-group">
                <label for="p_price">Price (Tsh) <span class="required">*</span></label>
                <input type="number" id="p_price" name="p_price" step="0.01" value="<?php echo htmlspecialchars($pprice); ?>" required placeholder="Enter price">
            </div>

            <div class="form-group">
                <label for="p_description">Description</label>
                <textarea id="p_description" name="p_description" placeholder="Enter detailed product description..." rows="5" style="resize: vertical;"><?php echo htmlspecialchars($pdesc ?? ''); ?></textarea>
                <small style="color: #7f8c8d; display: block; margin-top: 8px;">💡 Provide detailed information about the product features and specifications</small>
            </div>

            <div class="form-group">
                <label for="p_image">Product Image</label>
                <?php if (!empty($pimage) && file_exists(__DIR__ . '/uploads/' . $pimage)): ?>
                    <div class="current-image">
                        <h4>Current Image:</h4>
                        <img src="uploads/<?php echo htmlspecialchars($pimage); ?>" alt="Current product image">
                    </div>
                <?php endif; ?>
                <input type="file" id="p_image" name="p_image" accept="image/*" placeholder="Upload a new image (optional)">
                <small style="color: #7f8c8d; display: block; margin-top: 8px;">📝 Leave empty to keep the current image</small>
            </div>

            <div class="button-group">
                <button type="submit" class="btn btn-primary">💾 Save Changes</button>
                <a href="admin.php?page=products" class="btn btn-secondary" style="display: flex; align-items: center; justify-content: center;">Cancel</a>
            </div>
        </form>
    </div>

</body>
</html>