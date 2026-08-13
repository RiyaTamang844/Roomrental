<?php
/* Database connection */
include 'conn.php';
include 'authGuard.php';
/* Signup code */
$message = "";
if (isset($_POST["Signup"])) {

    $full_name = $_POST["full_name"];
    $email = $_POST["email"];
    $password = $_POST["password"];
    $user_type = $_POST["user_type"];


    /* Check whether email already exists */
    $check_email = "SELECT * FROM Users WHERE Email = '$email'";
    $result = mysqli_query($conn, $check_email);

    if (mysqli_num_rows($result) > 0) {
        $message = "This email is already registered!";
    } else {
        /* Insert new user */
        $sql = "INSERT INTO Users(Full_Name,Email,Password,User_Type,Registration_Date) VALUES('$full_name', '$email', '$password', '$user_type', CURDATE())";
        if (mysqli_query($conn, $sql)) {
            $message = "Account created successfully!";
        } else {
            $message = "Signup failed!";
        }
    }
}

?>

<!-- html part -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">
    <title>RoomRent Signup</title>
    <link rel="stylesheet" href="signup.css">
</head>
<body>
    <div class="signup-container">

        <!-- Left side -->
        <div class="left-side">
            <div class="logo">
                🏠 RoomRent
            </div>

            <h1>
                Find a place
                you can call home
            </h1>

            <p>
                Create your account and start
                searching for comfortable rooms
                in your preferred location.
            </p>

        </div>


        <!-- Right side -->
        <div class="right-side">
            <div class="signup-box">
                <h2>
                    Create Account
                </h2>

                <p class="welcome-text">
                    Join RoomRent and find your perfect room
                </p>

                <!-- Display message -->
                <?php
                if ($message != "") {
                    echo "<p class='message'>
                  $message
                  </p>";
                }
                ?>

                <!-- Signup form -->
                <form method="POST">
                    <label> Full Name</label>

                    <input type="text" name="full_name" placeholder="Enter your full name" required>

                    <label>Email Address</label>

                    <input type="email" name="email" placeholder="Enter your email" required>

                    <label> Password </label>
                    <input type="password" name="password" placeholder="Create a password" required>

                    <label> Account Type </label>

                    <select name="user_type" required>
                        <option value=""> Select account type</option>
                        <option value="Tenant"> Tenant</option>
                        <option value="Room Owner">Room Owner</option>
                    </select>


                    <button type="submit" name="Signup" Create Account </button>
                </form>

 
                <p class="login"> 
                    Already have an account?
                    <a href="login.php">Login </a>
                </p> 
            </div>
        </div>
    </div>
</body>
</html>