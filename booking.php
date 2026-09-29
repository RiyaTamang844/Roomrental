<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'conn.php';
include 'authGuard.php';

$userId = $_SESSION['user_id'];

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
            r.Localarea
        FROM bookings b
        LEFT JOIN roomdetails r ON b.RoomID = r.RoomID
        WHERE b.User_ID = ?
        ORDER BY b.BookingDate DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $userId);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Bookings | RoomMate Finder</title>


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
            border-bottom: 1px solid #e2e8f0;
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
            gap: 24px;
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
            color: #475569;
            font-weight: 600;
        }


        .logout-btn {
            border: 1px solid #4f46e5;
            color: #4f46e5 !important;
            padding: 9px 16px;
            border-radius: 8px;
        }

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

        .booking-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;

            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }


        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;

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

        .status {
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 800;
            white-space: nowrap;
        }


        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }


        .status-approved {
            background: #dcfce7;
            color: #166534;
        }


        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }


        .status-booked {
            background: #dbeafe;
            color: #1e40af;
        }


        .booking-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }


        .detail {
            padding: 12px;
            background: #f8fafc;
            border-radius: 8px;
        }


        .detail-label {
            display: block;
            color: #64748b;
            font-size: 12px;
            margin-bottom: 4px;
        }


        .detail-value {
            font-weight: 700;
            font-size: 14px;
        }


        .rent {
            color: #4f46e5;
            font-weight: 800;
        }

        .message {
            margin-top: 18px;
            padding: 14px;
            background: #f8fafc;
            border-radius: 8px;
            color: #475569;
            font-size: 14px;
        }


        .message strong {
            color: #1e293b;
        }

        .view-room {
            display: inline-block;
            margin-top: 18px;

            padding: 10px 16px;

            background: #4f46e5;
            color: white;

            text-decoration: none;

            border-radius: 8px;

            font-size: 14px;
            font-weight: 700;
        }


        .view-room:hover {
            background: #4338ca;
        }


        .empty-box {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 15px;

            padding: 60px 30px;

            text-align: center;
        }


        .empty-box h2 {
            margin-bottom: 10px;
        }


        .empty-box p {
            color: #64748b;
            margin-bottom: 22px;
        }


        .find-room-btn {
            display: inline-block;

            background: #4f46e5;
            color: white;

            padding: 12px 20px;

            border-radius: 9px;

            text-decoration: none;
            font-weight: 700;
        }


        .find-room-btn:hover {
            background: #4338ca;
        }

        @media (max-width: 700px) {

            .booking-header {
                flex-direction: column;
            }


            .booking-details {
                grid-template-columns: 1fr;
            }


            .nav-container {
                flex-direction: column;
                gap: 15px;
            }


            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }

        }

    </style>
</head>
<body>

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


            <a href="addroom.php">
                Add Room
            </a>


            <a href="mybookings.php">
                My Bookings
            </a>


            <span class="user-greeting">

                Hi,
                <?php
                echo htmlspecialchars(
                    $_SESSION['user_name'] ?? 'User'
                );
                ?>

            </span>


            <a href="logout.php" class="logout-btn">
                Logout
            </a>

        </nav>
    </div>

</header>


<div class="container">
    <div class="page-header">

        <h1>
            My Bookings
        </h1>

        <p>
            View and track your room booking requests.
        </p>

    </div>


    <?php if (mysqli_num_rows($result) > 0): ?>

        <?php while ($booking = mysqli_fetch_assoc($result)): ?>
            <?php

            $status = strtolower(
                trim($booking['Status'])
            );

            $statusClass = "status-pending";

            if ($status === "approved") {
                $statusClass = "status-approved";
            }

            elseif ($status === "rejected") {
                $statusClass = "status-rejected";
            }

            elseif ($status === "booked") {
                $statusClass = "status-booked";
            }

            ?>


            <div class="booking-card">

                <div class="booking-header">
                    <div>
                        <h2 class="room-title">

                            <?php
                            echo htmlspecialchars(
                                $booking['Title'] ?? 'Room'
                            );
                            ?>

                        </h2>


                        <p class="location">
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


                <div class="booking-details">


                    <div class="detail">

                        <span class="detail-label">
                            Monthly Rent
                        </span>

                        <span class="detail-value rent">

                            Rs.
                            <?php
                            echo number_format(
                                $booking['Rent'] ?? 0
                            );
                            ?>

                        </span>

                    </div>


                    <div class="detail">

                        <span class="detail-label">
                            Room Type
                        </span>

                        <span class="detail-value">

                            <?php
                            echo htmlspecialchars(
                                $booking['RoomType'] ?? ''
                            );
                            ?>

                        </span>

                    </div>


                    <div class="detail">

                        <span class="detail-label">
                            Move-in Date
                        </span>

                        <span class="detail-value">

                            <?php
                            echo htmlspecialchars(
                                $booking['MoveInDate']
                            );
                            ?>

                        </span>

                    </div>


                    <div class="detail">

                        <span class="detail-label">
                            Duration
                        </span>

                        <span class="detail-value">

                            <?php
                            echo htmlspecialchars(
                                $booking['Duration'] ?: 'Not specified'
                            );
                            ?>

                        </span>

                    </div>


                    <div class="detail">

                        <span class="detail-label">
                            Booking Date
                        </span>

                        <span class="detail-value">

                            <?php
                            echo date(
                                'M d, Y',
                                strtotime($booking['BookingDate'])
                            );
                            ?>

                        </span>

                    </div>


                    <div class="detail">

                        <span class="detail-label">
                            Booking ID
                        </span>

                        <span class="detail-value">

                            #<?php
                            echo $booking['BookingID'];
                            ?>

                        </span>

                    </div>
                </div>


                <?php if (!empty($booking['Message'])): ?>

                    <div class="message">

                        <strong>
                            Your Message:
                        </strong>

                        <?php
                        echo htmlspecialchars(
                            $booking['Message']
                        );
                        ?>

                    </div>

                <?php endif; ?>

                <a
                    href="view.php?room_id=<?php echo $booking['RoomID']; ?>"
                    class="view-room"
                >
                    View Room
                </a>

            </div>
        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty-box">

            <h2>
                No Bookings Yet
            </h2>

            <p>
                You haven't booked any rooms yet.
                Find a room that suits you and send a booking request.
            </p>


            <a href="room.php" class="find-room-btn">
                Find Rooms
            </a>

        </div>
    <?php endif; ?>

</div>
</body>
</html>