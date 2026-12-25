<?php

$host = "127.0.0.1";
$username = "root";
$db_password = "";
$database = "room_rental";

$conn = mysqli_connect(
    $host,
    $username,
    $db_password,
    $database
);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Auto-create bookings table if not exists
$createBookingsTable = "CREATE TABLE IF NOT EXISTS `bookings` (
  `BookingID` INT(11) NOT NULL AUTO_INCREMENT,
  `RoomID` INT(11) NOT NULL,
  `User_ID` INT(11) NOT NULL,
  `FullName` VARCHAR(100) NOT NULL,
  `Phone` VARCHAR(20) NOT NULL,
  `MoveInDate` VARCHAR(50) NOT NULL,
  `Duration` VARCHAR(50) DEFAULT NULL,
  `Message` TEXT DEFAULT NULL,
  `BookingDate` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Status` VARCHAR(50) NOT NULL DEFAULT 'Pending',
  PRIMARY KEY (`BookingID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
@mysqli_query($conn, $createBookingsTable);

// Auto-create notifications table if not exists
$createNotificationsTable = "CREATE TABLE IF NOT EXISTS `notifications` (
  `NotificationID` INT(11) NOT NULL AUTO_INCREMENT,
  `User_ID` INT(11) NOT NULL,
  `BookingID` INT(11) DEFAULT NULL,
  `RoomID` INT(11) DEFAULT NULL,
  `Title` VARCHAR(150) NOT NULL,
  `Message` TEXT NOT NULL,
  `Type` VARCHAR(40) NOT NULL DEFAULT 'info',
  `IsRead` TINYINT(1) NOT NULL DEFAULT 0,
  `CreatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`NotificationID`),
  KEY `User_ID` (`User_ID`),
  KEY `BookingID` (`BookingID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
@mysqli_query($conn, $createNotificationsTable);

// Normalize user roles to only 'User' and 'Admin'
@mysqli_query($conn, "UPDATE `users` SET `User_Type` = 'User' WHERE `User_Type` IS NULL OR LOWER(TRIM(`User_Type`)) IN ('room owner', 'tenant', '')");
@mysqli_query($conn, "ALTER TABLE `users` MODIFY `User_Type` VARCHAR(50) NOT NULL DEFAULT 'User'");

// Remove any rooms owned by Admin users from the database
@mysqli_query($conn, "DELETE i FROM `image` i INNER JOIN `roomdetails` r ON i.RoomID = r.RoomID INNER JOIN `users` u ON r.User_ID = u.User_ID WHERE LOWER(TRIM(u.User_Type)) = 'admin'");
@mysqli_query($conn, "DELETE n FROM `notifications` n INNER JOIN `roomdetails` r ON n.RoomID = r.RoomID INNER JOIN `users` u ON r.User_ID = u.User_ID WHERE LOWER(TRIM(u.User_Type)) = 'admin'");
@mysqli_query($conn, "DELETE b FROM `bookings` b INNER JOIN `roomdetails` r ON b.RoomID = r.RoomID INNER JOIN `users` u ON r.User_ID = u.User_ID WHERE LOWER(TRIM(u.User_Type)) = 'admin'");
@mysqli_query($conn, "DELETE r FROM `roomdetails` r INNER JOIN `users` u ON r.User_ID = u.User_ID WHERE LOWER(TRIM(u.User_Type)) = 'admin'");

if (!function_exists('isAdminSession')) {
    function isAdminSession(): bool {
        return isset($_SESSION['user_type']) && strtolower(trim($_SESSION['user_type'])) === 'admin';
    }
}

if (!function_exists('createNotification')) {
    function createNotification(mysqli $conn, int $userId, string $title, string $message, string $type = 'info', ?int $bookingId = null, ?int $roomId = null): bool {
        if ($userId <= 0) {
            return false;
        }
        $sql = "INSERT INTO notifications (User_ID, BookingID, RoomID, Title, Message, Type) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, "iiisss", $userId, $bookingId, $roomId, $title, $message, $type);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $ok;
    }
}

if (!function_exists('getUnreadNotificationCount')) {
    function getUnreadNotificationCount(mysqli $conn, int $userId): int {
        if ($userId <= 0) {
            return 0;
        }
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM notifications WHERE User_ID = ? AND IsRead = 0");
        if (!$stmt) {
            return 0;
        }
        mysqli_stmt_bind_param($stmt, "i", $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        return (int)($row['cnt'] ?? 0);
    }
}

if (!function_exists('roomHasApprovedBooking')) {
    function roomHasApprovedBooking(mysqli $conn, int $roomId): bool {
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM bookings WHERE RoomID = ? AND LOWER(TRIM(Status)) = 'approved'");
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, "i", $roomId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        return ((int)($row['cnt'] ?? 0)) > 0;
    }
}

if (!function_exists('processBookingDecision')) {
    /**
     * Approve, reject, or reset a booking request.
     * Returns ['ok' => bool, 'message' => string].
     */
    function processBookingDecision(mysqli $conn, int $bookingId, string $decision, int $actorUserId, bool $isAdmin = false): array {
        $decision = ucfirst(strtolower(trim($decision)));
        if ($bookingId <= 0 || !in_array($decision, ['Approved', 'Rejected', 'Pending'], true)) {
            return ['ok' => false, 'message' => 'Invalid booking action.'];
        }
        if ($decision === 'Pending' && !$isAdmin) {
            return ['ok' => false, 'message' => 'Only administrators can reset booking status.'];
        }

        $sql = "SELECT b.BookingID, b.RoomID, b.User_ID AS ApplicantID, b.FullName, b.MoveInDate, b.Status,
                       r.User_ID AS OwnerID, r.Title AS RoomTitle,
                       o.Full_Name AS OwnerName, o.Phone AS OwnerPhone, o.Email AS OwnerEmail
                FROM bookings b
                INNER JOIN roomdetails r ON b.RoomID = r.RoomID
                LEFT JOIN users o ON r.User_ID = o.User_ID
                WHERE b.BookingID = ?";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            return ['ok' => false, 'message' => 'Database error while loading booking.'];
        }
        mysqli_stmt_bind_param($stmt, "i", $bookingId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $booking = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if (!$booking) {
            return ['ok' => false, 'message' => 'Booking request not found.'];
        }

        $ownerId = (int)($booking['OwnerID'] ?? 0);
        $roomId = (int)$booking['RoomID'];
        $applicantId = (int)$booking['ApplicantID'];
        $roomTitle = $booking['RoomTitle'] ?? ('Room #' . $roomId);
        $ownerName = $booking['OwnerName'] ?? 'the room owner';

        if (!$isAdmin && $ownerId !== $actorUserId) {
            return ['ok' => false, 'message' => 'You are not authorized to respond to this booking request.'];
        }

        // Prevent approving a second booking for an already-approved room
        if ($decision === 'Approved') {
            $checkStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM bookings WHERE RoomID = ? AND LOWER(TRIM(Status)) = 'approved' AND BookingID <> ?");
            mysqli_stmt_bind_param($checkStmt, "ii", $roomId, $bookingId);
            mysqli_stmt_execute($checkStmt);
            $checkRes = mysqli_stmt_get_result($checkStmt);
            $alreadyApproved = (int)(mysqli_fetch_assoc($checkRes)['cnt'] ?? 0) > 0;
            mysqli_stmt_close($checkStmt);

            if ($alreadyApproved) {
                return ['ok' => false, 'message' => 'This room already has an approved booking and is no longer available.'];
            }
        }

        mysqli_begin_transaction($conn);
        try {
            $upd = mysqli_prepare($conn, "UPDATE bookings SET Status = ? WHERE BookingID = ?");
            mysqli_stmt_bind_param($upd, "si", $decision, $bookingId);
            mysqli_stmt_execute($upd);
            mysqli_stmt_close($upd);

            if ($decision === 'Approved') {
                // Mark room unavailable so it is removed from main page and cannot be booked again
                $updRoom = mysqli_prepare($conn, "UPDATE roomdetails SET Available = 'no' WHERE RoomID = ?");
                mysqli_stmt_bind_param($updRoom, "i", $roomId);
                mysqli_stmt_execute($updRoom);
                mysqli_stmt_close($updRoom);

                // Find all other pending/open bookings for this room and auto-reject them
                $otherStmt = mysqli_prepare($conn, "SELECT BookingID, User_ID FROM bookings WHERE RoomID = ? AND BookingID <> ? AND LOWER(TRIM(COALESCE(Status, ''))) NOT IN ('approved', 'rejected')");
                mysqli_stmt_bind_param($otherStmt, "ii", $roomId, $bookingId);
                mysqli_stmt_execute($otherStmt);
                $otherRes = mysqli_stmt_get_result($otherStmt);
                $otherPending = [];
                if ($otherRes) {
                    while ($row = mysqli_fetch_assoc($otherRes)) {
                        $otherPending[] = $row;
                    }
                }
                mysqli_stmt_close($otherStmt);

                $rejectedCount = count($otherPending);
                if ($rejectedCount > 0) {
                    $rejOthers = mysqli_prepare($conn, "UPDATE bookings SET Status = 'Rejected' WHERE RoomID = ? AND BookingID <> ? AND LOWER(TRIM(COALESCE(Status, ''))) NOT IN ('approved', 'rejected')");
                    mysqli_stmt_bind_param($rejOthers, "ii", $roomId, $bookingId);
                    mysqli_stmt_execute($rejOthers);
                    mysqli_stmt_close($rejOthers);

                    foreach ($otherPending as $op) {
                        createNotification(
                            $conn,
                            (int)$op['User_ID'],
                            'Room No Longer Available',
                            "Your booking request for \"$roomTitle\" was automatically rejected because another request was accepted.",
                            'booking_rejected',
                            (int)$op['BookingID'],
                            $roomId
                        );
                    }
                }

                // Notify approved applicant
                $contactInfo = '';
                if (!empty($booking['OwnerPhone'])) {
                    $contactInfo .= " Phone: " . $booking['OwnerPhone'] . ".";
                }
                if (!empty($booking['OwnerEmail'])) {
                    $contactInfo .= " Email: " . $booking['OwnerEmail'] . ".";
                }
                createNotification(
                    $conn,
                    $applicantId,
                    'Booking Approved',
                    "Your booking request for \"$roomTitle\" has been approved by $ownerName. You can now contact the owner to finalize your move-in.$contactInfo",
                    'booking_approved',
                    $bookingId,
                    $roomId
                );

                // Mark owner's request notification as read
                if ($ownerId > 0) {
                    $readStmt = mysqli_prepare($conn, "UPDATE notifications SET IsRead = 1 WHERE User_ID = ? AND BookingID = ? AND Type = 'booking_request'");
                    mysqli_stmt_bind_param($readStmt, "ii", $ownerId, $bookingId);
                    mysqli_stmt_execute($readStmt);
                    mysqli_stmt_close($readStmt);
                }
            } elseif ($decision === 'Rejected') {
                createNotification(
                    $conn,
                    $applicantId,
                    'Booking Declined',
                    "Your booking request for \"$roomTitle\" was declined. Feel free to browse other available rooms.",
                    'booking_rejected',
                    $bookingId,
                    $roomId
                );

                if ($ownerId > 0) {
                    $readStmt = mysqli_prepare($conn, "UPDATE notifications SET IsRead = 1 WHERE User_ID = ? AND BookingID = ? AND Type = 'booking_request'");
                    mysqli_stmt_bind_param($readStmt, "ii", $ownerId, $bookingId);
                    mysqli_stmt_execute($readStmt);
                    mysqli_stmt_close($readStmt);
                }
            } elseif ($decision === 'Pending' && $isAdmin) {
                // Re-open room availability only if no other booking is approved
                $chkStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM bookings WHERE RoomID = ? AND LOWER(TRIM(Status)) = 'approved'");
                mysqli_stmt_bind_param($chkStmt, "i", $roomId);
                mysqli_stmt_execute($chkStmt);
                $chkRes = mysqli_stmt_get_result($chkStmt);
                $hasApproved = (int)(mysqli_fetch_assoc($chkRes)['cnt'] ?? 0) > 0;
                mysqli_stmt_close($chkStmt);

                if (!$hasApproved) {
                    $updRoom = mysqli_prepare($conn, "UPDATE roomdetails SET Available = 'yes' WHERE RoomID = ?");
                    mysqli_stmt_bind_param($updRoom, "i", $roomId);
                    mysqli_stmt_execute($updRoom);
                    mysqli_stmt_close($updRoom);
                }
            }

            mysqli_commit($conn);

            $rejectedSuffix = ($decision === 'Approved' && isset($rejectedCount) && $rejectedCount > 0)
                ? " $rejectedCount other pending request(s) for this room were automatically rejected."
                : "";
            $msg = match ($decision) {
                'Approved' => "Booking #$bookingId approved. \"$roomTitle\" has been removed from public listings." . $rejectedSuffix,
                'Rejected' => "Booking #$bookingId declined.",
                default => "Booking #$bookingId status reset to Pending."
            };
            return ['ok' => true, 'message' => $msg];
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            return ['ok' => false, 'message' => 'Failed to update booking: ' . $e->getMessage()];
        }
    }
}
?>

