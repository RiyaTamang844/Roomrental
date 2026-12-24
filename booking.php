<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'conn.php';
include 'authGuard.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$message = "";
$messageType = "";

// Handle booking cancellation by user if pending
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['cancel_booking_id'])) {
    $cancelId = (int)$_POST['cancel_booking_id'];
    if ($cancelId > 0) {
        $cancelSql = "DELETE FROM bookings WHERE BookingID = ? AND User_ID = ? AND Status = 'Pending'";
        $cancelStmt = mysqli_prepare($conn, $cancelSql);
        if ($cancelStmt) {
            mysqli_stmt_bind_param($cancelStmt, "ii", $cancelId, $userId);
            if (mysqli_stmt_execute($cancelStmt) && mysqli_stmt_affected_rows($cancelStmt) > 0) {
                $message = "Booking request #$cancelId successfully cancelled.";
                $messageType = "success";
            } else {
                $message = "Unable to cancel booking request. It may already be processed.";
                $messageType = "error";
            }
        }
    }
}

// Fetch user's bookings with room and owner details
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
            u.Full_Name AS LandlordName,
            u.Phone AS LandlordPhone,
            u.Email AS LandlordEmail,
            (SELECT Imageurl FROM image WHERE RoomID = r.RoomID LIMIT 1) AS Imageurl
        FROM bookings b
        LEFT JOIN roomdetails r ON b.RoomID = r.RoomID
        LEFT JOIN users u ON r.User_ID = u.User_ID
        WHERE b.User_ID = ?
        ORDER BY b.BookingDate DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    die("Database error: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$bookings = [];
$counts = ['all' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];

while ($row = mysqli_fetch_assoc($result)) {
    $bookings[] = $row;
    $counts['all']++;
    $st = strtolower(trim($row['Status']));
    if (isset($counts[$st])) {
        $counts[$st]++;
    }
}

$filter = strtolower(trim($_GET['filter'] ?? 'all'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings | RoomMate Finder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f8fafc; color: #1e293b; font-family: 'Plus Jakarta Sans', sans-serif; }

        .container { max-width: 1100px; margin: 40px auto; padding: 0 20px; }

        .page-header { margin-bottom: 28px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 16px; }
        .page-header h1 { font-family: 'Outfit', sans-serif; font-size: 32px; font-weight: 800; color: #0f172a; }
        .page-header p { color: #64748b; font-size: 15px; margin-top: 4px; }

        /* Filter Tabs */
        .filter-tabs { display: flex; gap: 10px; background: #e2e8f0; padding: 5px; border-radius: 12px; margin-bottom: 25px; flex-wrap: wrap; }
        .filter-tab { padding: 9px 18px; text-decoration: none; font-weight: 700; font-size: 14px; border-radius: 8px; color: #475569; transition: all 0.2s ease; }
        .filter-tab:hover { color: #1e293b; }
        .filter-tab.active { background: white; color: #4f46e5; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        .count-badge { font-size: 12px; padding: 2px 7px; border-radius: 10px; background: #cbd5e1; color: #334155; margin-left: 6px; }
        .filter-tab.active .count-badge { background: #e0e7ff; color: #4f46e5; }

        /* Booking Cards */
        .booking-card { background: white; border: 1px solid #e2e8f0; border-radius: 18px; padding: 24px; margin-bottom: 24px; box-shadow: 0 4px 20px rgba(0,0,0,0.04); transition: transform 0.2s ease, box-shadow 0.2s ease; }
        .booking-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(0,0,0,0.07); }

        .booking-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 18px; margin-bottom: 20px; flex-wrap: wrap; }
        .room-meta { display: flex; gap: 16px; align-items: center; }
        .room-thumb { width: 70px; height: 70px; border-radius: 12px; object-fit: cover; background: #e2e8f0; }
        .room-title { font-size: 20px; font-weight: 800; color: #0f172a; margin-bottom: 4px; }
        .location { color: #64748b; font-size: 14px; font-weight: 500; }

        /* Status Badges */
        .status-badge { padding: 8px 16px; border-radius: 20px; font-size: 13px; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; text-transform: capitalize; }
        .status-pending { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .status-approved { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .status-rejected { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        .booking-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 20px; }
        .detail-item { background: #f8fafc; padding: 12px 14px; border-radius: 10px; border: 1px solid #f1f5f9; }
        .detail-label { display: block; color: #64748b; font-size: 12px; font-weight: 600; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px; }
        .detail-value { font-weight: 700; font-size: 15px; color: #1e293b; }
        .detail-value.rent { color: #4f46e5; font-weight: 800; }

        .status-box { padding: 16px; border-radius: 12px; margin-top: 15px; font-size: 14px; line-height: 1.5; }
        .status-box.pending { background: #fffbeb; border: 1px solid #fef3c7; color: #b45309; }
        .status-box.approved { background: #f0fdf4; border: 1px solid #dcfce7; color: #15803d; }
        .status-box.rejected { background: #fef2f2; border: 1px solid #fee2e2; color: #b91c1c; }

        .landlord-contact { margin-top: 10px; padding-top: 10px; border-top: 1px dashed rgba(22, 101, 52, 0.2); display: flex; gap: 15px; flex-wrap: wrap; font-weight: 700; }
        .landlord-contact a { color: #166534; text-decoration: underline; }

        .card-actions { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 20px; border-top: 1px solid #f1f5f9; padding-top: 18px; flex-wrap: wrap; }
        .btn-view-room { background: #4f46e5; color: white; padding: 10px 18px; border-radius: 9px; text-decoration: none; font-weight: 700; font-size: 14px; transition: background 0.2s; }
        .btn-view-room:hover { background: #4338ca; }

        .btn-cancel { background: white; color: #ef4444; border: 1px solid #fca5a5; padding: 9px 16px; border-radius: 9px; font-family: inherit; font-weight: 700; font-size: 14px; cursor: pointer; transition: all 0.2s; }
        .btn-cancel:hover { background: #fef2f2; border-color: #ef4444; }

        .alert-banner { padding: 14px 18px; border-radius: 12px; margin-bottom: 24px; font-weight: 600; }
        .alert-banner.success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-banner.error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        .empty-box { background: white; border: 1px solid #e2e8f0; border-radius: 18px; padding: 60px 30px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .empty-icon { font-size: 48px; margin-bottom: 12px; }
        .empty-box h2 { font-size: 22px; font-weight: 800; color: #0f172a; margin-bottom: 8px; }
        .empty-box p { color: #64748b; margin-bottom: 22px; max-width: 450px; margin-left: auto; margin-right: auto; }

        .btn-primary { background: #4f46e5; color: white; padding: 12px 24px; border-radius: 10px; text-decoration: none; font-weight: 800; display: inline-block; }
        .btn-primary:hover { background: #4338ca; }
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
            <a href="update.php">Manage Rooms</a>
            <a href="mybookings.php" class="active">My Bookings</a>
            <?php if (isset($_SESSION['user_type']) && strtolower(trim($_SESSION['user_type'])) === 'admin'): ?>
                <a href="admin.php" style="color: #4f46e5; font-weight: 800;">Admin Panel</a>
            <?php endif; ?>
            <span class="user-greeting">Hi, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
            <a href="logout.php" class="nav-btn-outline">Logout</a>
        </nav>
    </div>
</header>

<div class="container">

    <?php if (!empty($message)): ?>
        <div class="alert-banner <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="page-header">
        <div>
            <h1>My Room Bookings</h1>
            <p>Track the approval status of your submitted room booking requests.</p>
        </div>
        <a href="room.php" class="btn-primary">+ Book Another Room</a>
    </div>

    <!-- Filter Tabs -->
    <div class="filter-tabs">
        <a href="mybookings.php?filter=all" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">
            All Requests <span class="count-badge"><?php echo $counts['all']; ?></span>
        </a>
        <a href="mybookings.php?filter=pending" class="filter-tab <?php echo $filter === 'pending' ? 'active' : ''; ?>">
            ⏳ Pending <span class="count-badge"><?php echo $counts['pending']; ?></span>
        </a>
        <a href="mybookings.php?filter=approved" class="filter-tab <?php echo $filter === 'approved' ? 'active' : ''; ?>">
            ✓ Approved <span class="count-badge"><?php echo $counts['approved']; ?></span>
        </a>
        <a href="mybookings.php?filter=rejected" class="filter-tab <?php echo $filter === 'rejected' ? 'active' : ''; ?>">
            ✕ Rejected <span class="count-badge"><?php echo $counts['rejected']; ?></span>
        </a>
    </div>

    <?php 
    $filteredBookings = array_filter($bookings, function($b) use ($filter) {
        if ($filter === 'all') return true;
        return strtolower(trim($b['Status'])) === $filter;
    });
    ?>

    <?php if (!empty($filteredBookings)): ?>
        <?php foreach ($filteredBookings as $b): ?>
            <?php 
                $st = strtolower(trim($b['Status']));
                $imgUrl = !empty($b['Imageurl']) ? htmlspecialchars($b['Imageurl']) : 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80';
            ?>
            <div class="booking-card">
                <div class="booking-header">
                    <div class="room-meta">
                        <img src="<?php echo $imgUrl; ?>" alt="Room Image" class="room-thumb">
                        <div>
                            <h2 class="room-title"><?php echo htmlspecialchars($b['Title'] ?? 'Room Listing'); ?></h2>
                            <p class="location">📍 <?php echo htmlspecialchars(($b['Localarea'] ?? '') . ', ' . ($b['District'] ?? '')); ?></p>
                        </div>
                    </div>

                    <div>
                        <?php if ($st === 'approved'): ?>
                            <span class="status-badge status-approved">✓ Approved</span>
                        <?php elseif ($st === 'rejected'): ?>
                            <span class="status-badge status-rejected">✕ Rejected</span>
                        <?php else: ?>
                            <span class="status-badge status-pending">⏳ Pending Review</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="booking-details">
                    <div class="detail-item">
                        <span class="detail-label">Monthly Rent</span>
                        <span class="detail-value rent">Rs. <?php echo number_format($b['Rent'] ?? 0); ?>/mo</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Room Type</span>
                        <span class="detail-value"><?php echo htmlspecialchars($b['RoomType'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Requested Move-in</span>
                        <span class="detail-value"><?php echo htmlspecialchars($b['MoveInDate']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Stay Duration</span>
                        <span class="detail-value"><?php echo htmlspecialchars($b['Duration'] ?: 'Flexible'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Application Date</span>
                        <span class="detail-value"><?php echo date('M d, Y', strtotime($b['BookingDate'])); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Booking Reference</span>
                        <span class="detail-value">#BK-<?php echo $b['BookingID']; ?></span>
                    </div>
                </div>

                <!-- Status Feedback Box -->
                <?php if ($st === 'approved'): ?>
                    <div class="status-box approved">
                        <strong>🎉 Great news! Your room booking has been APPROVED by Admin.</strong>
                        <p style="margin-top: 4px;">You can now directly contact the landlord to finalize your move-in and agreement details.</p>
                        <div class="landlord-contact">
                            <span>Owner: <?php echo htmlspecialchars($b['LandlordName'] ?? 'Landlord'); ?></span>
                            <?php if (!empty($b['LandlordPhone'])): ?>
                                <span>📞 Phone: <a href="tel:<?php echo htmlspecialchars($b['LandlordPhone']); ?>"><?php echo htmlspecialchars($b['LandlordPhone']); ?></a></span>
                            <?php endif; ?>
                            <?php if (!empty($b['LandlordEmail'])): ?>
                                <span>✉️ Email: <a href="mailto:<?php echo htmlspecialchars($b['LandlordEmail']); ?>"><?php echo htmlspecialchars($b['LandlordEmail']); ?></a></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($st === 'rejected'): ?>
                    <div class="status-box rejected">
                        <strong>❌ Booking Request Rejected</strong>
                        <p style="margin-top: 4px;">Unfortunately, your booking request for this room was not approved at this time. Feel free to explore other available room listings.</p>
                    </div>
                <?php else: ?>
                    <div class="status-box pending">
                        <strong>⏳ Pending Admin Approval</strong>
                        <p style="margin-top: 4px;">Your booking application has been received and is currently under review by the Admin. You will be notified once a decision is made.</p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($b['Message'])): ?>
                    <div style="margin-top: 14px; font-size: 13px; color: #64748b; background: #f8fafc; padding: 10px 14px; border-radius: 8px;">
                        <strong>Your Message:</strong> "<?php echo htmlspecialchars($b['Message']); ?>"
                    </div>
                <?php endif; ?>

                <div class="card-actions">
                    <a href="view.php?room_id=<?php echo $b['RoomID']; ?>" class="btn-view-room">View Room Details →</a>

                    <?php if ($st === 'pending'): ?>
                        <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this booking request?');" style="margin: 0;">
                            <input type="hidden" name="cancel_booking_id" value="<?php echo $b['BookingID']; ?>">
                            <button type="submit" class="btn-cancel">Cancel Request</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-box">
            <div class="empty-icon">🛋️</div>
            <h2>No <?php echo $filter !== 'all' ? ucfirst($filter) : ''; ?> Bookings Found</h2>
            <p>You haven't made any booking requests under this category yet. Explore our verified listings and find your next home!</p>
            <a href="room.php" class="btn-primary">Browse Available Rooms</a>
        </div>
    <?php endif; ?>

</div>

</body>
</html>