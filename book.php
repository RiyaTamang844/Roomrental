<?php
include 'conn.php';
include 'authGuard.php';

if (!isset($_GET['room_id']) || empty($_GET['room_id'])) {
    header("Location: room.php");
    exit();
}

$room_id = (int)$_GET['room_id'];
$userId = (int)$_SESSION['user_id'];

if (isAdminSession()) {
    header("Location: admin.php");
    exit();
}

$stmt = mysqli_prepare($conn, "SELECT r.*, u.Full_Name AS owner_name, u.Phone AS owner_phone FROM roomdetails r LEFT JOIN users u ON r.User_ID = u.User_ID WHERE r.RoomID = ?");
mysqli_stmt_bind_param($stmt, "i", $room_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$room = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

$blockedReason = "";
if (!$room) {
    $blockedReason = "The requested room listing could not be found.";
} else {
    $hasApproved = roomHasApprovedBooking($conn, $room_id);
    $isAvailable = strtolower(trim($room['Available'])) === 'yes';
    $ownerId = (int)($room['User_ID'] ?? 0);

    if ($ownerId === $userId) {
        $blockedReason = "You cannot book your own listed room.";
    } elseif (!$isAvailable || $hasApproved) {
        $blockedReason = "This room has already been booked or is currently unavailable.";
    } else {
        $dupStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM bookings WHERE RoomID = ? AND User_ID = ? AND LOWER(TRIM(Status)) = 'pending'");
        mysqli_stmt_bind_param($dupStmt, "ii", $room_id, $userId);
        mysqli_stmt_execute($dupStmt);
        $dupRes = mysqli_stmt_get_result($dupStmt);
        $hasPending = ((int)(mysqli_fetch_assoc($dupRes)['cnt'] ?? 0)) > 0;
        mysqli_stmt_close($dupStmt);

        if ($hasPending) {
            $blockedReason = "You already have a pending booking request for this room.";
        }
    }
}

$roomImage = "https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80";
if ($room) {
    $imageStmt = mysqli_prepare($conn, "SELECT Imageurl FROM image WHERE RoomID = ? LIMIT 1");
    mysqli_stmt_bind_param($imageStmt, "i", $room_id);
    mysqli_stmt_execute($imageStmt);
    $imageResult = mysqli_stmt_get_result($imageStmt);
    $imageRow = $imageResult ? mysqli_fetch_assoc($imageResult) : null;
    mysqli_stmt_close($imageStmt);
    if ($imageRow && !empty($imageRow['Imageurl'])) {
        $roomImage = $imageRow['Imageurl'];
    }
}

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && empty($blockedReason) && $room) {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $moveInDate = trim($_POST['move_in_date'] ?? '');
    $duration = trim($_POST['duration'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($fullName === '' || $phone === '' || $moveInDate === '') {
        $error = "Please fill in all required fields.";
    } else {
        $insertStmt = mysqli_prepare($conn, "INSERT INTO bookings (RoomID, User_ID, FullName, Phone, MoveInDate, Duration, Message, Status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')");
        if (!$insertStmt) {
            $error = "Database error: " . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($insertStmt, "iisssss", $room_id, $userId, $fullName, $phone, $moveInDate, $duration, $message);
            if (mysqli_stmt_execute($insertStmt)) {
                $bookingId = (int)mysqli_insert_id($conn);
                $ownerId = (int)($room['User_ID'] ?? 0);
                $roomTitle = $room['Title'] ?? ('Room #' . $room_id);

                if ($ownerId > 0) {
                    $notifMsg = "$fullName requested to book your room \"$roomTitle\" for move-in on $moveInDate" . ($duration !== '' ? " ($duration)." : ".");
                    createNotification($conn, $ownerId, 'New Booking Request', $notifMsg, 'booking_request', $bookingId, $room_id);
                }

                $success = "Your booking request has been sent to the room owner. You will be notified once they respond.";
            } else {
                $error = "Booking failed: " . mysqli_error($conn);
            }
            mysqli_stmt_close($insertStmt);
        }
    }
}
$activePage = 'book.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Booking | RoomMate Finder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&family=Fraunces:ital,opsz,wght@0,9..144,400..700;1,9..144,400..600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=<?php echo @filemtime('style.css'); ?>">

    <style>
        .booking-shell {
            width: 1080px;
            max-width: 94%;
            margin: 36px auto 76px;
            flex: 1;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 18px;
            color: var(--ink-muted);
            text-decoration: none;
            font-weight: 600;
            font-size: 13.5px;
        }

        .back-link:hover { color: var(--olive); }

        .folio-head {
            margin-bottom: 28px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--rule);
        }

        .folio-head h1 {
            font-size: clamp(28px, 3.6vw, 40px);
            font-weight: 500;
            margin-top: 8px;
        }

        .folio-head p {
            color: var(--ink-muted);
            font-size: 15px;
            margin-top: 4px;
        }

        .booking-layout {
            display: grid;
            grid-template-columns: 0.92fr 1.08fr;
            gap: 30px;
            align-items: start;
        }

        .receipt-card {
            background: var(--surface);
            border: 1px solid var(--rule);
            border-top: 4px solid var(--amber);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-card);
        }

        .receipt-img {
            width: 100%;
            height: 210px;
            object-fit: cover;
            display: block;
        }

        .receipt-body {
            padding: 24px;
        }

        .receipt-body h2 {
            font-size: 22px;
            margin-bottom: 4px;
        }

        .receipt-loc {
            font-size: 13.5px;
            color: var(--ink-muted);
            margin-bottom: 18px;
        }

        .receipt-rows {
            border-top: 1px dashed var(--rule);
            padding-top: 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .receipt-row {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
        }

        .receipt-row span { color: var(--ink-muted); }
        .receipt-row strong { color: var(--ink); font-variant-numeric: tabular-nums; }

        .receipt-total {
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1.5px solid var(--ink);
            display: flex;
            justify-content: space-between;
            align-items: baseline;
        }

        .receipt-total span {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--ink-muted);
        }

        .receipt-total strong {
            font-family: var(--font-display);
            font-size: 28px;
            color: var(--olive);
            font-variant-numeric: tabular-nums;
        }

        .booking-form-card {
            background: var(--surface);
            border: 1px solid var(--rule);
            border-radius: var(--radius-lg);
            padding: 32px;
            box-shadow: var(--shadow-card);
        }

        .booking-form-card h2 {
            font-size: 24px;
            font-weight: 500;
            margin-bottom: 22px;
        }

        .form-group { margin-bottom: 18px; }

        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--ink-soft);
            margin-bottom: 7px;
        }

        .req { color: var(--danger); }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            min-height: 46px;
            padding: 0 13px;
            border: 1.5px solid var(--rule);
            border-radius: var(--radius-xs);
            background: var(--surface-warm);
            color: var(--ink);
            font-family: var(--font-sans);
            font-size: 14.5px;
            outline: none;
            transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
        }

        .form-group textarea {
            padding: 12px 13px;
            min-height: 110px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            background: #ffffff;
            border-color: var(--olive);
            box-shadow: 0 0 0 3px rgba(88, 117, 41, 0.14);
        }

        .state-card {
            background: var(--surface);
            border: 1px solid var(--rule);
            border-top: 4px solid var(--olive);
            border-radius: var(--radius-lg);
            padding: 56px 28px;
            text-align: center;
        }

        .state-card h2 {
            font-size: 28px;
            margin-bottom: 8px;
        }

        .state-card p {
            color: var(--ink-muted);
            max-width: 460px;
            margin: 0 auto 24px;
        }

        .state-actions {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .booking-submit-btn,
        .booking-state-primary,
        .booking-state-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 46px;
            padding: 0 22px;
            border-radius: var(--radius-sm);
            font-family: var(--font-sans);
            font-size: 14.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.18s ease, border-color 0.18s ease;
        }

        .booking-submit-btn {
            width: 100%;
            height: 50px;
            border: none;
            background: var(--olive);
            color: #ffffff;
        }

        .booking-submit-btn:hover { background: var(--olive-700); }

        .booking-state-primary {
            background: var(--olive);
            color: #ffffff;
            border: 1.5px solid var(--olive);
        }

        .booking-state-primary:hover { background: var(--olive-700); }

        .booking-state-secondary {
            background: var(--surface);
            color: var(--ink);
            border: 1.5px solid var(--rule);
        }

        .booking-state-secondary:hover { border-color: var(--olive); color: var(--olive); }

        @media (max-width: 820px) {
            .booking-layout { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="booking-shell">
        <a href="<?php echo $room ? 'view.php?room_id=' . $room_id : 'room.php'; ?>" class="back-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            <span><?php echo $room ? 'Back to Room' : 'Back to Explore'; ?></span>
        </a>

        <?php if (!empty($blockedReason)): ?>
            <div class="state-card">
                <h2>Unable to book this room</h2>
                <p><?php echo htmlspecialchars($blockedReason); ?></p>
                <div class="state-actions">
                    <a href="room.php" class="booking-state-primary">Explore Open Rooms</a>
                    <a href="mybookings.php" class="booking-state-secondary">View Bookings</a>
                </div>
            </div>
        <?php else: ?>
            <div class="folio-head">
                <div class="eyebrow">Reservation Request</div>
                <h1>Confirm your stay details</h1>
                <p>The room owner receives an instant notification and can approve or decline your request.</p>
            </div>

            <?php if (!empty($success)): ?>
                <div class="state-card">
                    <div class="alert-box success" style="justify-content: center; max-width: 560px; margin: 0 auto 22px;">
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                    <h2>Request sent to owner</h2>
                    <p>You will receive a notification as soon as they respond. Track everything under Bookings.</p>
                    <div class="state-actions">
                        <a href="mybookings.php" class="booking-state-primary">View My Bookings</a>
                        <a href="room.php" class="booking-state-secondary">Browse More Rooms</a>
                    </div>
                </div>
            <?php else: ?>
                <?php if (!empty($error)): ?>
                    <div class="alert-box error">
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <div class="booking-layout">
                    <aside class="receipt-card">
                        <img src="<?php echo htmlspecialchars($roomImage); ?>" alt="<?php echo htmlspecialchars($room['Title']); ?>" class="receipt-img">
                        <div class="receipt-body">
                            <h2><?php echo htmlspecialchars($room['Title']); ?></h2>
                            <p class="receipt-loc"><?php echo htmlspecialchars($room['Localarea'] . ', ' . $room['District']); ?></p>
                            <div class="receipt-rows">
                                <div class="receipt-row"><span>Room Type</span><strong><?php echo htmlspecialchars($room['RoomType']); ?></strong></div>
                                <div class="receipt-row"><span>Floor Area</span><strong><?php echo (int)$room['Size']; ?> sq ft</strong></div>
                                <div class="receipt-row"><span>Floor Level</span><strong><?php echo (int)$room['Floor']; ?></strong></div>
                                <div class="receipt-row"><span>Security Deposit</span><strong>Rs. <?php echo number_format($room['Securitydeposit']); ?></strong></div>
                                <div class="receipt-row"><span>Available From</span><strong><?php echo htmlspecialchars($room['Availablefrom']); ?></strong></div>
                                <div class="receipt-row"><span>Listed By</span><strong><?php echo htmlspecialchars($room['owner_name'] ?? 'Member'); ?></strong></div>
                            </div>
                            <div class="receipt-total">
                                <span>Monthly Rent</span>
                                <strong>Rs. <?php echo number_format($room['Rent']); ?></strong>
                            </div>
                        </div>
                    </aside>

                    <div class="booking-form-card">
                        <h2>Applicant Information</h2>
                        <form method="POST" action="book.php?room_id=<?php echo $room_id; ?>">
                            <div class="form-group">
                                <label for="full_name">Full Name <span class="req">*</span></label>
                                <input type="text" id="full_name" name="full_name" placeholder="Enter your full name" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ($_SESSION['user_name'] ?? '')); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="phone">Phone Number <span class="req">*</span></label>
                                <input type="tel" id="phone" name="phone" placeholder="+977-98XXXXXXXX" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="move_in_date">Move-in Date <span class="req">*</span></label>
                                <input type="date" id="move_in_date" name="move_in_date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($_POST['move_in_date'] ?? ''); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="duration">Expected Stay</label>
                                <select id="duration" name="duration">
                                    <option value="">Flexible / not sure yet</option>
                                    <option value="1 Month">1 Month</option>
                                    <option value="3 Months">3 Months</option>
                                    <option value="6 Months">6 Months</option>
                                    <option value="1 Year">1 Year</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="message">Note to Owner</label>
                                <textarea id="message" name="message" placeholder="Briefly introduce yourself or share move-in details..."><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                            </div>

                            <button type="submit" class="booking-submit-btn">Send Booking Request</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>
