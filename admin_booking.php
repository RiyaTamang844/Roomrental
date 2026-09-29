<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'conn.php';
include 'authGuard.php';


/* Check admin */

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];


/* Get current user's role */

$roleSql = "SELECT user_Type FROM users WHERE User_ID = ?";

$roleStmt = mysqli_prepare($conn, $roleSql);

mysqli_stmt_bind_param($roleStmt, "i", $userId);

mysqli_stmt_execute($roleStmt);

$roleResult = mysqli_stmt_get_result($roleStmt);

$user = mysqli_fetch_assoc($roleResult);


if (!$user || strtolower($user['Role']) !== 'admin') {

    die("Access Denied. Admin only.");

}


/* Handle Approve / Reject */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $action = $_POST['action'] ?? '';


    if ($bookingId > 0) {

        if ($action === 'approve') {

            $status = 'Approved';

        } elseif ($action === 'reject') {

            $status = 'Rejected';

        } else {

            $status = '';

        }


        if (!empty($status)) {

            $updateSql = "UPDATE bookings
                          SET Status = ?
                          WHERE BookingID = ?";

            $updateStmt = mysqli_prepare($conn, $updateSql);

            mysqli_stmt_bind_param(
                $updateStmt,
                "si",
                $status,
                $bookingId
            );

            mysqli_stmt_execute($updateStmt);
        }
    }


    header("Location: admin_bookings.php");
    exit();

}


/* Get all bookings */

$sql = "SELECT
            b.BookingID,
            b.RoomID,
            b.FullName,
            b.Phone,
            b.MoveInDate,
            b.Duration,
            b.Message,
            b.BookingDate,
            b.Status,

            r.Title,
            r.Rent,
            r.RoomType,
            r.District,
            r.Localarea,

            u.Full_Name AS RoomOwner

        FROM bookings b

        LEFT JOIN roomdetails r
            ON b.RoomID = r.RoomID

        LEFT JOIN users u
            ON r.User_ID = u.User_ID

        ORDER BY b.BookingDate DESC";


$result = mysqli_query($conn, $sql);


if (!$result) {
    die("Database error: " . mysqli_error($conn));
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Bookings | RoomMate Finder</title>


    <link rel="preconnect"
          href="https://fonts.googleapis.com">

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


        /* NAVBAR */

        .navbar {
            background: white;
            border-bottom: 1px solid #e2e8f0;
            padding: 18px 0;
        }


        .nav-container {
            max-width: 1200px;
            margin: auto;
            padding: 0 20px;

            display: flex;
            justify-content: space-between;
            align-items: center;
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
            gap: 22px;
        }


        .nav-links a {
            text-decoration: none;
            color: #475569;
            font-weight: 600;
        }


        .nav-links a:hover {
            color: #4f46e5;
        }


        .logout-btn {
            padding: 9px 16px;
            border: 1px solid #4f46e5;
            border-radius: 8px;
            color: #4f46e5 !important;
        }


        /* PAGE */

        .container {
            max-width: 1100px;
            margin: 45px auto;
            padding: 0 20px;
        }


        .page-header {
            margin-bottom: 30px;
        }


        .page-header h1 {
            font-size: 30px;
            margin-bottom: 8px;
        }


        .page-header p {
            color: #64748b;
        }


        /* BOOKING CARD */

        .booking-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;

            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }


        .booking-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;

            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 18px;
            margin-bottom: 20px;
        }


        .room-title {
            font-size: 21px;
            margin-bottom: 7px;
        }


        .location {
            color: #64748b;
            font-size: 14px;
        }


        /* STATUS */

        .status {
            padding: 7px 14px;
            border-radius: 20px;

            font-size: 13px;
            font-weight: 800;
        }


        .pending {
            background: #fef3c7;
            color: #92400e;
        }


        .approved {
            background: #dcfce7;
            color: #166534;
        }


        .rejected {
            background: #fee2e2;
            color: #991b1b;
        }


        /* DETAILS */

        .details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }


        .detail {
            background: #f8fafc;
            padding: 12px;
            border-radius: 8px;
        }


        .label {
            display: block;
            font-size: 12px;
            color: #64748b;
            margin-bottom: 5px;
        }


        .value {
            font-size: 14px;
            font-weight: 700;
        }


        .rent {
            color: #4f46e5;
        }


        /* MESSAGE */

        .message {
            margin-top: 18px;
            padding: 14px;
            background: #f8fafc;
            border-radius: 8px;

            color: #475569;
            font-size: 14px;
        }


        /* ACTIONS */

        .actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }


        .approve-btn,
        .reject-btn {
            border: none;
            padding: 11px 20px;
            border-radius: 8px;

            font-family: inherit;
            font-weight: 700;
            cursor: pointer;
        }


        .approve-btn {
            background: #16a34a;
            color: white;
        }


        .approve-btn:hover {
            background: #15803d;
        }


        .reject-btn {
            background: #dc2626;
            color: white;
        }


        .reject-btn:hover {
            background: #b91c1c;
        }


        /* EMPTY */

        .empty {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 15px;
            padding: 60px;
            text-align: center;
        }


        .empty p {
            color: #64748b;
        }


        /* MOBILE */

        @media (max-width: 700px) {

            .nav-container {
                flex-direction: column;
                gap: 15px;
            }


            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }


            .booking-top {
                flex-direction: column;
                gap: 15px;
            }


            .details {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>


<body>


<!-- NAVBAR -->

<header class="navbar">

    <div class="nav-container">


        <a href="index.php" class="logo">

            <span class="logo-room">
                RoomMate
            </span>

            <span class="logo-finder">
                Finder
            </span>

        </a>


        <nav class="nav-links">

            <a href="index.php">
                Home
            </a>


            <a href="room.php">
                Find Rooms
            </a>


            <a href="admin_bookings.php">
                Bookings
            </a>


            <a href="logout.php"
               class="logout-btn">

                Logout

            </a>

        </nav>

    </div>

</header>



<!-- MAIN -->

<div class="container">


    <div class="page-header">

        <h1>
            Booking Requests
        </h1>

        <p>
            Review and manage room booking requests.
        </p>

    </div>



    <?php if (mysqli_num_rows($result) > 0): ?>


        <?php while ($booking = mysqli_fetch_assoc($result)): ?>


            <?php

            $status = strtolower(
                trim($booking['Status'])
            );


            $statusClass = 'pending';


            if ($status === 'approved') {

                $statusClass = 'approved';

            }

            elseif ($status === 'rejected') {

                $statusClass = 'rejected';

            }

            ?>


            <div class="booking-card">


                <!-- TOP -->

                <div class="booking-top">


                    <div>

                        <h2 class="room-title">

                            <?php
                            echo htmlspecialchars(
                                $booking['Title'] ?? 'Room'
                            );
                            ?>

                        </h2>


                        <p class="location">

                            📍

                            <?php
                            echo htmlspecialchars(
                                $booking['Localarea'] ?? ''
                            );
                            ?>,

                            <?php
                            echo htmlspecialchars(
                                $booking['District'] ?? ''
                            );
                            ?>

                        </p>

                    </div>


                    <span class="status <?php echo $statusClass; ?>">

                        <?php
                        echo htmlspecialchars(
                            ucfirst($status)
                        );
                        ?>

                    </span>


                </div>



                <!-- DETAILS -->

                <div class="details">


                    <div class="detail">

                        <span class="label">
                            Applicant Name
                        </span>

                        <span class="value">

                            <?php
                            echo htmlspecialchars(
                                $booking['FullName']
                            );
                            ?>

                        </span>

                    </div>


                    <div class="detail">

                        <span class="label">
                            Phone
                        </span>

                        <span class="value">

                            <?php
                            echo htmlspecialchars(
                                $booking['Phone']
                            );
                            ?>

                        </span>

                    </div>


                    <div class="detail">

                        <span class="label">
                            Room Rent
                        </span>

                        <span class="value rent">

                            Rs.

                            <?php
                            echo number_format(
                                $booking['Rent'] ?? 0
                            );
                            ?>

                            / month

                        </span>

                    </div>


                    <div class="detail">

                        <span class="label">
                            Move-in Date
                        </span>

                        <span class="value">

                            <?php
                            echo htmlspecialchars(
                                $booking['MoveInDate']
                            );
                            ?>

                        </span>

                    </div>


                    <div class="detail">

                        <span class="label">
                            Duration
                        </span>

                        <span class="value">

                            <?php
                            echo htmlspecialchars(
                                $booking['Duration'] ?: 'Not specified'
                            );
                            ?>

                        </span>

                    </div>


                    <div class="detail">

                        <span class="label">
                            Booking ID
                        </span>

                        <span class="value">

                            #<?php
                            echo $booking['BookingID'];
                            ?>

                        </span>

                    </div>


                </div>



                <!-- MESSAGE -->

                <?php if (!empty($booking['Message'])): ?>

                    <div class="message">

                        <strong>
                            Applicant Message:
                        </strong>

                        <?php
                        echo htmlspecialchars(
                            $booking['Message']
                        );
                        ?>

                    </div>

                <?php endif; ?>



                <!-- ACTIONS -->

                <?php if ($status === 'pending'): ?>

                    <div class="actions">


                        <form method="POST"
                              onsubmit="return confirm('Approve this booking?');">

                            <input
                                type="hidden"
                                name="booking_id"
                                value="<?php echo $booking['BookingID']; ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="approve"
                            >

                            <button
                                type="submit"
                                class="approve-btn"
                            >
                                ✓ Approve
                            </button>

                        </form>



                        <form method="POST"
                              onsubmit="return confirm('Reject this booking?');">

                            <input
                                type="hidden"
                                name="booking_id"
                                value="<?php echo $booking['BookingID']; ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="reject"
                            >

                            <button
                                type="submit"
                                class="reject-btn"
                            >
                                ✕ Reject
                            </button>

                        </form>


                    </div>

                <?php endif; ?>


            </div>


        <?php endwhile; ?>


    <?php else: ?>


        <div class="empty">

            <h2>
                No Booking Requests
            </h2>

            <br>

            <p>
                There are currently no booking requests.
            </p>

        </div>


    <?php endif; ?>


</div>


</body>

</html>