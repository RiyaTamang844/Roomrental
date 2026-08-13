<?php
include 'conn.php';
include 'authGuard.php';


/* Login code */
$message = "";
if (isset($_POST["Login"])) {
    $email = $_POST["email"];
    $password = $_POST["password"];
    $sql = "SELECT * FROM Users WHERE Email = '$email' AND Password = '$password'";
    $result = mysqli_query($conn, $sql);
    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        $_SESSION["user_id"] = $user["User_ID"];
        $_SESSION["user_name"] = $user["Full_Name"];
        $_SESSION["isLogged_in"] = true;
        header("Location: index.php");
        exit();
    } else {
        $message = "Invalid email or password!";
    }
}
?>


<!DOCTYPE html>
<html lang="en"> 
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">
    <title>RoomRent Login</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>

    <div class="login-container">
        <!-- Left section -->
        <div class="left-side">
            <div class="logo">
                🏠 RoomRent
            </div>

            <h1>Find your perfect room </h1>
            <p>Discover comfortable rooms in great locations and find a place that feels like home. </p>
        </div>


        <!-- Right section -->
        <div class="right-side">
            <div class="login-box">
                <h2> Welcome Back!</h2>

                <p class="welcome-text"> Login to continue to your account</p>
 
                <!-- Display error -->
                <?php
                if ($message != "") {
                    echo "<p class='error-message'>
                  $message
                  </p>";
                }
                ?>

                <!-- Login form -->
                <form method="POST">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="Enter your email" required>
        
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Enter your password" required>

                    <div class="options">
                        <label class="remember">
                            <input type="checkbox" name="remember"> Remember me </label>
                         <a href="#" class="forgot"> Forgot password? </a>

                    </div>

                    <button type="submit" name="Login">Login </button>
                </form>

                <p class="signup"> Don't have an account?
                    <a href="signup.php">Sign up</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>