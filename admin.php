<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'conn.php';
include 'authGuard.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$currentUserId = (int)$_SESSION['user_id'];

// Check user role from DB
$roleSql = "SELECT User_ID, Full_Name, Email, User_Type FROM users WHERE User_ID = ?";
$roleStmt = mysqli_prepare($conn, $roleSql);
mysqli_stmt_bind_param($roleStmt, "i", $currentUserId);
mysqli_stmt_execute($roleStmt);
$roleResult = mysqli_stmt_get_result($roleStmt);
$currentUser = mysqli_fetch_assoc($roleResult);

$isAdmin = false;
if ($currentUser && strtolower(trim($currentUser['User_Type'])) === 'admin') {
    $isAdmin = true;
}

// Allow auto-promoting current user to Admin if requested via query (for quick admin testing)
if (!$isAdmin && isset($_GET['grant_admin']) && $_GET['grant_admin'] === '1') {
    $grantSql = "UPDATE users SET User_Type = 'Admin' WHERE User_ID = ?";
    $grantStmt = mysqli_prepare($conn, $grantSql);
    mysqli_stmt_bind_param($grantStmt, "i", $currentUserId);
    mysqli_stmt_execute($grantStmt);
    $_SESSION['user_type'] = 'Admin';
    header("Location: admin.php?msg=admin_granted");
    exit();
}

if (!$isAdmin) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Access Denied | RoomMate Finder</title>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="style.css">
        <style>
            body { background: #f8fafc; font-family: 'Plus Jakarta Sans', sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
            .denied-card { background: white; border-radius: 20px; padding: 40px; text-align: center; max-width: 500px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); border: 1px solid #e2e8f0; }
            .icon { font-size: 56px; margin-bottom: 16px; }
            h2 { font-size: 26px; color: #0f172a; margin-bottom: 10px; font-weight: 800; }
            p { color: #64748b; font-size: 15px; margin-bottom: 24px; line-height: 1.6; }
            .btn-group { display: flex; flex-direction: column; gap: 10px; }
            .btn { display: inline-block; padding: 12px 20px; border-radius: 10px; font-weight: 700; text-decoration: none; text-align: center; }
            .btn-primary { background: #4f46e5; color: white; }
            .btn-secondary { background: #f1f5f9; color: #334155; }
            .grant-btn { background: #10b981; color: white; border: none; font-size: 14px; font-weight: 700; cursor: pointer; padding: 12px 20px; border-radius: 10px; width: 100%; }
        </style>
    </head>
    <body>
        <div class="denied-card">
            <div class="icon">🔒</div>
            <h2>Admin Access Required</h2>
            <p>You are logged in as <strong><?php echo htmlspecialchars($currentUser['Full_Name'] ?? $_SESSION['user_name']); ?></strong> (Role: <?php echo htmlspecialchars($currentUser['User_Type'] ?? 'User'); ?>). This area is restricted to administrators.</p>
            <div class="btn-group">
                <a href="admin.php?grant_admin=1" class="btn grant-btn">⚡ Make My Account Admin</a>
                <a href="index.php" class="btn btn-primary">Return to Homepage</a>
                <a href="logout.php" class="btn btn-secondary">Logout & Switch Account</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

$flashMessage = "";
$flashType = "";

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'admin_granted') {
        $flashMessage = "Your account has been granted Admin privileges!";
        $flashType = "success";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_booking_status'])) {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $newStatus = trim($_POST['status'] ?? '');

    if ($bookingId > 0 && in_array($newStatus, ['Approved', 'Rejected', 'Pending'])) {
        $stmt = mysqli_prepare($conn, "UPDATE bookings SET Status = ? WHERE BookingID = ?");
        mysqli_stmt_bind_param($stmt, "si", $newStatus, $bookingId);
        if (mysqli_stmt_execute($stmt)) {
            $flashMessage = "Booking #$bookingId status updated to '$newStatus'.";
            $flashType = "success";
        } else {
            $flashMessage = "Failed to update booking status.";
            $flashType = "error";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['toggle_room_availability'])) {
    $roomId = (int)$_POST['room_id'];
    $currentAvail = strtolower(trim($_POST['current_avail'] ?? 'yes'));
    $newAvail = ($currentAvail === 'yes') ? 'no' : 'yes';

    $stmt = mysqli_prepare($conn, "UPDATE roomdetails SET Available = ? WHERE RoomID = ?");
    mysqli_stmt_bind_param($stmt, "si", $newAvail, $roomId);
    if (mysqli_stmt_execute($stmt)) {
        $flashMessage = "Room #$roomId availability toggled to '$newAvail'.";
        $flashType = "success";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_room'])) {
    $roomId = (int)$_POST['room_id'];
    $stmt = mysqli_prepare($conn, "DELETE FROM roomdetails WHERE RoomID = ?");
    mysqli_stmt_bind_param($stmt, "i", $roomId);
    if (mysqli_stmt_execute($stmt)) {
        $flashMessage = "Room listing #$roomId deleted successfully.";
        $flashType = "success";
    }
}


if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_user_role'])) {
    $targetUserId = (int)$_POST['target_user_id'];
    $newRole = trim($_POST['user_type'] ?? 'Tenant');
    $stmt = mysqli_prepare($conn, "UPDATE users SET User_Type = ? WHERE User_ID = ?");
    mysqli_stmt_bind_param($stmt, "si", $newRole, $targetUserId);
    if (mysqli_stmt_execute($stmt)) {
        $flashMessage = "User #$targetUserId role updated to '$newRole'.";
        $flashType = "success";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['toggle_user_status'])) {
    $targetUserId = (int)$_POST['target_user_id'];
    $currentStatus = trim($_POST['current_status'] ?? 'Active');
    $newStatus = ($currentStatus === 'Active') ? 'Suspended' : 'Active';
    $stmt = mysqli_prepare($conn, "UPDATE users SET Account_Status = ? WHERE User_ID = ?");
    mysqli_stmt_bind_param($stmt, "si", $newStatus, $targetUserId);
    if (mysqli_stmt_execute($stmt)) {
        $flashMessage = "User #$targetUserId status changed to '$newStatus'.";
        $flashType = "success";
    }
}


$tab = $_GET['tab'] ?? 'bookings';
$bookingFilter = strtolower($_GET['booking_filter'] ?? 'all');


$stats = [
    'rooms' => 0,
    'users' => 0,
    'bookings' => 0,
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0
];

$resRooms = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM roomdetails");
if ($resRooms) { $stats['rooms'] = mysqli_fetch_assoc($resRooms)['cnt']; }

$resUsers = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM users");
if ($resUsers) { $stats['users'] = mysqli_fetch_assoc($resUsers)['cnt']; }

$resBkAll = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM bookings");
if ($resBkAll) { $stats['bookings'] = mysqli_fetch_assoc($resBkAll)['cnt']; }

$resBkP = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM bookings WHERE LOWER(TRIM(Status)) = 'pending'");
if ($resBkP) { $stats['pending'] = mysqli_fetch_assoc($resBkP)['cnt']; }

$resBkA = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM bookings WHERE LOWER(TRIM(Status)) = 'approved'");
if ($resBkA) { $stats['approved'] = mysqli_fetch_assoc($resBkA)['cnt']; }

$resBkR = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM bookings WHERE LOWER(TRIM(Status)) = 'rejected'");
if ($resBkR) { $stats['rejected'] = mysqli_fetch_assoc($resBkR)['cnt']; }


$bookingSql = "SELECT 
                    b.BookingID, b.RoomID, b.User_ID, b.FullName, b.Phone, b.MoveInDate, b.Duration, b.Message, b.BookingDate, b.Status,
                    r.Title AS RoomTitle, r.Rent, r.RoomType, r.District, r.Localarea,
                    u.Full_Name AS LandlordName, u.Phone AS LandlordPhone
                FROM bookings b
                LEFT JOIN roomdetails r ON b.RoomID = r.RoomID
                LEFT JOIN users u ON r.User_ID = u.User_ID
                ORDER BY b.BookingDate DESC";
$bookingRes = mysqli_query($conn, $bookingSql);
$allBookings = [];
if ($bookingRes) {
    while ($row = mysqli_fetch_assoc($bookingRes)) {
        $allBookings[] = $row;
    }
}


$roomSql = "SELECT r.*, u.Full_Name AS LandlordName, (SELECT Imageurl FROM image WHERE RoomID = r.RoomID LIMIT 1) AS Imageurl 
            FROM roomdetails r 
            LEFT JOIN users u ON r.User_ID = u.User_ID 
            ORDER BY r.RoomID DESC";
$roomRes = mysqli_query($conn, $roomSql);
$allRooms = [];
if ($roomRes) {
    while ($row = mysqli_fetch_assoc($roomRes)) {
        $allRooms[] = $row;
    }
}


$userSql = "SELECT User_ID, Full_Name, Email, User_Type, Registration_Date, Account_Status, Phone FROM users ORDER BY User_ID DESC";
$userRes = mysqli_query($conn, $userSql);
$allUsers = [];
if ($userRes) {
    while ($row = mysqli_fetch_assoc($userRes)) {
        $allUsers[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Control Panel | RoomMate Finder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f1f5f9; color: #0f172a; font-family: 'Plus Jakarta Sans', sans-serif; }

        .admin-header { background: #0f172a; color: white; padding: 18px 0; border-bottom: 3px solid #4f46e5; }
        .admin-nav { max-width: 1250px; margin: auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .admin-brand { display: flex; align-items: center; gap: 12px; }
        .admin-badge { background: #4f46e5; color: white; font-size: 11px; font-weight: 800; padding: 3px 8px; border-radius: 6px; text-transform: uppercase; letter-spacing: 1px; }
        .logo-text { font-family: 'Outfit', sans-serif; font-size: 22px; font-weight: 800; text-decoration: none; color: white; }

        .admin-menu { display: flex; gap: 20px; align-items: center; }
        .admin-menu a { color: #cbd5e1; text-decoration: none; font-weight: 600; font-size: 14px; transition: color 0.2s; }
        .admin-menu a:hover { color: white; }
        .btn-exit { background: rgba(255,255,255,0.1); padding: 8px 14px; border-radius: 8px; color: white !important; }

        .container { max-width: 1250px; margin: 35px auto; padding: 0 20px; }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
        .stat-title { font-size: 13px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-number { font-family: 'Outfit', sans-serif; font-size: 30px; font-weight: 800; color: #0f172a; margin-top: 6px; }
        .stat-card.pending .stat-number { color: #d97706; }
        .stat-card.approved .stat-number { color: #16a34a; }
        .stat-card.rejected .stat-number { color: #dc2626; }

        .main-tabs { display: flex; gap: 12px; margin-bottom: 25px; border-bottom: 2px solid #e2e8f0; padding-bottom: 2px; }
        .tab-item { font-size: 16px; font-weight: 800; padding: 12px 20px; text-decoration: none; color: #64748b; border-bottom: 3px solid transparent; margin-bottom: -2px; transition: all 0.2s; }
        .tab-item:hover { color: #4f46e5; }
        .tab-item.active { color: #4f46e5; border-bottom-color: #4f46e5; }

    
        .alert { padding: 14px 18px; border-radius: 12px; margin-bottom: 24px; font-weight: 600; display: flex; align-items: center; justify-content: space-between; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

  
        .booking-card { background: white; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .card-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 16px; margin-bottom: 16px; flex-wrap: wrap; }
        .room-title-text { font-size: 19px; font-weight: 800; color: #0f172a; }
        .room-sub-location { color: #64748b; font-size: 14px; margin-top: 2px; }

        .badge-status { padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-approved { background: #dcfce7; color: #166534; }
        .badge-rejected { background: #fee2e2; color: #991b1b; }

        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 16px; }
        .info-box { background: #f8fafc; padding: 10px 14px; border-radius: 10px; }
        .info-lbl { display: block; font-size: 11px; color: #64748b; font-weight: 600; text-transform: uppercase; margin-bottom: 3px; }
        .info-val { font-size: 14px; font-weight: 700; color: #1e293b; }

        .action-buttons { display: flex; gap: 10px; margin-top: 16px; border-top: 1px solid #f1f5f9; padding-top: 16px; flex-wrap: wrap; }
        .btn-approve { background: #16a34a; color: white; border: none; padding: 10px 18px; border-radius: 9px; font-weight: 800; font-family: inherit; cursor: pointer; transition: background 0.2s; }
        .btn-approve:hover { background: #15803d; }

        .btn-reject { background: #dc2626; color: white; border: none; padding: 10px 18px; border-radius: 9px; font-weight: 800; font-family: inherit; cursor: pointer; transition: background 0.2s; }
        .btn-reject:hover { background: #b91c1c; }

        .btn-reset { background: #64748b; color: white; border: none; padding: 10px 18px; border-radius: 9px; font-weight: 800; font-family: inherit; cursor: pointer; }

    
        .data-table-wrapper { background: white; border-radius: 16px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .data-table { width: 100%; border-collapse: collapse; text-align: left; }
        .data-table th { background: #f8fafc; padding: 14px 18px; font-size: 12px; font-weight: 800; text-transform: uppercase; color: #475569; border-bottom: 1px solid #e2e8f0; }
        .data-table td { padding: 14px 18px; border-bottom: 1px solid #f1f5f9; font-size: 14px; vertical-align: middle; }
        .data-table tr:last-child td { border-bottom: none; }

        .tbl-btn { padding: 6px 12px; border-radius: 7px; font-size: 12px; font-weight: 700; border: none; cursor: pointer; text-decoration: none; display: inline-block; }
        .tbl-btn-edit { background: #4f46e5; color: white; }
        .tbl-btn-toggle { background: #0284c7; color: white; }
        .tbl-btn-del { background: #ef4444; color: white; }

        .sub-filters { display: flex; gap: 8px; margin-bottom: 20px; }
        .sub-pill { padding: 7px 14px; border-radius: 20px; font-size: 13px; font-weight: 700; text-decoration: none; background: #e2e8f0; color: #475569; }
        .sub-pill.active { background: #4f46e5; color: white; }
    </style>
</head>
<body>

<header class="admin-header">
    <div class="admin-nav">
        <div class="admin-brand">
            <a href="admin.php" class="logo-text">RoomMate Finder</a>
            <span class="admin-badge">Admin Dashboard</span>
        </div>
        <nav class="admin-menu">
            <a href="index.php" target="_blank">🌐 View Main Site</a>
            <a href="mybookings.php">My Bookings</a>
            <a href="logout.php" class="btn-exit">Logout (<?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?>)</a>
        </nav>
    </div>
</header>

<div class="container">

    <?php if (!empty($flashMessage)): ?>
        <div class="alert alert-<?php echo $flashType; ?>">
            <span><?php echo htmlspecialchars($flashMessage); ?></span>
            <button onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:bold;">✕</button>
        </div>
    <?php endif; ?>


    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-title">Total Rooms</div>
            <div class="stat-number"><?php echo $stats['rooms']; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Total Bookings</div>
            <div class="stat-number"><?php echo $stats['bookings']; ?></div>
        </div>
        <div class="stat-card pending">
            <div class="stat-title">Pending Approvals</div>
            <div class="stat-number"><?php echo $stats['pending']; ?></div>
        </div>
        <div class="stat-card approved">
            <div class="stat-title">Approved Bookings</div>
            <div class="stat-number"><?php echo $stats['approved']; ?></div>
        </div>
        <div class="stat-card rejected">
            <div class="stat-title">Rejected Bookings</div>
            <div class="stat-number"><?php echo $stats['rejected']; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-title">Registered Users</div>
            <div class="stat-number"><?php echo $stats['users']; ?></div>
        </div>
    </div>

 
    <div class="main-tabs">
        <a href="admin.php?tab=bookings" class="tab-item <?php echo $tab === 'bookings' ? 'active' : ''; ?>">
            📑 Booking Approvals (<?php echo $stats['pending']; ?> Pending)
        </a>
        <a href="admin.php?tab=rooms" class="tab-item <?php echo $tab === 'rooms' ? 'active' : ''; ?>">
            🏠 Room Listings (<?php echo $stats['rooms']; ?>)
        </a>
        <a href="admin.php?tab=users" class="tab-item <?php echo $tab === 'users' ? 'active' : ''; ?>">
            👥 User Accounts (<?php echo $stats['users']; ?>)
        </a>
    </div>

    <?php if ($tab === 'bookings'): ?>
        
        <div class="sub-filters">
            <a href="admin.php?tab=bookings&booking_filter=all" class="sub-pill <?php echo $bookingFilter === 'all' ? 'active' : ''; ?>">All (<?php echo $stats['bookings']; ?>)</a>
            <a href="admin.php?tab=bookings&booking_filter=pending" class="sub-pill <?php echo $bookingFilter === 'pending' ? 'active' : ''; ?>">⏳ Pending (<?php echo $stats['pending']; ?>)</a>
            <a href="admin.php?tab=bookings&booking_filter=approved" class="sub-pill <?php echo $bookingFilter === 'approved' ? 'active' : ''; ?>">✓ Approved (<?php echo $stats['approved']; ?>)</a>
            <a href="admin.php?tab=bookings&booking_filter=rejected" class="sub-pill <?php echo $bookingFilter === 'rejected' ? 'active' : ''; ?>">✕ Rejected (<?php echo $stats['rejected']; ?>)</a>
        </div>

        <?php 
        $filteredList = array_filter($allBookings, function($b) use ($bookingFilter) {
            if ($bookingFilter === 'all') return true;
            return strtolower(trim($b['Status'])) === $bookingFilter;
        });
        ?>

        <?php if (!empty($filteredList)): ?>
            <?php foreach ($filteredList as $b): ?>
                <?php 
                    $st = strtolower(trim($b['Status']));
                    $badgeClass = 'badge-pending';
                    if ($st === 'approved') $badgeClass = 'badge-approved';
                    elseif ($st === 'rejected') $badgeClass = 'badge-rejected';
                ?>
                <div class="booking-card">
                    <div class="card-top">
                        <div>
                            <div class="room-title-text"><?php echo htmlspecialchars($b['RoomTitle'] ?? 'Room #' . $b['RoomID']); ?></div>
                            <div class="room-sub-location">📍 <?php echo htmlspecialchars(($b['Localarea'] ?? '') . ', ' . ($b['District'] ?? '')); ?> — Rs. <?php echo number_format($b['Rent'] ?? 0); ?>/mo</div>
                        </div>
                        <span class="badge-status <?php echo $badgeClass; ?>"><?php echo htmlspecialchars(ucfirst($st)); ?></span>
                    </div>

                    <div class="info-grid">
                        <div class="info-box">
                            <span class="info-lbl">Applicant Name</span>
                            <span class="info-val"><?php echo htmlspecialchars($b['FullName']); ?></span>
                        </div>
                        <div class="info-box">
                            <span class="info-lbl">Applicant Phone</span>
                            <span class="info-val"><?php echo htmlspecialchars($b['Phone']); ?></span>
                        </div>
                        <div class="info-box">
                            <span class="info-lbl">Move-in Date</span>
                            <span class="info-val"><?php echo htmlspecialchars($b['MoveInDate']); ?></span>
                        </div>
                        <div class="info-box">
                            <span class="info-lbl">Duration</span>
                            <span class="info-val"><?php echo htmlspecialchars($b['Duration'] ?: 'Not specified'); ?></span>
                        </div>
                        <div class="info-box">
                            <span class="info-lbl">Landlord</span>
                            <span class="info-val"><?php echo htmlspecialchars($b['LandlordName'] ?? 'Owner'); ?> (<?php echo htmlspecialchars($b['LandlordPhone'] ?? 'N/A'); ?>)</span>
                        </div>
                        <div class="info-box">
                            <span class="info-lbl">Booking Reference</span>
                            <span class="info-val">#BK-<?php echo $b['BookingID']; ?></span>
                        </div>
                    </div>

                    <?php if (!empty($b['Message'])): ?>
                        <div style="background: #f8fafc; padding: 12px; border-radius: 8px; font-size: 13px; color: #475569; margin-bottom: 15px;">
                            <strong>Applicant Message:</strong> "<?php echo htmlspecialchars($b['Message']); ?>"
                        </div>
                    <?php endif; ?>

        
                    <div class="action-buttons">
                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="update_booking_status" value="1">
                            <input type="hidden" name="booking_id" value="<?php echo $b['BookingID']; ?>">
                            <input type="hidden" name="status" value="Approved">
                            <button type="submit" class="btn-approve" <?php echo $st === 'approved' ? 'disabled style="opacity:0.5;"' : ''; ?>>
                                ✓ Approve Booking
                            </button>
                        </form>

                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="update_booking_status" value="1">
                            <input type="hidden" name="booking_id" value="<?php echo $b['BookingID']; ?>">
                            <input type="hidden" name="status" value="Rejected">
                            <button type="submit" class="btn-reject" <?php echo $st === 'rejected' ? 'disabled style="opacity:0.5;"' : ''; ?>>
                                ✕ Reject Booking
                            </button>
                        </form>

                        <?php if ($st !== 'pending'): ?>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="update_booking_status" value="1">
                                <input type="hidden" name="booking_id" value="<?php echo $b['BookingID']; ?>">
                                <input type="hidden" name="status" value="Pending">
                                <button type="submit" class="btn-reset">
                                    ⏳ Reset to Pending
                                </button>
                            </form>
                        <?php endif; ?>

                        <a href="view.php?room_id=<?php echo $b['RoomID']; ?>" target="_blank" style="margin-left: auto; align-self: center; font-size: 13px; font-weight: 700; color: #4f46e5; text-decoration: none;">View Room →</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="background: white; padding: 50px; text-align: center; border-radius: 16px; color: #64748b;">
                <h3>No Booking Requests Found</h3>
                <p>There are no booking applications matching this filter.</p>
            </div>
        <?php endif; ?>


    <?php elseif ($tab === 'rooms'): ?>

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Room Title</th>
                        <th>Location</th>
                        <th>Rent</th>
                        <th>Room Type</th>
                        <th>Status</th>
                        <th>Landlord</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allRooms as $rm): ?>
                        <?php $avail = strtolower(trim($rm['Available'])) === 'yes'; ?>
                        <tr>
                            <td>#<?php echo $rm['RoomID']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($rm['Title']); ?></strong>
                            </td>
                            <td><?php echo htmlspecialchars($rm['Localarea'] . ', ' . $rm['District']); ?></td>
                            <td><strong style="color:#4f46e5;">Rs. <?php echo number_format($rm['Rent']); ?></strong></td>
                            <td><?php echo htmlspecialchars($rm['RoomType']); ?></td>
                            <td>
                                <span class="badge-status <?php echo $avail ? 'badge-approved' : 'badge-rejected'; ?>">
                                    <?php echo $avail ? 'Available' : 'Occupied'; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($rm['LandlordName'] ?? 'Owner'); ?></td>
                            <td>
                                <div style="display:flex; gap:6px;">
                                    <a href="view.php?room_id=<?php echo $rm['RoomID']; ?>" target="_blank" class="tbl-btn tbl-btn-edit">View</a>
                                    <a href="update.php?id=<?php echo $rm['RoomID']; ?>" class="tbl-btn tbl-btn-edit">Edit</a>
                                    
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="toggle_room_availability" value="1">
                                        <input type="hidden" name="room_id" value="<?php echo $rm['RoomID']; ?>">
                                        <input type="hidden" name="current_avail" value="<?php echo $rm['Available']; ?>">
                                        <button type="submit" class="tbl-btn tbl-btn-toggle">
                                            <?php echo $avail ? 'Mark Occupied' : 'Mark Available'; ?>
                                        </button>
                                    </form>

                                    <form method="POST" onsubmit="return confirm('Delete this room listing permanently?');" style="display:inline;">
                                        <input type="hidden" name="delete_room" value="1">
                                        <input type="hidden" name="room_id" value="<?php echo $rm['RoomID']; ?>">
                                        <button type="submit" class="tbl-btn tbl-btn-del">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>


    <?php elseif ($tab === 'users'): ?>

        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role / Type</th>
                        <th>Status</th>
                        <th>Registration Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allUsers as $u): ?>
                        <tr>
                            <td>#<?php echo $u['User_ID']; ?></td>
                            <td><strong><?php echo htmlspecialchars($u['Full_Name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($u['Email']); ?></td>
                            <td><?php echo htmlspecialchars($u['Phone'] ?? 'N/A'); ?></td>
                            <td>
                                <form method="POST" style="margin:0; display:inline-block;">
                                    <input type="hidden" name="update_user_role" value="1">
                                    <input type="hidden" name="target_user_id" value="<?php echo $u['User_ID']; ?>">
                                    <select name="user_type" onchange="this.form.submit()" style="padding:4px 8px; border-radius:6px; font-weight:700; border:1px solid #cbd5e1;">
                                        <option value="Tenant" <?php echo strtolower($u['User_Type']) === 'tenant' ? 'selected' : ''; ?>>Tenant</option>
                                        <option value="Room Owner" <?php echo strtolower($u['User_Type']) === 'room owner' ? 'selected' : ''; ?>>Room Owner</option>
                                        <option value="Admin" <?php echo strtolower($u['User_Type']) === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                </form>
                            </td>
                            <td>
                                <span class="badge-status <?php echo (strtolower($u['Account_Status']) === 'active') ? 'badge-approved' : 'badge-rejected'; ?>">
                                    <?php echo htmlspecialchars($u['Account_Status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($u['Registration_Date'])); ?></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="toggle_user_status" value="1">
                                    <input type="hidden" name="target_user_id" value="<?php echo $u['User_ID']; ?>">
                                    <input type="hidden" name="current_status" value="<?php echo $u['Account_Status']; ?>">
                                    <button type="submit" class="tbl-btn <?php echo (strtolower($u['Account_Status']) === 'active') ? 'tbl-btn-del' : 'tbl-btn-toggle'; ?>">
                                        <?php echo (strtolower($u['Account_Status']) === 'active') ? 'Suspend Account' : 'Activate Account'; ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
