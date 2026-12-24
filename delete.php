<?php
include_once 'conn.php';
include_once 'authGuard.php';

$userId = (int)($_SESSION['user_id'] ?? 0);
$isAdmin = isAdminSession();

if ($isAdmin) {
    header("Location: admin.php");
    exit();
}

$message = "";
$messageType = "";

$roomId = isset($_GET['room_id']) ? (int)$_GET['room_id'] : 0;
if (isset($_POST['load_room_id']) && !empty($_POST['search_room_id'])) {
    $roomId = (int)$_POST['search_room_id'];
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit_delete_room'])) {
    $roomId = (int)($_POST['RoomID'] ?? 0);

    if ($roomId > 0) {
        $ownStmt = mysqli_prepare($conn, "SELECT User_ID FROM roomdetails WHERE RoomID = ?");
        mysqli_stmt_bind_param($ownStmt, "i", $roomId);
        mysqli_stmt_execute($ownStmt);
        $ownRes = mysqli_stmt_get_result($ownStmt);
        $ownRow = $ownRes ? mysqli_fetch_assoc($ownRes) : null;
        mysqli_stmt_close($ownStmt);

        if (!$ownRow || (!$isAdmin && (int)$ownRow['User_ID'] !== $userId)) {
            $message = "You are not authorized to delete this room listing.";
            $messageType = "error";
            $roomId = 0;
        } else {
            $delImg = mysqli_prepare($conn, "DELETE FROM image WHERE RoomID = ?");
            mysqli_stmt_bind_param($delImg, "i", $roomId);
            mysqli_stmt_execute($delImg);
            mysqli_stmt_close($delImg);

            $delNotif = mysqli_prepare($conn, "DELETE FROM notifications WHERE RoomID = ?");
            mysqli_stmt_bind_param($delNotif, "i", $roomId);
            mysqli_stmt_execute($delNotif);
            mysqli_stmt_close($delNotif);

            $delBook = mysqli_prepare($conn, "DELETE FROM bookings WHERE RoomID = ?");
            mysqli_stmt_bind_param($delBook, "i", $roomId);
            mysqli_stmt_execute($delBook);
            mysqli_stmt_close($delBook);

            $delRoom = mysqli_prepare($conn, "DELETE FROM roomdetails WHERE RoomID = ?");
            mysqli_stmt_bind_param($delRoom, "i", $roomId);
            if (mysqli_stmt_execute($delRoom)) {
                $message = "Room listing #$roomId has been permanently deleted.";
                $messageType = "success";
                $roomId = 0;
            } else {
                $message = "Failed to delete room: " . mysqli_error($conn);
                $messageType = "error";
            }
            mysqli_stmt_close($delRoom);
        }
    }
}

$roomData = null;
if ($roomId > 0) {
    if ($isAdmin) {
        $stmt = mysqli_prepare($conn, "SELECT r.*, (SELECT Imageurl FROM image WHERE RoomID = r.RoomID LIMIT 1) AS Imageurl FROM roomdetails r WHERE r.RoomID = ?");
        mysqli_stmt_bind_param($stmt, "i", $roomId);
    } else {
        $stmt = mysqli_prepare($conn, "SELECT r.*, (SELECT Imageurl FROM image WHERE RoomID = r.RoomID LIMIT 1) AS Imageurl FROM roomdetails r WHERE r.RoomID = ? AND r.User_ID = ?");
        mysqli_stmt_bind_param($stmt, "ii", $roomId, $userId);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res && mysqli_num_rows($res) > 0) {
        $roomData = mysqli_fetch_assoc($res);
    } else {
        $message = "Room #$roomId was not found or you do not have permission to delete it.";
        $messageType = "error";
        $roomId = 0;
    }
    mysqli_stmt_close($stmt);
}

$deletableRooms = [];
if ($isAdmin) {
    $allRes = mysqli_query($conn, "SELECT RoomID, Title FROM roomdetails ORDER BY RoomID DESC");
} else {
    $listStmt = mysqli_prepare($conn, "SELECT RoomID, Title FROM roomdetails WHERE User_ID = ? ORDER BY RoomID DESC");
    mysqli_stmt_bind_param($listStmt, "i", $userId);
    mysqli_stmt_execute($listStmt);
    $allRes = mysqli_stmt_get_result($listStmt);
}
if ($allRes) {
    while ($r = mysqli_fetch_assoc($allRes)) {
        $deletableRooms[] = $r;
    }
}
$activePage = 'delete.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Room | RoomMate Finder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&family=Fraunces:ital,opsz,wght@0,9..144,400..700;1,9..144,400..600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css?v=<?php echo @filemtime('style.css'); ?>">
    <link rel="stylesheet" href="delete.css?v=<?php echo @filemtime('delete.css'); ?>">
</head>

<body>

    <?php include 'navbar.php'; ?>

    <main class="page">
        <div class="page-heading">
            <div>
                <h1>Delete Room Listing</h1>
                <p>Permanently remove a listing from RoomMate Finder.</p>
            </div>
            <a href="update.php" class="back-btn">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Back to Manage Rooms</span>
            </a>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert-box <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <section class="delete-card">
            <div class="warning-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
            </div>
            <h2>Remove a Room Listing</h2>
            <p class="warning-text">
                Select one of your rooms below to preview and remove it permanently. This action cannot be undone.
            </p>

            <?php if (empty($deletableRooms)): ?>
                <p style="color: var(--text-muted); margin-bottom: 16px;">You do not have any room listings to delete.</p>
                <a href="addroom.php" class="cancel-btn" style="background: var(--primary); color: #fff;">Add a Room</a>
            <?php else: ?>
                <form action="delete.php" method="POST" class="room-id">
                    <label for="search_room_id">Select Room</label>
                    <div class="id-row">
                        <select name="search_room_id" id="search_room_id" required>
                            <option value="">Choose a room to delete...</option>
                            <?php foreach ($deletableRooms as $r): ?>
                                <option value="<?php echo (int)$r['RoomID']; ?>" <?php echo $roomId === (int)$r['RoomID'] ? 'selected' : ''; ?>>
                                    #<?php echo (int)$r['RoomID']; ?> - <?php echo htmlspecialchars($r['Title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="load_room_id" class="load-btn">Select Room</button>
                    </div>
                </form>

                <?php if ($roomData): ?>
                    <?php
                        $imgSrc = !empty($roomData['Imageurl'])
                            ? htmlspecialchars($roomData['Imageurl'])
                            : 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80';
                        $isAvail = strtolower(trim($roomData['Available'])) === 'yes';
                    ?>
                    <div class="room-preview">
                        <div class="room-image" style="background-image: url('<?php echo $imgSrc; ?>');"></div>
                        <div class="room-info">
                            <span class="badge <?php echo $isAvail ? 'badge-avail' : 'badge-occupied'; ?>">
                                <?php echo $isAvail ? 'Available' : 'Occupied'; ?>
                            </span>
                            <h3><?php echo htmlspecialchars($roomData['Title']); ?></h3>
                            <p>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                                <span><?php echo htmlspecialchars($roomData['Localarea'] . ', ' . $roomData['District']); ?></span>
                            </p>
                            <p class="rent">
                                Rs. <?php echo number_format($roomData['Rent']); ?>
                                <span>/ month</span>
                            </p>
                            <div class="room-type"><?php echo htmlspecialchars($roomData['RoomType']); ?></div>
                        </div>
                    </div>

                    <form action="delete.php" method="POST">
                        <input type="hidden" name="RoomID" value="<?php echo (int)$roomData['RoomID']; ?>">
                        <div class="confirmation">
                            <div class="confirmation-icon">!</div>
                            <div>
                                <strong>Are you sure you want to delete Room #<?php echo (int)$roomData['RoomID']; ?>?</strong>
                                <p>The listing, photos, and associated booking history will be permanently removed.</p>
                            </div>
                        </div>

                        <div class="delete-buttons">
                            <a href="update.php" class="cancel-btn">Cancel</a>
                            <button type="submit" name="submit_delete_room" class="delete-btn">Confirm Delete</button>
                        </div>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>
