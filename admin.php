<?php
include 'conn.php';
include 'authGuard.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$currentUserId = (int)$_SESSION['user_id'];
$roleStmt = mysqli_prepare($conn, "SELECT User_ID, Full_Name, Email, User_Type FROM users WHERE User_ID = ?");
mysqli_stmt_bind_param($roleStmt, "i", $currentUserId);
mysqli_stmt_execute($roleStmt);
$roleResult = mysqli_stmt_get_result($roleStmt);
$currentUser = $roleResult ? mysqli_fetch_assoc($roleResult) : null;
mysqli_stmt_close($roleStmt);

$isAdmin = ($currentUser && strtolower(trim($currentUser['User_Type'])) === 'admin');

if (!$isAdmin) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Access Denied | RoomFinder</title>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600;700&family=Fraunces:wght@500;600&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="style.css?v=<?php echo @filemtime('style.css'); ?>">
        <style>
            body { align-items: center; justify-content: center; padding: 24px; background: var(--olive-900); }
            .denied-card {
                background: var(--surface);
                border-radius: var(--radius-lg);
                border-top: 4px solid var(--amber);
                padding: 42px;
                text-align: center;
                max-width: 440px;
                width: 100%;
                box-shadow: var(--shadow-float);
            }
            .denied-card h2 { font-size: 28px; margin-bottom: 10px; }
            .denied-card p { color: var(--ink-muted); font-size: 14.5px; margin-bottom: 24px; }
            .btn-stack { display: flex; flex-direction: column; gap: 10px; }
            .denied-home-link, .denied-logout-link {
                display: inline-flex; align-items: center; justify-content: center;
                height: 44px; padding: 0 20px; border-radius: var(--radius-sm);
                font-weight: 700; font-size: 14px; text-decoration: none;
            }
            .denied-home-link { background: var(--olive); color: #ffffff; }
            .denied-logout-link { background: var(--surface); color: var(--ink); border: 1.5px solid var(--rule); }
        </style>
    </head>
    <body>
        <div class="denied-card">
            <h2>Admin Access Required</h2>
            <p>Signed in as <strong><?php echo htmlspecialchars($currentUser['Full_Name'] ?? 'User'); ?></strong> (<?php echo htmlspecialchars($currentUser['User_Type'] ?? 'User'); ?>). This console is restricted to administrators.</p>
            <div class="btn-stack">
                <a href="index.php" class="denied-home-link">Return to Homepage</a>
                <a href="logout.php" class="denied-logout-link">Logout &amp; Switch Account</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

$flashMessage = "";
$flashType = "";

// Admin can only manage user accounts (role & status)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_user_role'])) {
    $targetUserId = (int)$_POST['target_user_id'];
    $newRole = strtolower(trim($_POST['user_type'] ?? 'user')) === 'admin' ? 'Admin' : 'User';
    $stmt = mysqli_prepare($conn, "UPDATE users SET User_Type = ? WHERE User_ID = ?");
    mysqli_stmt_bind_param($stmt, "si", $newRole, $targetUserId);
    if (mysqli_stmt_execute($stmt)) {
        if ($targetUserId === $currentUserId) $_SESSION['user_type'] = $newRole;
        $flashMessage = "User #$targetUserId role updated to $newRole.";
        $flashType = "success";
    }
    mysqli_stmt_close($stmt);
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['toggle_user_status'])) {
    $targetUserId = (int)$_POST['target_user_id'];
    $newStatus = trim($_POST['current_status'] ?? 'Active') === 'Active' ? 'Suspended' : 'Active';
    $stmt = mysqli_prepare($conn, "UPDATE users SET Account_Status = ? WHERE User_ID = ?");
    mysqli_stmt_bind_param($stmt, "si", $newStatus, $targetUserId);
    if (mysqli_stmt_execute($stmt)) {
        $flashMessage = "User #$targetUserId status changed to $newStatus.";
        $flashType = "success";
    }
    mysqli_stmt_close($stmt);
}

// Admin can review and remove suspicious listings
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['remove_suspicious_room'])) {
    $removeRoomId = (int)($_POST['room_id'] ?? 0);
    if ($removeRoomId > 0) {
        $infoStmt = mysqli_prepare($conn, "SELECT User_ID, Title FROM roomdetails WHERE RoomID = ?");
        mysqli_stmt_bind_param($infoStmt, "i", $removeRoomId);
        mysqli_stmt_execute($infoStmt);
        $infoRes = mysqli_stmt_get_result($infoStmt);
        $rmInfo = $infoRes ? mysqli_fetch_assoc($infoRes) : null;
        mysqli_stmt_close($infoStmt);

        if ($rmInfo) {
            mysqli_begin_transaction($conn);
            try {
                foreach ([
                    "DELETE FROM image WHERE RoomID = ?",
                    "DELETE FROM notifications WHERE RoomID = ?",
                    "DELETE FROM bookings WHERE RoomID = ?",
                    "DELETE FROM roomdetails WHERE RoomID = ?"
                ] as $q) {
                    $delStmt = mysqli_prepare($conn, $q);
                    mysqli_stmt_bind_param($delStmt, "i", $removeRoomId);
                    mysqli_stmt_execute($delStmt);
                    mysqli_stmt_close($delStmt);
                }

                $ownerId = (int)($rmInfo['User_ID'] ?? 0);
                $rmTitle = $rmInfo['Title'] ?? ('Listing #' . $removeRoomId);
                if ($ownerId > 0) {
                    createNotification(
                        $conn,
                        $ownerId,
                        'Listing Removed by Admin',
                        "Your listing \"$rmTitle\" was removed after administrative review.",
                        'info'
                    );
                }

                mysqli_commit($conn);
                $flashMessage = "Suspicious listing #$removeRoomId (\"$rmTitle\") has been removed.";
                $flashType = "success";
            } catch (Throwable $e) {
                mysqli_rollback($conn);
                $flashMessage = "Failed to remove listing #$removeRoomId.";
                $flashType = "error";
            }
        } else {
            $flashMessage = "Listing #$removeRoomId not found.";
            $flashType = "error";
        }
    }
}

$tab = $_GET['tab'] ?? 'users';
if (!in_array($tab, ['users', 'rooms', 'bookings'], true)) $tab = 'users';
$bookingFilter = strtolower($_GET['booking_filter'] ?? 'all');

$stats = ['rooms' => 0, 'available_rooms' => 0, 'users' => 0, 'bookings' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
if ($r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM roomdetails")) $stats['rooms'] = (int)mysqli_fetch_assoc($r)['cnt'];
if ($r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM roomdetails r WHERE LOWER(TRIM(r.Available)) = 'yes' AND NOT EXISTS (SELECT 1 FROM bookings b WHERE b.RoomID = r.RoomID AND LOWER(TRIM(b.Status)) = 'approved')")) $stats['available_rooms'] = (int)mysqli_fetch_assoc($r)['cnt'];
if ($r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM users")) $stats['users'] = (int)mysqli_fetch_assoc($r)['cnt'];
if ($r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM bookings")) $stats['bookings'] = (int)mysqli_fetch_assoc($r)['cnt'];
if ($r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM bookings WHERE LOWER(TRIM(Status)) = 'pending'")) $stats['pending'] = (int)mysqli_fetch_assoc($r)['cnt'];
if ($r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM bookings WHERE LOWER(TRIM(Status)) = 'approved'")) $stats['approved'] = (int)mysqli_fetch_assoc($r)['cnt'];
if ($r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM bookings WHERE LOWER(TRIM(Status)) = 'rejected'")) $stats['rejected'] = (int)mysqli_fetch_assoc($r)['cnt'];

$allBookings = [];
if ($res = mysqli_query($conn, "SELECT b.*, r.Title AS RoomTitle, r.Rent, r.District, r.Localarea, u.Full_Name AS OwnerName FROM bookings b LEFT JOIN roomdetails r ON b.RoomID = r.RoomID LEFT JOIN users u ON r.User_ID = u.User_ID ORDER BY b.BookingDate DESC")) {
    while ($row = mysqli_fetch_assoc($res)) $allBookings[] = $row;
}

$availableRooms = [];
if ($res = mysqli_query($conn, "SELECT r.*, u.Full_Name AS OwnerName FROM roomdetails r LEFT JOIN users u ON r.User_ID = u.User_ID WHERE LOWER(TRIM(r.Available)) = 'yes' AND NOT EXISTS (SELECT 1 FROM bookings b WHERE b.RoomID = r.RoomID AND LOWER(TRIM(b.Status)) = 'approved') ORDER BY r.RoomID DESC")) {
    while ($row = mysqli_fetch_assoc($res)) $availableRooms[] = $row;
}

$allUsers = [];
if ($res = mysqli_query($conn, "SELECT User_ID, Full_Name, Email, User_Type, Registration_Date, Account_Status, Phone FROM users ORDER BY User_ID DESC")) {
    while ($row = mysqli_fetch_assoc($res)) $allUsers[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel | RoomFinder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&family=Fraunces:ital,opsz,wght@0,9..144,400..700;1,9..144,400..600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=<?php echo @filemtime('style.css'); ?>">

    <style>
        body { background: var(--canvas); display: block; }

        .console-layout {
            display: grid;
            grid-template-columns: 260px 1fr;
            min-height: 100vh;
        }

        .sidebar {
            background: var(--olive-900);
            color: #f6f4ec;
            padding: 28px 20px;
            display: flex;
            flex-direction: column;
            border-right: 1px solid rgba(237, 218, 94, 0.14);
            position: sticky;
            top: 0;
            height: 100vh;
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            margin-bottom: 30px;
        }

        .sidebar-brand .logo-room { color: #ffffff; }
        .sidebar-brand .logo-finder { color: var(--sun); }

        .side-label {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: rgba(237, 218, 94, 0.55);
            padding: 0 12px;
            margin-bottom: 8px;
        }

        .side-nav {
            display: flex;
            flex-direction: column;
            gap: 4px;
            margin-bottom: 28px;
        }

        .side-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 11px 13px;
            border-radius: var(--radius-sm);
            text-decoration: none;
            color: rgba(246, 244, 236, 0.74);
            font-size: 14px;
            font-weight: 600;
            transition: background-color 0.18s ease, color 0.18s ease;
        }

        .side-link:hover {
            background: rgba(237, 218, 94, 0.1);
            color: #ffffff;
        }

        .side-link.active {
            background: var(--olive);
            color: var(--sun);
        }

        .side-count {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
        }

        .side-link.active .side-count {
            background: var(--amber);
            color: var(--olive-900);
        }

        .sidebar-footer {
            margin-top: auto;
            padding-top: 18px;
            border-top: 1px solid rgba(237, 218, 94, 0.16);
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .console-main {
            padding: 36px 40px 64px;
            min-width: 0;
        }

        .workspace-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            flex-wrap: wrap;
            padding-bottom: 22px;
            border-bottom: 1px solid var(--rule);
            margin-bottom: 26px;
        }

        .workspace-head h1 {
            font-size: clamp(28px, 3vw, 36px);
            font-weight: 500;
            margin-top: 6px;
        }

        .workspace-note {
            font-size: 13.5px;
            color: var(--ink-muted);
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 14px;
            margin-bottom: 28px;
        }

        .kpi-card {
            background: var(--surface);
            border: 1px solid var(--rule);
            border-top: 3px solid var(--olive);
            border-radius: var(--radius-md);
            padding: 18px;
        }

        .kpi-card.amber { border-top-color: var(--amber); }
        .kpi-card.leaf { border-top-color: var(--leaf); }
        .kpi-card.danger { border-top-color: var(--danger); }

        .kpi-lbl {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--ink-muted);
        }

        .kpi-val {
            font-family: var(--font-display);
            font-size: 32px;
            font-weight: 600;
            color: var(--ink);
            margin-top: 4px;
        }

        .sub-filters { display: flex; gap: 8px; margin-bottom: 20px; flex-wrap: wrap; }

        .sub-pill {
            padding: 7px 14px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            background: var(--surface);
            border: 1px solid var(--rule);
            color: var(--ink-soft);
        }

        .sub-pill.active { background: var(--olive); border-color: var(--olive); color: var(--sun); }

        .booking-card {
            background: var(--surface);
            border: 1px solid var(--rule);
            border-radius: var(--radius-md);
            padding: 22px;
            margin-bottom: 16px;
        }

        .card-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            padding-bottom: 14px;
            margin-bottom: 14px;
            border-bottom: 1px solid var(--rule-soft);
            flex-wrap: wrap;
        }

        .card-top h3 { font-size: 20px; }
        .card-sub { font-size: 13px; color: var(--ink-muted); }

        .badge-status {
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .badge-pending { background: var(--warning-bg); color: var(--warning); border: 1px solid var(--warning-border); }
        .badge-approved { background: var(--success-bg); color: var(--success); border: 1px solid var(--success-border); }
        .badge-rejected { background: var(--danger-bg); color: var(--danger); border: 1px solid var(--danger-border); }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 10px;
        }

        .info-box {
            background: var(--surface-warm);
            border: 1px solid var(--rule-soft);
            padding: 10px 12px;
            border-radius: var(--radius-xs);
        }

        .info-lbl { display: block; font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: var(--ink-muted); }
        .info-val { font-size: 13.5px; font-weight: 700; color: var(--ink); }

        .table-wrap {
            background: var(--surface);
            border: 1px solid var(--rule);
            border-radius: var(--radius-md);
            overflow-x: auto;
        }

        table { width: 100%; border-collapse: collapse; min-width: 720px; text-align: left; }
        th {
            background: var(--surface-warm);
            padding: 13px 16px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--ink-muted);
            border-bottom: 1px solid var(--rule);
        }

        td {
            padding: 13px 16px;
            border-bottom: 1px solid var(--rule-soft);
            font-size: 13.5px;
            vertical-align: middle;
        }

        tr:last-child td { border-bottom: none; }

        .tbl-view-link {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            background: var(--leaf-soft);
            color: var(--olive);
        }

        .tbl-view-link:hover { background: var(--olive); color: var(--sun); }

        .tbl-toggle {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            font-family: var(--font-sans);
            background: var(--amber);
            color: var(--olive-900);
        }

        .tbl-del {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            font-family: var(--font-sans);
            background: var(--danger);
            color: #ffffff;
        }

        .role-select {
            padding: 6px 10px;
            border-radius: 6px;
            border: 1.5px solid var(--rule);
            background: var(--surface-warm);
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 700;
            color: var(--ink);
        }

        @media (max-width: 1180px) {
            .kpi-grid { grid-template-columns: repeat(3, 1fr); }
        }

        @media (max-width: 900px) {
            .console-layout { grid-template-columns: 1fr; }
            .sidebar { position: static; height: auto; }
            .console-main { padding: 24px 20px 52px; }
        }

        @media (max-width: 560px) {
            .kpi-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>

    <div class="console-layout">
        <aside class="sidebar">
            <a href="admin.php" class="sidebar-brand">
                <span class="logo-mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 11L12 3l9 8"></path>
                        <path d="M5 10v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V10"></path>
                        <path d="M12 21v-6"></path>
                    </svg>
                </span>
                <span class="logo-text-wrap">
                    <span class="logo-room">Room</span><span class="logo-finder">Finder</span>
                </span>
            </a>

            <div class="side-label">Overview</div>
            <nav class="side-nav">
                <a href="admin.php?tab=users" class="side-link <?php echo $tab === 'users' ? 'active' : ''; ?>">
                    <span>Manage Users</span>
                    <span class="side-count"><?php echo $stats['users']; ?></span>
                </a>
                <a href="admin.php?tab=rooms" class="side-link <?php echo $tab === 'rooms' ? 'active' : ''; ?>">
                    <span>Available Listings</span>
                    <span class="side-count"><?php echo $stats['available_rooms']; ?></span>
                </a>
                <a href="admin.php?tab=bookings" class="side-link <?php echo $tab === 'bookings' ? 'active' : ''; ?>">
                    <span>Bookings Overview</span>
                    <span class="side-count"><?php echo $stats['pending']; ?></span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="logout.php" class="side-link" style="color: var(--sun);"><span>Logout (<?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?>)</span></a>
            </div>
        </aside>

        <main class="console-main">
            <?php if (!empty($flashMessage)): ?>
                <div class="alert-box <?php echo $flashType; ?>" style="justify-content: space-between;">
                    <span><?php echo htmlspecialchars($flashMessage); ?></span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-weight:700; color:inherit;">Dismiss</button>
                </div>
            <?php endif; ?>

            <div class="workspace-head">
                <div>
                    <div class="eyebrow">Administration</div>
                    <h1>
                        <?php echo $tab === 'rooms' ? 'Available Listings' : ($tab === 'bookings' ? 'Bookings Overview' : 'Manage Users'); ?>
                    </h1>
                </div>
                <span class="workspace-note">
                    <?php
                        if ($tab === 'users') {
                            echo 'Manage user roles and account status.';
                        } elseif ($tab === 'rooms') {
                            echo 'Review available listings and remove suspicious ones.';
                        } else {
                            echo 'Read-only overview of platform bookings.';
                        }
                    ?>
                </span>
            </div>

            <div class="kpi-grid">
                <div class="kpi-card"><div class="kpi-lbl">Total Rooms</div><div class="kpi-val"><?php echo $stats['rooms']; ?></div></div>
                <div class="kpi-card leaf"><div class="kpi-lbl">Available</div><div class="kpi-val"><?php echo $stats['available_rooms']; ?></div></div>
                <div class="kpi-card"><div class="kpi-lbl">Bookings</div><div class="kpi-val"><?php echo $stats['bookings']; ?></div></div>
                <div class="kpi-card amber"><div class="kpi-lbl">Pending</div><div class="kpi-val"><?php echo $stats['pending']; ?></div></div>
                <div class="kpi-card leaf"><div class="kpi-lbl">Approved</div><div class="kpi-val"><?php echo $stats['approved']; ?></div></div>
                <div class="kpi-card"><div class="kpi-lbl">Users</div><div class="kpi-val"><?php echo $stats['users']; ?></div></div>
            </div>

            <?php if ($tab === 'users'): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Joined</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allUsers as $u): ?>
                                <?php $uIsAdmin = strtolower(trim($u['User_Type'])) === 'admin'; ?>
                                <tr>
                                    <td>#<?php echo (int)$u['User_ID']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($u['Full_Name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($u['Email']); ?></td>
                                    <td><?php echo htmlspecialchars($u['Phone'] ?? 'N/A'); ?></td>
                                    <td>
                                        <form method="POST" style="margin:0;">
                                            <input type="hidden" name="update_user_role" value="1">
                                            <input type="hidden" name="target_user_id" value="<?php echo (int)$u['User_ID']; ?>">
                                            <select name="user_type" onchange="this.form.submit()" class="role-select">
                                                <option value="User" <?php echo !$uIsAdmin ? 'selected' : ''; ?>>User</option>
                                                <option value="Admin" <?php echo $uIsAdmin ? 'selected' : ''; ?>>Admin</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td><span class="badge-status <?php echo strtolower($u['Account_Status']) === 'active' ? 'badge-approved' : 'badge-rejected'; ?>"><?php echo htmlspecialchars($u['Account_Status']); ?></span></td>
                                    <td><?php echo date('M d, Y', strtotime($u['Registration_Date'])); ?></td>
                                    <td>
                                        <form method="POST" style="margin:0;">
                                            <input type="hidden" name="toggle_user_status" value="1">
                                            <input type="hidden" name="target_user_id" value="<?php echo (int)$u['User_ID']; ?>">
                                            <input type="hidden" name="current_status" value="<?php echo htmlspecialchars($u['Account_Status']); ?>">
                                            <button type="submit" class="<?php echo strtolower($u['Account_Status']) === 'active' ? 'tbl-del' : 'tbl-toggle'; ?>">
                                                <?php echo strtolower($u['Account_Status']) === 'active' ? 'Suspend' : 'Activate'; ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($tab === 'rooms'): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>ID</th><th>Title</th><th>Location</th><th>Rent</th><th>Type</th><th>Owner</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($availableRooms)): ?>
                                <tr><td colspan="7" style="text-align:center; padding:32px; color:var(--ink-muted);">No available listings right now.</td></tr>
                            <?php else: ?>
                                <?php foreach ($availableRooms as $rm): ?>
                                    <tr>
                                        <td>#<?php echo (int)$rm['RoomID']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($rm['Title']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($rm['Localarea'] . ', ' . $rm['District']); ?></td>
                                        <td><strong>Rs. <?php echo number_format($rm['Rent']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($rm['RoomType']); ?></td>
                                        <td><?php echo htmlspecialchars($rm['OwnerName'] ?? 'User'); ?></td>
                                        <td>
                                            <div style="display:flex; gap:6px; align-items:center;">
                                                <a href="view.php?room_id=<?php echo (int)$rm['RoomID']; ?>&amp;admin=true" class="tbl-view-link">Review</a>
                                                <form method="POST" action="admin.php?tab=rooms" onsubmit="return confirm('Remove this suspicious listing permanently?');" style="margin:0;">
                                                    <input type="hidden" name="remove_suspicious_room" value="1">
                                                    <input type="hidden" name="room_id" value="<?php echo (int)$rm['RoomID']; ?>">
                                                    <button type="submit" class="tbl-del">Remove</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($tab === 'bookings'): ?>
                <div class="sub-filters">
                    <a href="admin.php?tab=bookings&booking_filter=all" class="sub-pill <?php echo $bookingFilter === 'all' ? 'active' : ''; ?>">All (<?php echo $stats['bookings']; ?>)</a>
                    <a href="admin.php?tab=bookings&booking_filter=pending" class="sub-pill <?php echo $bookingFilter === 'pending' ? 'active' : ''; ?>">Pending (<?php echo $stats['pending']; ?>)</a>
                    <a href="admin.php?tab=bookings&booking_filter=approved" class="sub-pill <?php echo $bookingFilter === 'approved' ? 'active' : ''; ?>">Approved (<?php echo $stats['approved']; ?>)</a>
                    <a href="admin.php?tab=bookings&booking_filter=rejected" class="sub-pill <?php echo $bookingFilter === 'rejected' ? 'active' : ''; ?>">Declined (<?php echo $stats['rejected']; ?>)</a>
                </div>

                <?php
                    $filteredList = array_filter($allBookings, fn($b) => $bookingFilter === 'all' || strtolower(trim($b['Status'])) === $bookingFilter);
                ?>
                <?php if (!empty($filteredList)): ?>
                    <?php foreach ($filteredList as $b): ?>
                        <?php $st = strtolower(trim($b['Status'])); ?>
                        <article class="booking-card">
                            <div class="card-top">
                                <div>
                                    <h3><?php echo htmlspecialchars($b['RoomTitle'] ?? 'Room #' . $b['RoomID']); ?></h3>
                                    <div class="card-sub"><?php echo htmlspecialchars(($b['Localarea'] ?? '') . ', ' . ($b['District'] ?? '')); ?> &mdash; Rs. <?php echo number_format($b['Rent'] ?? 0); ?>/mo</div>
                                </div>
                                <span class="badge-status badge-<?php echo htmlspecialchars($st); ?>"><?php echo $st === 'rejected' ? 'Declined' : htmlspecialchars(ucfirst($st)); ?></span>
                            </div>

                            <div class="info-grid">
                                <div class="info-box"><span class="info-lbl">Applicant</span><span class="info-val"><?php echo htmlspecialchars($b['FullName']); ?></span></div>
                                <div class="info-box"><span class="info-lbl">Phone</span><span class="info-val"><?php echo htmlspecialchars($b['Phone']); ?></span></div>
                                <div class="info-box"><span class="info-lbl">Move-in</span><span class="info-val"><?php echo htmlspecialchars($b['MoveInDate']); ?></span></div>
                                <div class="info-box"><span class="info-lbl">Duration</span><span class="info-val"><?php echo htmlspecialchars($b['Duration'] ?: 'Flexible'); ?></span></div>
                                <div class="info-box"><span class="info-lbl">Owner</span><span class="info-val"><?php echo htmlspecialchars($b['OwnerName'] ?? 'User'); ?></span></div>
                                <div class="info-box"><span class="info-lbl">Reference</span><span class="info-val">#BK-<?php echo (int)$b['BookingID']; ?></span></div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-rooms-notice"><h3>No matching booking requests</h3><p>Try another filter above.</p></div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>

</body>
</html>
