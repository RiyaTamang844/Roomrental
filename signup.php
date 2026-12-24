<?php
include 'conn.php';
include 'authGuard.php';

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["Signup"])) {
    $full_name = trim($_POST["full_name"] ?? '');
    $email = trim($_POST["email"] ?? '');
    $password = trim($_POST["password"] ?? '');
    $user_type = 'User';

    if ($full_name !== '' && $email !== '' && $password !== '') {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please enter a valid email address.";
            $messageType = "error";
        } elseif (strlen($password) < 6) {
            $message = "Password must be at least 6 characters long.";
            $messageType = "error";
        } else {
            $checkStmt = mysqli_prepare($conn, "SELECT User_ID FROM users WHERE Email = ?");
            mysqli_stmt_bind_param($checkStmt, "s", $email);
            mysqli_stmt_execute($checkStmt);
            $checkRes = mysqli_stmt_get_result($checkStmt);

            if ($checkRes && mysqli_num_rows($checkRes) > 0) {
                $message = "This email address is already registered.";
                $messageType = "error";
            } else {
                $insertStmt = mysqli_prepare($conn, "INSERT INTO users (Full_Name, Email, password, User_Type, Registration_Date) VALUES (?, ?, ?, ?, CURDATE())");
                mysqli_stmt_bind_param($insertStmt, "ssss", $full_name, $email, $password, $user_type);
                if (mysqli_stmt_execute($insertStmt)) {
                    header("Location: login.php?signup=success");
                    exit();
                } else {
                    $message = "Signup failed due to a server error. Please try again.";
                    $messageType = "error";
                }
                mysqli_stmt_close($insertStmt);
            }
            mysqli_stmt_close($checkStmt);
        }
    } else {
        $message = "Please fill in all required fields.";
        $messageType = "error";
    }
}
$activePage = 'signup.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join Free | RoomMate Finder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&family=Fraunces:ital,opsz,wght@0,9..144,400..700;1,9..144,400..600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css?v=<?php echo @filemtime('style.css'); ?>">
    <link rel="stylesheet" href="login.css?v=<?php echo @filemtime('login.css'); ?>">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="auth-split">
        <section class="auth-art-panel">
            <div class="auth-art-copy">
                <div class="eyebrow eyebrow-light">Join the Community</div>
                <h1>One account, <em>every</em> possibility.</h1>
                <p>No separate roles to choose. Create a member account to rent open rooms or post your own available space anytime.</p>
            </div>

            <div class="auth-photo-inset">
                <img src="https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=1000&q=85" alt="Bright modern room interior">
            </div>

            <div class="auth-art-note">Free to join, free to browse and list rooms</div>
        </section>

        <section class="auth-form-panel">
            <div class="auth-box">
                <div class="auth-header">
                    <div class="eyebrow">Create Account</div>
                    <h2>Get started</h2>
                    <p>Fill in your details below to join RoomMate Finder.</p>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="alert-box <?php echo $messageType; ?>">
                        <span><?php echo htmlspecialchars($message); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="signup.php" class="auth-form">
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <div class="input-container">
                            <input type="text" id="full_name" name="full_name" placeholder="Enter your full name" required value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <div class="input-container">
                            <input type="email" id="email" name="email" placeholder="name@example.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-container">
                            <input type="password" id="password" name="password" placeholder="At least 6 characters" required minlength="6">
                        </div>
                    </div>

                    <button type="submit" name="Signup" class="btn-submit">
                        <span>Create Account</span>
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </button>
                </form>

                <div class="auth-footer-text">
                    Already have an account? <a href="login.php">Sign in here</a>
                </div>
            </div>
        </section>
    </main>

</body>
</html>
