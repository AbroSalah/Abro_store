<?php
session_start();
include 'db.php';
include 'helpers.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Contact Us - ABRO STORE</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .contact-page-wrapper {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .page-title {
            text-align: center;
            color: #2c3e50;
            font-size: 2.5em;
            margin-bottom: 40px;
            font-weight: bold;
        }

        .contact-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 40px;
        }

        @media (max-width: 768px) {
            .contact-content {
                grid-template-columns: 1fr;
            }
        }

        /* Store Information Card */
        .info-card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .info-card h3 {
            color: #2c3e50;
            font-size: 1.8em;
            margin-bottom: 20px;
            border-bottom: 3px solid #3498db;
            padding-bottom: 10px;
        }

        .info-item {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #ecf0f1;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: bold;
            color: #3498db;
            font-size: 1.1em;
            margin-bottom: 5px;
        }

        .info-value {
            color: #555;
            font-size: 1em;
        }

        .info-subtext {
            color: #777;
            font-size: 0.9em;
            margin-top: 5px;
        }

        /* Location Card */
        .location-card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .location-icon {
            font-size: 2em;
            margin-right: 10px;
        }

        .map-placeholder {
            width: 100%;
            height: 350px;
            border-radius: 8px;
            margin-top: 15px;
            border: 2px solid #bdc3c7;
            overflow: hidden;
        }

        .map-placeholder iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        .maps-button-container {
            text-align: center;
            margin-top: 15px;
        }

        .maps-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px 30px;
            background: linear-gradient(135deg, #EA4335, #EA4335);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 1em;
        }

        .maps-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(234, 67, 53, 0.4);
        }

        .maps-button span {
            font-size: 1.3em;
        }

        /* Social Media Section */
        .social-section {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            grid-column: 1 / -1;
            text-align: center;
        }

        .social-section h3 {
            color: #2c3e50;
            font-size: 1.8em;
            margin-bottom: 30px;
            border-bottom: 3px solid #3498db;
            padding-bottom: 10px;
        }

        .contact-buttons {
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
        }

        .contact-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 140px;
            height: 140px;
            border-radius: 12px;
            text-decoration: none;
            color: white;
            font-weight: bold;
            transition: transform 0.3s, box-shadow 0.3s;
            border: none;
            cursor: pointer;
        }

        .contact-btn:hover {
            transform: translateY(-8px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.25);
        }

        .whatsapp-btn {
            background: linear-gradient(135deg, #25D366, #20BA58);
        }

        .phone-btn {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }

        .email-btn {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        .instagram-btn {
            background: linear-gradient(135deg, #E4405F, #FD1D1D);
        }

        .tiktok-btn {
            background: linear-gradient(135deg, #000000, #25F4EE);
        }

        .contact-btn span {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .contact-btn-text {
            font-size: 14px;
        }

        .business-hours {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
        }

        .business-hours h4 {
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .hours-list {
            font-size: 0.95em;
            text-align: left;
            display: inline-block;
        }

        .hours-list div {
            margin-bottom: 5px;
            color: #555;
        }

        .hours-day {
            font-weight: bold;
            color: #3498db;
            display: inline-block;
            width: 100px;
        }

        .hours-time {
            color: #555;
        }
    </style>
</head>
<body>

    <div style="text-align: right; padding: 10px; background: #eee; border-bottom: 1px solid #ddd; font-size: 0.9em;">
        <?php 
        if(isset($_SESSION['username'])) {
            echo "Logged in as: <strong>" . $_SESSION['username'] . "</strong> | <a href='logout.php'>Logout</a>";
        } else {
            echo "<a href='login.php'>Login</a> | <a href='register.php'>Register</a>";
        }
        ?>
    </div>

    <header style="text-align: center; margin-top: 20px;">
        <h1>ABRO STORE</h1>
        <nav>
            <a href="index.php">Home</a> | 
            <a href="cart.php">Cart</a> | 
            <?php if (isset($_SESSION['user_id'])) { echo '<a href="orders.php">Orders</a> | '; } ?>
            <a href="contacts.php">Contact Us</a> | 
            <a href="register.php">Register</a> | 
            <a href="login.php">Login</a>
            <?php if (is_admin()) { echo ' | <a href="admin.php">Admin Panel</a>'; } ?>
        </nav>
    </header>

    <div class="contact-page-wrapper">
        <h2 class="page-title">Contact Us</h2>

        <div class="contact-content">
            <!-- Store Information -->
            <div class="info-card">
                <h3>📋 Store Information</h3>
                
                <div class="info-item">
                    <div class="info-label">Phone</div>
                    <div class="info-value">
                        <a href="tel:+255769085917" style="color: #3498db; text-decoration: none;">+255 769 085 917</a>
                    </div>
                    <div class="info-subtext">Available during business hours</div>
                </div>

                <div class="info-item">
                    <div class="info-label">Email</div>
                    <div class="info-value">
                        <a href="mailto:abro.store@gmail.com" style="color: #3498db; text-decoration: none;">abro.store@gmail.com</a>
                    </div>
                    <div class="info-subtext">Response within 24 hours</div>
                </div>

                <div class="info-item">
                    <div class="info-label">WhatsApp</div>
                    <div class="info-value">
                        <a href="https://wa.me/255769085917" target="_blank" style="color: #3498db; text-decoration: none;">+255 769 085 917</a>
                    </div>
                    <div class="info-subtext">Chat with us instantly</div>
                </div>

                <div class="business-hours">
                    <h4>⏰ Business Hours</h4>
                    <div class="hours-list">
                        <div><span class="hours-day">Mon-Fri:</span> <span class="hours-time">9:00 AM - 6:00 PM</span></div>
                        <div><span class="hours-day">Saturday:</span> <span class="hours-time">10:00 AM - 4:00 PM</span></div>
                        <div><span class="hours-day">Sunday:</span> <span class="hours-time">Closed</span></div>
                    </div>
                </div>
            </div>

            <!-- Store Location -->
            <div class="location-card">
                <h3>📍 Store Location</h3>
                
                <div class="info-item">
                    <div class="info-label">Address</div>
                    <div class="info-value">
                        ABRO Store<br>
                        Kimweri Avenue<br>
                        Dar-es-Salaam, Tanzania<br>
                        Postal Code: 12345
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-label">Find Us</div>
                    <div class="info-value">
                        Located at Kimweri Avenue, opposite Tirdo. Easy access via public transportation and ample parking available.
                    </div>
                </div>

                <div class="map-placeholder">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3964.5897896347747!2d39.2684444!3d-6.7666944!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x185c4f5b5b5b5b5b%3A0x5b5b5b5b5b5b5b5b!2sABRO%20STORE!5e0!3m2!1sen!2stz!4v1644511200000" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>

                <div class="maps-button-container">
                    <a href="https://maps.app.goo.gl/M9RThEFxmKP9Kxsk7?g_st=awb" target="_blank" class="maps-button" title="Open in Google Maps">
                        <span>🗺️</span>
                        Open Store Location on Google Maps
                    </a>
                </div>
            </div>
        </div>

        <!-- Social Media Section -->
        <div class="social-section">
            <h3>🌐 Connect With Us</h3>
            <p style="color: #555; margin-bottom: 30px;">Follow us on social media for the latest products, promotions, and updates!</p>
            
            <div class="contact-buttons">
                <!-- Phone Button -->
                <a href="tel:+255769085917" class="contact-btn phone-btn" title="Call us">
                    <span>☎️</span>
                    <div class="contact-btn-text">Call Us</div>
                </a>

                <!-- Email Button -->
                <a href="mailto:abro.store@gmail.com" class="contact-btn email-btn" title="Send us an email">
                    <span>✉️</span>
                    <div class="contact-btn-text">Email</div>
                </a>

                <!-- WhatsApp Button -->
                <a href="https://wa.me/255769085917" target="_blank" class="contact-btn whatsapp-btn" title="Contact us on WhatsApp">
                    <span>💬</span>
                    <div class="contact-btn-text">WhatsApp</div>
                </a>
                
                <!-- Instagram Button -->
                <a href="https://instagram.com/Abro_Salah" target="_blank" class="contact-btn instagram-btn" title="Follow us on Instagram">
                    <span>📷</span>
                    <div class="contact-btn-text">Instagram</div>
                </a>
                
                <!-- TikTok Button -->
                <a href="https://tiktok.com/@abro_salah1" target="_blank" class="contact-btn tiktok-btn" title="Follow us on TikTok">
                    <span>🎵</span>
                    <div class="contact-btn-text">TikTok</div>
                </a>
            </div>
        </div>
    </div>

</body>
</html>
