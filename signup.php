<?php
include 'conn.php';
include 'authGuard.php';

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["Signup"])) {
    $full_name = mysqli_real_escape_string($conn, trim($_POST["full_name"] ?? ''));
    $email = mysqli_real_escape_string($conn, trim($_POST["email"] ?? ''));
    $password = mysqli_real_escape_string($conn, trim($_POST["password"] ?? ''));
    $user_type = 'Tenant'; 

    if (!empty($full_name) && !empty($email) && !empty($password)) {
    
        $check_email = "SELECT * FROM Users WHERE Email = '$email'";
        $result = mysqli_query($conn, $check_email);

        if (mysqli_num_rows($result) > 0) {
            $message = "This email address is already registered!";
            $messageType = "error";
        } else {
        
            $sql = "INSERT INTO Users(Full_Name, Email, Password, User_Type, Registration_Date) VALUES('$full_name', '$email', '$password', '$user_type', CURDATE())";
            if (mysqli_query($conn, $sql)) {
                header("Location: login.php?signup=success");
                exit();
            } else {
                $message = "Signup failed due to a server error! Please try again.";
                $messageType = "error";
            }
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
    <title>Sign Up | RoomMate Finder</title>

    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="signup.css">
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
                    <a href="login.php" class="nav-btn-outline">Login</a>
                    <a href="signup.php" class="nav-btn-primary active">Sign Up</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

  
    <main class="auth-wrapper">
        <div class="auth-box">

            <div class="auth-header">
               
                <h2>Create Account</h2>
                <p>Join RoomMate Finder to search and list rooms</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert-box <?php echo $messageType; ?>">
                    <span>⚠</span> <?php echo htmlspecialchars($message); ?>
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
                   
                        <input type="password" id="password" name="password" placeholder="Create a password" required>
                    </div>
                </div>

                <button type="submit" name="Signup" class="btn-submit">
                    <span>Create Account</span>
                    <span>→</span>
                </button>
            </form>

            <div class="auth-footer-text">
                <p>Already have an account? <a href="login.php">Log in here</a></p>
            </div>

        </div>
    </main>

</body>
</html>