<?php include 'db.php'; include 'helpers.php'; ?>
<!DOCTYPE html>
<html>
<head>
    <title>Sign Up - ABRO STORE</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="form-container">
        <h2>Create Account</h2>
        <form action="register.php" method="POST">
            <?php echo csrf_input(); ?>
            <input type="text" name="username" placeholder="Username" required><br>
            <input type="email" name="email" placeholder="Email" required><br>
            <input type="password" name="password" placeholder="Password" required><br>
            <button type="submit" name="register">Sign Up</button>
        </form>

        <?php
        if (isset($_POST['register'])) {
            // CSRF check
            if (!isset($_POST['csrf_token']) || !verify_csrf($_POST['csrf_token'])) {
                echo "<p style='color:red;'>Invalid CSRF token.</p>";
            } else {
                $user = trim($_POST['username']);
                $email = trim($_POST['email']);
                $password = $_POST['password'];

                // Validation
                if (strlen($user) < 3 || strlen($user) > 50) {
                    echo "<p style='color:red;'>Username must be 3-50 characters.</p>";
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    echo "<p style='color:red;'>Invalid email address.</p>";
                } elseif (strlen($password) < 6) {
                    echo "<p style='color:red;'>Password must be at least 6 characters.</p>";
                } else {
                    // Check uniqueness
                    if ($stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1")) {
                        mysqli_stmt_bind_param($stmt, 'ss', $user, $email);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_store_result($stmt);
                        if (mysqli_stmt_num_rows($stmt) > 0) {
                            echo "<p style='color:red;'>Username or email already taken.</p>";
                        } else {
                            // Insert
                            $hash = password_hash($password, PASSWORD_DEFAULT);
                            if ($ins = mysqli_prepare($conn, "INSERT INTO users (username, email, password, is_admin) VALUES (?, ?, ?, 0)")) {
                                mysqli_stmt_bind_param($ins, 'sss', $user, $email, $hash);
                                if (mysqli_stmt_execute($ins)) {
                                    echo "<p style='color:green;'>Registration successful! You may now login.</p>";
                                } else {
                                    echo "<p style='color:red;'>Error: " . mysqli_error($conn) . "</p>";
                                }
                                mysqli_stmt_close($ins);
                            } else {
                                echo "<p style='color:red;'>Error: " . mysqli_error($conn) . "</p>";
                            }
                        }
                        mysqli_stmt_close($stmt);
                    }
                }
            }
        }
        ?>
    </div>
</body>
</html>