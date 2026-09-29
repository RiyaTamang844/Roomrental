<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

include 'conn.php';
include 'authGuard.php';

if (!isset($_GET['room_id']) || empty($_GET['room_id'])) {
    header("Location: room.php");
    exit();
}

$room_id = (int)$_GET['room_id'];

$userId = $_SESSION['user_id'];

$sql = "SELECT 
            r.*,
            u.Full_Name AS owner_name
        FROM roomdetails r
        LEFT JOIN users u ON r.User_ID = u.User_ID
        WHERE r.RoomID = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $room_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$room = mysqli_fetch_assoc($result);


if (!$room) {
    die("Room not found.");
}

$isAvailable = strtolower(trim($room['Available'])) === 'yes';

if (!$isAvailable) {
    die("Sorry, this room is currently not available.");
}

$imageSql = "SELECT Imageurl 
             FROM image 
             WHERE RoomID = ? 
             LIMIT 1";

$imageStmt = mysqli_prepare($conn, $imageSql);

if ($imageStmt) {

    mysqli_stmt_bind_param($imageStmt, "i", $room_id);

    mysqli_stmt_execute($imageStmt);

    $imageResult = mysqli_stmt_get_result($imageStmt);

    $imageRow = mysqli_fetch_assoc($imageResult);

} else {

    $imageRow = null;
}


$roomImage = "";

if ($imageRow && !empty($imageRow['Imageurl'])) {
    $roomImage = $imageRow['Imageurl'];
}

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $moveInDate = $_POST['move_in_date'] ?? '';
    $duration = trim($_POST['duration'] ?? '');
    $message = trim($_POST['message'] ?? '');


    if (empty($fullName) || empty($phone) || empty($moveInDate)) {

        $error = "Please fill in all required fields.";

    } else {

        $insertSql = "INSERT INTO bookings
                    (RoomID, User_ID, FullName, Phone, MoveInDate, Duration, Message)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

        $insertStmt = mysqli_prepare($conn, $insertSql);
        if (!$insertStmt) {

            $error = "Database error: " . mysqli_error($conn);

        } else {
            mysqli_stmt_bind_param(
                $insertStmt,
                "iisssss",
                $room_id,
                $userId,
                $fullName,
                $phone,
                $moveInDate,
                $duration,
                $message
            );

            if (mysqli_stmt_execute($insertStmt)) {

                $success = "Booking request submitted successfully!";

            } else {

                $error = "Booking failed: " . mysqli_error($conn);

            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Book Room | RoomMate Finder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }


        body {
            background: #f8fafc;
            color: #1e293b;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }


        .navbar {
            background: white;
            border-bottom: 1px solid #e5e7eb;
            padding: 18px 0;
        }


        .nav-container {
            max-width: 1200px;
            margin: auto;
            padding: 0 20px;

            display: flex;
            align-items: center;
            justify-content: space-between;
        }


        .logo {
            text-decoration: none;
            font-size: 22px;
            font-weight: 800;
        }


        .logo-room {
            color: #1e293b;
        }


        .logo-finder {
            color: #4f46e5;
        }


        .nav-links {
            display: flex;
            align-items: center;
            gap: 25px;
        }


        .nav-links a {
            text-decoration: none;
            color: #475569;
            font-weight: 600;
        }


        .nav-links a:hover {
            color: #4f46e5;
        }

        .user-greeting {
            font-weight: 600;
            color: #475569;
        }

        .logout-btn {
            border: 1px solid #4f46e5;
            color: #4f46e5 !important;
            padding: 9px 16px;
            border-radius: 8px;
        }

        .booking-container {
            max-width: 1000px;
            margin: 45px auto;
            padding: 0 20px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 25px;

            color: #4f46e5;
            text-decoration: none;
            font-weight: 700;
        }

        .page-title {
            font-size: 30px;
            margin-bottom: 25px;
        }

        .booking-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }


        .room-summary,
        .booking-form {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 25px;

            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        .room-image {
            width: 100%;
            height: 240px;
            object-fit: cover;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .room-title {
            font-size: 23px;
            margin-bottom: 8px;
        }

        .location {
            color: #64748b;
            margin-bottom: 18px;
        }

        .rent {
            color: #4f46e5;
            font-size: 24px;
            font-weight: 800;
            margin-bottom: 20px;
        }

        .rent span {
            font-size: 14px;
            color: #64748b;
            font-weight: 500;
        }

        .room-info {
            border-top: 1px solid #e2e8f0;
            padding-top: 15px;
        }

        .room-info p {
            margin-bottom: 10px;
            color: #475569;
        }

        .room-info strong {
            color: #1e293b;
        }

        .booking-form h2 {
            font-size: 22px;
            margin-bottom: 22px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: 700;
            font-size: 14px;
        }

        .required {
            color: #ef4444;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 14px;

            border: 1px solid #cbd5e1;
            border-radius: 9px;

            font-family: inherit;
            font-size: 14px;

            outline: none;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #4f46e5;
        }

        .form-group textarea {
            height: 100px;
            resize: vertical;
        }

        .confirm-btn {
            width: 100%;
            padding: 14px;

            border: none;
            border-radius: 10px;

            background: #4f46e5;
            color: white;

            font-family: inherit;
            font-size: 15px;
            font-weight: 800;

            cursor: pointer;
        }

        .confirm-btn:hover {
            background: #4338ca;
        }

        .success-message {
            background: #dcfce7;
            color: #166534;

            padding: 15px;
            border-radius: 10px;

            margin-bottom: 20px;
        }

        .success-message a {
            color: #166534;
            font-weight: 700;
        }

        .error-message {
            background: #fee2e2;
            color: #991b1b;

            padding: 15px;
            border-radius: 10px;

            margin-bottom: 20px;
        }

        @media (max-width: 768px) {

            .booking-layout {
                grid-template-columns: 1fr;
            }

            .nav-links {
                gap: 10px;
                flex-wrap: wrap;
            }

            .page-title {
                font-size: 25px;
            }

        }

    </style>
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

            <span class="user-greeting">
                Hi, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>
            </span>

            <a href="logout.php" class="logout-btn">
                Logout
            </a>

        </nav>
    </div>

</header>

<div class="booking-container">

    <a href="view.php?room_id=<?php echo $room_id; ?>"
       class="back-link">

        ← Back to Room Details
    </a>


    <h1 class="page-title">
        Book This Room
    </h1>

    <?php if (!empty($success)): ?>

        <div class="success-message">

            <?php echo htmlspecialchars($success); ?>

            <br><br>

            <a href="mybookings.php">
                View My Bookings →
            </a>

        </div>

    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="error-message">
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>


    <div class="booking-layout">

        <div class="room-summary">


            <?php if (!empty($roomImage)): ?>

                <img
                    src="<?php echo htmlspecialchars($roomImage); ?>"
                    alt="Room Image"
                    class="room-image"
                >

            <?php endif; ?>

            <h2 class="room-title">
                <?php echo htmlspecialchars($room['Title']); ?>

            </h2>


            <p class="location">
                <?php echo htmlspecialchars($room['Localarea']); ?>,
                <?php echo htmlspecialchars($room['District']); ?>

            </p>

            <div class="rent">

                Rs. <?php echo number_format($room['Rent']); ?>

                <span>/ month</span>

            </div>


            <div class="room-info">

                <p>
                    <strong>Room Type:</strong>
                    <?php echo htmlspecialchars($room['RoomType']); ?>
                </p>

                <p>
                    <strong>Size:</strong>
                    <?php echo (int)$room['Size']; ?> sq ft
                </p>

                <p>
                    <strong>Floor:</strong>
                    <?php echo (int)$room['Floor']; ?>
                </p>

                <p>
                    <strong>Security Deposit:</strong>
                    Rs. <?php echo number_format($room['Securitydeposit']); ?>
                </p>

                <p>
                    <strong>Available From:</strong>
                    <?php echo htmlspecialchars($room['Availablefrom']); ?>
                </p>

                <p>
                    <strong>Landlord:</strong>
                    <?php echo htmlspecialchars($room['owner_name'] ?? 'Owner'); ?>
                </p>

            </div>
        </div>

        <div class="booking-form">
            <h2>
                Booking Information
            </h2>


            <?php if (empty($success)): ?>

                <form method="POST"
                      action="book.php?room_id=<?php echo $room_id; ?>">

                    <div class="form-group">

                        <label for="full_name">
                            Full Name
                            <span class="required">*</span>
                        </label>

                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            placeholder="Enter your full name"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="phone">
                            Phone Number
                            <span class="required">*</span>
                        </label>

                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            placeholder="Enter your phone number"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="move_in_date">
                            Move-in Date
                            <span class="required">*</span>
                        </label>

                        <input
                            type="date"
                            id="move_in_date"
                            name="move_in_date"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="duration">
                            Duration
                        </label>

                        <select
                            id="duration"
                            name="duration"
                        >

                            <option value="">
                                Select duration
                            </option>

                            <option value="1 Month">
                                1 Month
                            </option>

                            <option value="3 Months">
                                3 Months
                            </option>

                            <option value="6 Months">
                                6 Months
                            </option>

                            <option value="1 Year">
                                1 Year
                            </option>

                        </select>
                    </div>

                    <div class="form-group">

                        <label for="message">
                            Message to Landlord
                        </label>

                        <textarea
                            id="message"
                            name="message"
                            placeholder="Write a message to the landlord..."
                        ></textarea>

                    </div>

                    <button
                        type="submit"
                        class="confirm-btn"
                    >
                        Confirm Booking
                    </button>
                </form>
            <?php endif; ?>

        </div>
    </div>
</div>
</body>
</html>