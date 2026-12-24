<?php
include 'conn.php';
include 'authGuard.php';

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["Login"])) {
    $email = trim($_POST["email"] ?? '');
    $password = trim($_POST["password"] ?? '');

    if ($email !== '' && $password !== '') {
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE Email = ? AND password = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "ss", $email, $password);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($result && mysqli_num_rows($result) === 1) {
            $user = mysqli_fetch_assoc($result);
            $accountStatus = strtolower(trim($user["Account_Status"] ?? 'active'));
            if ($accountStatus === 'suspended') {
                $message = "Your account has been suspended. Please contact an administrator.";
                $messageType = "error";
            } else {
                $role = strtolower(trim($user["User_Type"] ?? 'user')) === 'admin' ? 'Admin' : 'User';
                $_SESSION["user_id"] = (int)$user["User_ID"];
                $_SESSION["user_name"] = $user["Full_Name"];
                $_SESSION["user_type"] = $role;
                $_SESSION["isLogged_in"] = true;

                header("Location: " . ($role === 'Admin' ? 'admin.php' : 'index.php'));
                exit();
            }
        } else {
            $message = "Invalid email address or password.";
            $messageType = "error";
        }
        mysqli_stmt_close($stmt);
    } else {
        $message = "Please fill in all required fields.";
        $messageType = "error";
    }
}
$activePage = 'login.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | RoomMate Finder</title>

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
                <div class="eyebrow eyebrow-light">Welcome Back</div>
                <h1>Find a room, or share <em>your</em> own.</h1>
                <p>Sign in with one account to manage your room listings, respond to booking requests, and reserve open spaces directly.</p>
            </div>

            <div class="auth-photo-inset">
                <img src="https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=1000&q=85" alt="Warm sunlit apartment living space">
            </div>

            <div class="auth-art-note">Direct owner approval with instant notifications</div>
        </section>

        <section class="auth-form-panel">
            <div class="auth-box">
                <div class="auth-header">
                    <div class="eyebrow">Account Access</div>
                    <h2>Sign in</h2>
                    <p>Enter your email and password to continue.</p>
                </div>

                <?php if (isset($_GET['signup']) && $_GET['signup'] === 'success'): ?>
                    <div class="alert-box success">
                        <span>Account created successfully. Please sign in below.</span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($message)): ?>
                    <div class="alert-box <?php echo $messageType; ?>">
                        <span><?php echo htmlspecialchars($message); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" class="auth-form">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <div class="input-container">
                            <input type="email" id="email" name="email" placeholder="name@example.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-container">
                            <input type="password" id="password" name="password" placeholder="Enter your password" required>
                        </div>
                    </div>

                    <div class="form-options">
                        <label class="checkbox-label">
                            <input type="checkbox" name="remember">
                            <span>Keep me signed in</span>
                        </label>
                    </div>

                    <button type="submit" name="Login" class="btn-submit">
                        <span>Sign In</span>
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </button>
                </form>

                <div class="auth-footer-text">
                    New to RoomMate Finder? <a href="signup.php">Create an account</a>
                </div>
            </div>
        </section>
    </main>

</body>
</html>
