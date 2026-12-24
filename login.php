<?php
include 'conn.php';
include 'authGuard.php';

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["Login"])) {
    $email = mysqli_real_escape_string($conn, trim($_POST["email"] ?? ''));
    $password = trim($_POST["password"] ?? '');

    if (!empty($email) && !empty($password)) {
        $sql = "SELECT * FROM Users WHERE Email = '$email' AND Password = '$password'";
        $result = mysqli_query($conn, $sql);

        if ($result && mysqli_num_rows($result) === 1) {
            $user = mysqli_fetch_assoc($result);
            $_SESSION["user_id"] = $user["User_ID"];
            $_SESSION["user_name"] = $user["Full_Name"];
            $_SESSION["user_type"] = $user["User_Type"] ?? 'Tenant';
            $_SESSION["isLogged_in"] = true;

            if (strtolower(trim($_SESSION["user_type"])) === 'admin') {
                header("Location: admin.php");
            } else {
                header("Location: index.php");
            }
            exit();
        } else {
            $message = "Invalid email address or password!";
            $messageType = "error";
        }
    } else {
        $message = "Please fill in all required fields.";
        $messageType = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | RoomMate Finder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="login.css">
</head>
<body>

  
    <header class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">
             
                <span class="logo-room">RoomMate</span>
                <span class="logo-finder">Finder</span>
            </a>

            <nav class="nav-links">
                <a href="index.php">Home</a>
                <a href="room.php">Find Rooms</a>
                <a href="addroom.php">Add Room</a>
                <a href="update.php">Manage Rooms</a>
                <?php if (isset($_SESSION['isLogged_in']) && $_SESSION['isLogged_in'] === true): ?>
                    <span class="user-greeting">Hi, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
                    <a href="logout.php" class="nav-btn-outline">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="active">Login</a>
                    <a href="signup.php" class="nav-btn-primary">Sign Up</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

  
    <main class="auth-wrapper">
        <div class="auth-box">
            
            <div class="auth-header">
             
                <h2>Welcome Back</h2>
                <p>Sign in to manage your room listings & contact landlords</p>
            </div>

            <?php if (isset($_GET['signup']) && $_GET['signup'] === 'success'): ?>
                <div class="alert-box success">
                    <span>✅</span> Account created successfully! Please login below.
                </div>
            <?php endif; ?>

            <?php if (!empty($message)): ?>
                <div class="alert-box <?php echo $messageType; ?>">
                    <span>⚠</span> <?php echo htmlspecialchars($message); ?>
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
                        <span>Remember me</span>
                    </label>
                    <a href="#" class="forgot-link">Forgot password?</a>
                </div>

                <button type="submit" name="Login" class="btn-submit">
                    <span>Sign In</span>
                    <span>→</span>
                </button>
            </form>

            <div class="auth-footer-text">
                <p>Don't have an account? <a href="signup.php">Create an account</a></p>
            </div>

        </div>
    </main>

</body>
</html>
