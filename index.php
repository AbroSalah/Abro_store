<?php
session_start();
include 'db.php';
include 'helpers.php';

// Get all unique categories from database
$all_categories = [];
$cat_result = mysqli_query($conn, "SELECT DISTINCT category FROM products ORDER BY category ASC");
if ($cat_result) {
    while ($cat_row = mysqli_fetch_assoc($cat_result)) {
        if (!empty($cat_row['category'])) {
            $all_categories[] = $cat_row['category'];
        }
    }
}

// Get selected category and search
$selected_category = isset($_GET['category']) ? trim($_GET['category']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch a few product images for the hero slider (use existing uploads)
$slide_images = [];
$slide_res = mysqli_query($conn, "SELECT image FROM products WHERE image IS NOT NULL AND image != '' LIMIT 4");
if ($slide_res) {
    while ($si = mysqli_fetch_assoc($slide_res)) {
        if (!empty($si['image']) && file_exists(__DIR__ . '/uploads/' . $si['image'])) {
            $slide_images[] = $si['image'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ABRO STORE - Premium Electronics</title>
    <link rel="stylesheet" href="style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #06407a;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* HERO BANNER */
        .hero-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 20px;
            text-align: center;
            margin-bottom: 40px;
        }

        .hero-banner h2 {
            font-size: 2.5em;
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }

        .hero-banner p {
            font-size: 1.1em;
            opacity: 0.95;
            margin-bottom: 25px;
        }

        .hero-search {
            display: flex;
            gap: 10px;
            max-width: 600px;
            margin: 0 auto;
            background: rgba(255,255,255,0.1);
            padding: 15px;
            border-radius: 50px;
            backdrop-filter: blur(10px);
        }

        .hero-search input {
            flex: 1;
            padding: 12px 20px;
            border: none;
            border-radius: 30px;
            font-size: 1em;
        }

        .hero-search button {
            padding: 12px 30px;
            background: white;
            border: none;
            border-radius: 30px;
            font-weight: 600;
            cursor: pointer;
            color: #667eea;
            transition: all 0.3s ease;
        }

        .hero-search button:hover {
            transform: scale(1.05);
        }

        /* MAIN CONTAINER */
        .shop-container {
            display: flex;
            max-width: 1400px;
            margin: 0 auto;
            gap: 25px;
            padding: 0 20px 40px;
        }

        /* SIDEBAR CATEGORIES */
        .category-sidebar {
            width: 240px;
            background: white;
            border-radius: 12px;
            padding: 25px;
            height: fit-content;
            position: sticky;
            top: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .category-sidebar h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.3em;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .category-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .category-list li {
            margin: 0 0 8px 0;
        }

        .category-list a {
            display: block;
            padding: 12px 15px;
            color: #555;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            font-size: 0.95em;
        }

        .category-list a:hover {
            background: linear-gradient(135deg, #f0f4ff 0%, #f9f5ff 100%);
            border-left-color: #667eea;
            padding-left: 18px;
        }

        .category-list a.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-left-color: #fff;
            font-weight: 600;
        }

        .clear-category {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #ecf0f1;
        }

        .clear-category a {
            display: block;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            text-align: center;
            border-radius: 8px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .clear-category a:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        /* MAIN CONTENT */
        .shop-content {
            flex: 1;
        }

        .content-header {
            background: white;
            padding: 20px 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .content-header h2 {
            color: #2c3e50;
            font-size: 1.8em;
            margin: 0;
        }

        .content-header p {
            color: #7f8c8d;
            margin: 5px 0 0 0;
        }

        .product-count {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 30px;
            font-weight: 600;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 25px;
        }

        .product-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
        }

        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.15);
        }

        .product-image {
            width: 100%;
            height: 200px;
            overflow: hidden;
            background: linear-gradient(135deg, #f0f4ff 0%, #f9f5ff 100%);
            position: relative;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .product-card:hover .product-image img {
            transform: scale(1.05);
        }

        .product-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3em;
        }

        .product-info {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .product-name {
            font-size: 1.05em;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            line-height: 1.3;
            min-height: 2.6em;
        }

        .product-description {
            font-size: 0.85em;
            color: #555;
            margin-bottom: 10px;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            min-height: 2.8em;
        }

        .product-category {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-size: 0.75em;
            padding: 4px 10px;
            border-radius: 20px;
            margin-bottom: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .product-category:hover {
            transform: scale(1.05);
        }

        .product-price {
            font-size: 1.5em;
            color: #27ae60;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .product-footer {
            margin-top: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .add-cart-form {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .quantity-input {
            width: 70px;
            padding: 10px;
            border: 2px solid #ecf0f1;
            border-radius: 6px;
            text-align: center;
            font-weight: 600;
            transition: border-color 0.3s ease;
        }

        .quantity-input:focus {
            outline: none;
            border-color: #667eea;
        }

        .add-btn {
            flex: 1;
            padding: 10px 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .add-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .delete-btn {
            width: 100%;
            padding: 10px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9em;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .delete-btn:hover {
            background: #c0392b;
        }

        .edit-btn {
            width: 100%;
            padding: 10px;
            background: #f39c12;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9em;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
            text-align: center;
        }

        .edit-btn:hover {
            background: #d68910;
        }

        .no-products-container {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 12px;
        }

        .no-products-container h3 {
            font-size: 1.8em;
            color: #2c3e50;
            margin-bottom: 15px;
        }

        .no-products-container p {
            color: #7f8c8d;
            font-size: 1.05em;
            margin-bottom: 25px;
        }

        .no-products-container a {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .no-products-container a:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        @media (max-width: 768px) {
            .hero-banner h2 {
                font-size: 1.8em;
            }

            .shop-container {
                flex-direction: column;
                gap: 15px;
                padding: 0 15px 30px;
            }

            .category-sidebar {
                width: 100%;
                position: static;
            }

            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                gap: 15px;
            }

            .hero-search {
                flex-direction: column;
            }

            .hero-search input,
            .hero-search button {
                width: 100%;
            }

            .content-header {
                flex-direction: column;
                text-align: center;
                gap: 15px;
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
            <?php if (isset($_SESSION['user_id'])) { echo '<a href="orders.php">Orders</a> | '; } ?>
        
        
            <?php if (is_admin()) { echo ' | <a href="admin.php">Admin Panel</a>'; } ?>
        </nav>
    </header>

    <!-- HERO BANNER -->
        <!-- HERO SLIDER -->
        <style>
        .hero-slider{position:relative;overflow:hidden;border-radius:8px;margin:24px 0;height:380px}
        .hero-slide{width:100%;height:100%;background:#111;display:flex;align-items:center;justify-content:center;color:#fff;background-size:cover;background-position:center;transition:opacity .8s ease;position:absolute;top:0;left:0}
        .hero-slide.inactive{opacity:0;z-index:1}
        .hero-slide.active{opacity:1;z-index:2;pointer-events:auto}
        .hero-slider-overlay{position:absolute;left:24px;top:24px;z-index:10;pointer-events:auto}
        .hero-search{display:flex;gap:8px;align-items:center;pointer-events:auto}
        .hero-search input{padding:12px;border-radius:6px;border:0;min-width:240px;pointer-events:auto}
        .hero-search button{padding:12px 16px;border-radius:6px;border:0;background:#fff;color:#111;cursor:pointer;pointer-events:auto}
        .hero-search button:hover{background:#f0f0f0}
        .hero-dots{position:absolute;left:50%;transform:translateX(-50%);bottom:12px;display:flex;gap:8px;z-index:6}
        .hero-dot{width:10px;height:10px;border-radius:50%;background:rgba(255,255,255,0.6);cursor:pointer}
        .hero-dot.active{background:#fff}
        @media(max-width:768px){.hero-slide{height:220px}.hero-slider-overlay{left:12px;top:12px}}
        </style>
        <div class="hero-slider container">
            <?php if (!empty($slide_images)): ?>
                <?php foreach ($slide_images as $k => $img): ?>
                    <div class="hero-slide <?php echo $k===0 ? 'active' : 'inactive'; ?>" style="background-image:url('uploads/<?php echo urlencode($img); ?>')">
                        <div class="hero-slider-overlay">
                            <h2 style="margin:0 0 8px;font-size:28px">Premium Electronics & Gadgets</h2>
                            <form method="get" action="index.php" class="hero-search">
                                <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlentities($search); ?>" required>
                                <button type="submit">Search</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="hero-dots">
                    <?php for ($i=0;$i<count($slide_images);$i++): ?>
                        <div class="hero-dot <?php echo $i===0? 'active':''; ?>" data-idx="<?php echo $i; ?>"></div>
                    <?php endfor; ?>
                </div>
                <script>
                (function(){
                    var slides = document.querySelectorAll('.hero-slide');
                    var dots = document.querySelectorAll('.hero-dot');
                    var idx = 0;
                    function show(i){
                        slides.forEach(function(s){s.classList.add('inactive');s.classList.remove('active');});
                        dots.forEach(function(d){d.classList.remove('active');});
                        slides[i].classList.add('active');
                        dots[i].classList.add('active');
                        idx = i;
                    }
                    dots.forEach(function(d){d.addEventListener('click',function(){show(parseInt(this.dataset.idx));});});
                    setInterval(function(){show((idx+1)%slides.length);},4500);
                })();
                </script>
            <?php else: ?>
                <div class="hero-slide active" style="height:280px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#0ea5e9,#9333ea);">
                    <div style="text-align:left;color:#fff;padding:24px">
                        <h2 style="margin:0 0 8px;font-size:28px">Premium Electronics & Gadgets</h2>
                        <form method="get" action="index.php" class="hero-search">
                            <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlentities($search); ?>" required>
                            <button type="submit">Search</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <!-- /HERO SLIDER -->

    <!-- SHOP CONTAINER -->
    <div class="shop-container">
        <!-- SIDEBAR -->
        <div class="category-sidebar">
            <h3>📁 Categories</h3>
            <ul class="category-list">
                <li><a href="index.php" <?php echo empty($selected_category) ? 'class="active"' : ''; ?>>🏠 All Products</a></li>
                <li><a href="index.php?category=<?php echo urlencode('Home Appliances'); ?>" <?php echo ($selected_category === 'Home Appliances') ? 'class="active"' : ''; ?>>🍳 Home Appliances</a></li>
                <li><a href="index.php?category=<?php echo urlencode('Computers & Laptops'); ?>" <?php echo ($selected_category === 'Computers & Laptops') ? 'class="active"' : ''; ?>>💻 Computers & Laptops</a></li>
                <li><a href="index.php?category=<?php echo urlencode('Smartphones & Tablets'); ?>" <?php echo ($selected_category === 'Smartphones & Tablets') ? 'class="active"' : ''; ?>>📱 Smartphones & Tablets</a></li>
                <li><a href="index.php?category=<?php echo urlencode('Audio & Headphones'); ?>" <?php echo ($selected_category === 'Audio & Headphones') ? 'class="active"' : ''; ?>>🎧 Audio & Headphones</a></li>
                <li><a href="index.php?category=<?php echo urlencode('Gaming'); ?>" <?php echo ($selected_category === 'Gaming') ? 'class="active"' : ''; ?>>🎮 Gaming</a></li>
                <li><a href="index.php?category=<?php echo urlencode('Smart Home'); ?>" <?php echo ($selected_category === 'Smart Home') ? 'class="active"' : ''; ?>>🏡 Smart Home</a></li>
                <li><a href="index.php?category=<?php echo urlencode('TVs & Monitors'); ?>" <?php echo ($selected_category === 'TVs & Monitors') ? 'class="active"' : ''; ?>>📺 TVs & Monitors</a></li>
                <li><a href="index.php?category=<?php echo urlencode('Cameras & Photography'); ?>" <?php echo ($selected_category === 'Cameras & Photography') ? 'class="active"' : ''; ?>>📷 Cameras & Photography</a></li>
                <li><a href="index.php?category=<?php echo urlencode('Kitchen Appliances'); ?>" <?php echo ($selected_category === 'Kitchen Appliances') ? 'class="active"' : ''; ?>>🥘 Kitchen Appliances</a></li>
                <li><a href="index.php?category=<?php echo urlencode('Wearables'); ?>" <?php echo ($selected_category === 'Wearables') ? 'class="active"' : ''; ?>>⌚ Wearables</a></li>
                <li><a href="index.php?category=<?php echo urlencode('Accessories'); ?>" <?php echo ($selected_category === 'Accessories') ? 'class="active"' : ''; ?>>🎁 Accessories</a></li>
            </ul>
            <?php if (!empty($selected_category)): ?>
                <div class="clear-category">
                    <a href="index.php">✕ Clear Filter</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- CONTENT -->
        <div class="shop-content">
            <?php
            // Build query
            $where = "WHERE 1=1";
            
            if (!empty($selected_category)) {
                $cat_escaped = mysqli_real_escape_string($conn, $selected_category);
                $where .= " AND category = '$cat_escaped'";
            }
            
            if (!empty($search)) {
                $search_escaped = mysqli_real_escape_string($conn, $search);
                $where .= " AND (name LIKE '%$search_escaped%' OR category LIKE '%$search_escaped%')";
            }

            $sql = "SELECT * FROM products $where ORDER BY id DESC";
            $result = mysqli_query($conn, $sql);
            $product_count = mysqli_num_rows($result);
            ?>

            <?php if ($product_count > 0): ?>
                <div class="content-header">
                    <div>
                        <h2><?php echo !empty($selected_category) ? htmlspecialchars($selected_category) : 'All Products'; ?></h2>
                        <p><?php echo $product_count; ?> products available</p>
                    </div>
                    <div class="product-count"><?php echo $product_count; ?> Items</div>
                </div>

                <div class="product-grid">
                    <?php
                    while($row = mysqli_fetch_assoc($result)) {
                        echo "<div class='product-card'>";
                        
                        // Image
                        echo "<div class='product-image'>";
                        if (!empty($row['image']) && file_exists(__DIR__ . '/uploads/' . $row['image'])) {
                            echo '<img src="uploads/' . htmlspecialchars($row['image']) . '" alt="' . htmlspecialchars($row['name']) . '">';
                        } else {
                            echo '<div class="product-placeholder">📦</div>';
                        }
                        echo "</div>";
                        
                        // Info
                        echo "<div class='product-info'>";
                        echo "<h3 class='product-name'>" . htmlspecialchars($row['name']) . "</h3>";
                        echo "<a href='index.php?category=" . urlencode($row['category']) . "' class='product-category'>" . htmlspecialchars($row['category']) . "</a>";
                        
                        // Display description if available
                        if (!empty($row['description'])) {
                            $desc_preview = substr($row['description'], 0, 100);
                            if (strlen($row['description']) > 100) {
                                $desc_preview .= '...';
                            }
                            echo "<div class='product-description'>" . htmlspecialchars($desc_preview) . "</div>";
                        }
                        
                        echo "<div class='product-price'>Tsh " . number_format((float)$row['price'], 2) . "</div>";
                        
                        echo "<div class='product-footer'>";
                        
                        // Add to cart
                        echo '<form method="POST" action="cart.php" class="add-cart-form">';
                        echo csrf_input();
                        echo '<input type="hidden" name="product_id" value="' . $row['id'] . '">';
                        echo '<input type="number" name="qty" class="quantity-input" value="1" min="1">';
                        echo '<button type="submit" name="add_to_cart" class="add-btn">➕ Add</button>';
                        echo '</form>';
                        
                        // Admin buttons
                        if (is_admin()) {
                            echo '<a href="edit_product.php?id=' . $row['id'] . '" class="edit-btn">✏️ Edit</a>';
                            echo '<form method="POST" action="admin.php" onsubmit="return confirm(\'Delete this product?\');">';
                            echo csrf_input();
                            echo '<input type="hidden" name="delete_id" value="' . $row['id'] . '">';
                            echo '<button type="submit" name="delete_btn" class="delete-btn">🗑️ Delete</button>';
                            echo '</form>';
                        }
                        
                        echo "</div></div></div>";
                    }
                    ?>
                </div>
            <?php else: ?>
                <div class="no-products-container">
                    <h3>📭 No Products Found</h3>
                    <p>Try a different search or explore another category</p>
                    <a href="index.php">View All Products</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- CONTACTS SECTION -->
    <div style="margin-top: 60px; padding: 40px 20px; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); text-align: center;">
        <div style="max-width: 1200px; margin: 0 auto;">
            <h2 style="font-size: 2.5em; color: #2c3e50; margin-bottom: 40px; font-weight: bold;">Contact Us</h2>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-bottom: 40px;">
                <!-- Store Information Card -->
                <div style="background: white; border-radius: 12px; padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); text-align: left;">
                    <h3 style="color: #2c3e50; font-size: 1.8em; margin-bottom: 20px; border-bottom: 3px solid #3498db; padding-bottom: 10px;">📋 Store Information</h3>
                    
                    <div style="margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #ecf0f1;">
                        <div style="font-weight: bold; color: #3498db; font-size: 1.1em; margin-bottom: 5px;">Phone</div>
                        <div style="color: #555; font-size: 1em;"><a href="tel:+255769085917" style="color: #3498db; text-decoration: none;">+255 769 085 917</a></div>
                        <div style="color: #777; font-size: 0.9em; margin-top: 5px;">Available during business hours</div>
                    </div>

                    <div style="margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #ecf0f1;">
                        <div style="font-weight: bold; color: #3498db; font-size: 1.1em; margin-bottom: 5px;">Email</div>
                        <div style="color: #555; font-size: 1em;"><a href="mailto:abro.store@gmail.com" style="color: #3498db; text-decoration: none;">abro.store@gmail.com</a></div>
                        <div style="color: #777; font-size: 0.9em; margin-top: 5px;">Response within 24 hours</div>
                    </div>

                    <div style="margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #ecf0f1;">
                        <div style="font-weight: bold; color: #3498db; font-size: 1.1em; margin-bottom: 5px;">WhatsApp</div>
                        <div style="color: #555; font-size: 1em;"><a href="https://wa.me/255769085917" target="_blank" style="color: #3498db; text-decoration: none;">+255 769 085 917</a></div>
                        <div style="color: #777; font-size: 0.9em; margin-top: 5px;">Chat with us instantly</div>
                    </div>

                    <div style="background: #f9f9f9; padding: 15px; border-radius: 8px; margin-top: 15px;">
                        <h4 style="color: #2c3e50; margin-bottom: 10px;">⏰ Business Hours</h4>
                        <div style="font-size: 0.95em; text-align: left;">
                            <div style="margin-bottom: 5px; color: #555;"><span style="font-weight: bold; color: #3498db; display: inline-block; width: 100px;">Mon-Fri:</span> <span style="color: #555;">9:00 AM - 6:00 PM</span></div>
                            <div style="margin-bottom: 5px; color: #555;"><span style="font-weight: bold; color: #3498db; display: inline-block; width: 100px;">Saturday:</span> <span style="color: #555;">10:00 AM - 4:00 PM</span></div>
                            <div style="color: #555;"><span style="font-weight: bold; color: #3498db; display: inline-block; width: 100px;">Sunday:</span> <span style="color: #555;">Closed</span></div>
                        </div>
                    </div>
                </div>

                <!-- Store Location Card -->
                <div style="background: white; border-radius: 12px; padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); text-align: left;">
                    <h3 style="color: #2c3e50; font-size: 1.8em; margin-bottom: 20px; border-bottom: 3px solid #3498db; padding-bottom: 10px;">📍 Store Location</h3>
                    
                    <div style="margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #ecf0f1;">
                        <div style="font-weight: bold; color: #3498db; font-size: 1.1em; margin-bottom: 5px;">Address</div>
                        <div style="color: #555; font-size: 1em;">
                            ABRO Store<br>
                            Msasani, kimweri avenue<br>
                            Dar-es-Salaam, Tanzania<br>
                            
                        </div>
                    </div>

                    <div style="margin-bottom: 20px; padding-bottom: 15px;">
                        <div style="font-weight: bold; color: #3498db; font-size: 1.1em; margin-bottom: 5px;">Find Us</div>
                        <div style="color: #555; font-size: 1em;">
                            Located at Kimweri Avenue, oppsite Tirdo. Easy access via public transportation and ample parking available.
                        </div>
                    </div>

                    <div style="width: 100%; height: 350px; border-radius: 8px; margin-top: 15px; border: 2px solid #bdc3c7; overflow: hidden;">
                        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3964.5897896347747!2d39.2684444!3d-6.7666944!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x185c4f5b5b5b5b5b%3A0x5b5b5b5b5b5b5b5b!2sABRO%20STORE!5e0!3m2!1sen!2stz!4v1644511200000" style="width: 100%; height: 100%; border: none;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    </div>

                    <div style="text-align: center; margin-top: 15px;">
                        <a href="https://maps.app.goo.gl/M9RThEFxmKP9Kxsk7?g_st=awb" target="_blank" style="display: inline-flex; align-items: center; justify-content: center; gap: 10px; padding: 12px 30px; background: linear-gradient(135deg, #EA4335, #EA4335); color: white; text-decoration: none; border-radius: 8px; font-weight: bold; transition: all 0.3s ease; border: none; cursor: pointer; font-size: 1em;" onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 5px 15px rgba(234,67,53,0.4)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none';" title="Open in Google Maps">
                            <span style="font-size: 1.3em;">🗺️</span>
                            Open Store Location on Google Maps
                        </a>
                    </div>
                </div>
            </div>

            <!-- Social Media Section -->
            <div style="background: white; border-radius: 12px; padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); text-align: center;">
                <h3 style="color: #2c3e50; font-size: 1.8em; margin-bottom: 30px; border-bottom: 3px solid #3498db; padding-bottom: 10px; display: inline-block; width: 100%;">🌐 Connect With Us</h3>
                <p style="color: #555; margin-bottom: 30px; font-size: 1.05em;">Follow us on social media for the latest products, promotions, and updates!</p>
                
                <div style="display: flex; justify-content: center; gap: 30px; flex-wrap: wrap;">
                    <!-- Phone Button -->
                    <a href="tel:+255769085917" style="display: flex; flex-direction: column; align-items: center; justify-content: center; width: 140px; height: 140px; border-radius: 12px; text-decoration: none; color: white; font-weight: bold; transition: all 0.3s ease; background: linear-gradient(135deg, #3498db, #2980b9); cursor: pointer;" onmouseover="this.style.transform='translateY(-8px)'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.25)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(0,0,0,0.1)';">
                        <span style="font-size: 32px; margin-bottom: 10px;">☎️</span>
                        <div style="font-size: 14px;">Call Us</div>
                    </a>

                    <!-- Email Button -->
                    <a href="mailto:abro.store@gmail.com" style="display: flex; flex-direction: column; align-items: center; justify-content: center; width: 140px; height: 140px; border-radius: 12px; text-decoration: none; color: white; font-weight: bold; transition: all 0.3s ease; background: linear-gradient(135deg, #e74c3c, #c0392b); cursor: pointer;" onmouseover="this.style.transform='translateY(-8px)'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.25)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(0,0,0,0.1)';">
                        <span style="font-size: 32px; margin-bottom: 10px;">✉️</span>
                        <div style="font-size: 14px;">Email</div>
                    </a>

                    <!-- WhatsApp Button -->
                    <a href="https://wa.me/255769085917" target="_blank" style="display: flex; flex-direction: column; align-items: center; justify-content: center; width: 140px; height: 140px; border-radius: 12px; text-decoration: none; color: white; font-weight: bold; transition: all 0.3s ease; background: linear-gradient(135deg, #25D366, #20BA58); cursor: pointer;" onmouseover="this.style.transform='translateY(-8px)'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.25)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(0,0,0,0.1)';">
                        <span style="font-size: 32px; margin-bottom: 10px;">💬</span>
                        <div style="font-size: 14px;">WhatsApp</div>
                    </a>
                    
                    <!-- Instagram Button -->
                    <a href="https://instagram.com/Abro_Salah" target="_blank" style="display: flex; flex-direction: column; align-items: center; justify-content: center; width: 140px; height: 140px; border-radius: 12px; text-decoration: none; color: white; font-weight: bold; transition: all 0.3s ease; background: linear-gradient(135deg, #E4405F, #FD1D1D); cursor: pointer;" onmouseover="this.style.transform='translateY(-8px)'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.25)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(0,0,0,0.1)';">
                        <span style="font-size: 32px; margin-bottom: 10px;">📷</span>
                        <div style="font-size: 14px;">Instagram</div>
                    </a>
                    
                    <!-- TikTok Button -->
                    <a href="https://tiktok.com/@abro_salah1" target="_blank" style="display: flex; flex-direction: column; align-items: center; justify-content: center; width: 140px; height: 140px; border-radius: 12px; text-decoration: none; color: white; font-weight: bold; transition: all 0.3s ease; background: linear-gradient(135deg, #000000, #25F4EE); cursor: pointer;" onmouseover="this.style.transform='translateY(-8px)'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.25)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(0,0,0,0.1)';">
                        <span style="font-size: 32px; margin-bottom: 10px;">🎵</span>
                        <div style="font-size: 14px;">TikTok</div>
                    </a>
                </div>
            </div>
        </div>

        <style>
            @media (max-width: 768px) {
                div[style*="grid-template-columns: 1fr 1fr"] {
                    grid-template-columns: 1fr !important;
                }
            }
        </style>
    </div>

</body>
</html>