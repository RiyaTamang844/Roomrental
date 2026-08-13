<?php
include_once 'conn.php';
include_once 'authGuard.php';

$message = "";
$messageType = "";

$roomId = isset($_GET['room_id']) ? (int)$_GET['room_id'] : 0;
if (isset($_POST['load_room_id']) && !empty($_POST['search_room_id'])) {
    $roomId = (int)$_POST['search_room_id'];
}

// Handle Delete POST Submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit_delete_room'])) {
    $roomId = (int)$_POST['RoomID'];

    if ($roomId > 0) {
        // Foreign keys ON DELETE CASCADE handles image deletion automatically, but explicit delete ensures cleanup
        mysqli_query($conn, "DELETE FROM image WHERE RoomID = $roomId");
        $sqlDel = "DELETE FROM roomdetails WHERE RoomID = $roomId";

        if (mysqli_query($conn, $sqlDel)) {
            $message = "Room listing #$roomId has been permanently deleted.";
            $messageType = "success";
            $roomId = 0;
        } else {
            $message = "Failed to delete room: " . mysqli_error($conn);
            $messageType = "error";
        }
    }
}

// Fetch room preview if roomId selected
$roomData = null;
if ($roomId > 0) {
    $res = mysqli_query($conn, "SELECT r.*, (SELECT Imageurl FROM image WHERE RoomID = r.RoomID LIMIT 1) AS Imageurl FROM roomdetails r WHERE r.RoomID = $roomId");
    if ($res && mysqli_num_rows($res) > 0) {
        $roomData = mysqli_fetch_assoc($res);
    } else {
        $message = "Room ID #$roomId not found!";
        $messageType = "error";
        $roomId = 0;
    }
}

// Fetch all rooms for selector dropdown
$allRoomsRes = mysqli_query($conn, "SELECT RoomID, Title FROM roomdetails ORDER BY RoomID DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Room | RoomMate Finder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="delete.css">
</head>

<body>

<!-- ================= NAVBAR ================= -->
<header class="navbar">
    <div class="nav-container">
        <a href="index.php" class="logo">
            <span class="logo-icon">⌂</span>
            <span class="logo-room">RoomMate</span>
            <span class="logo-finder">Finder</span>
        </a>

        <nav class="nav-links">
            <a href="index.php">Home</a>
            <a href="room.php">Find Rooms</a>
            <a href="addroom.php">Add Room</a>
            <a href="update.php">Manage Rooms</a>
            <?php if (isset($_SESSION['isLogged_in']) && $_SESSION['isLogged_in'] === true): ?>
                <span class="user-greeting">Hi, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
                <a href="logout.php" class="nav-btn-outline">Logout</a>
            <?php else: ?>
                <a href="login.php" class="nav-btn-outline">Login</a>
                <a href="signup.php" class="nav-btn-primary">Sign Up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<!-- ================= PAGE ================= -->
<main class="page">
    <div class="page-heading">
        <div>
            <h1>Delete Room Listing</h1>
            <p>Remove a room listing permanently from RoomMate Finder.</p>
        </div>
        <a href="update.php" class="back-btn">← Back to Manage Rooms</a>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert-box <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- ================= DELETE CARD ================= -->
    <section class="delete-card">
        <div class="warning-icon">⚠</div>
        <h2>Delete Room Listing</h2>
        <p class="warning-text">
            Select or enter the Room ID of the room you want to delete.
            <br>This action cannot be undone.
        </p>

        <!-- Room Select Dropdown / Input -->
        <form action="delete.php" method="POST" class="room-id">
            <label for="search_room_id">Select Room ID</label>
            <div class="id-row">
                <select name="search_room_id" id="search_room_id" style="padding: 10px; border-radius: 8px; border: 1px solid #ccc; flex: 1;" required>
                    <option value="">-- Choose a Room to Delete --</option>
                    <?php if ($allRoomsRes): ?>
                        <?php while ($r = mysqli_fetch_assoc($allRoomsRes)): ?>
                            <option value="<?php echo $r['RoomID']; ?>" <?php echo $roomId == $r['RoomID'] ? 'selected' : ''; ?>>
                                ID #<?php echo $r['RoomID']; ?> - <?php echo htmlspecialchars($r['Title']); ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
                <button type="submit" name="load_room_id" class="load-btn">Select Room</button>
            </div>
        </form>

        <!-- ================= ROOM PREVIEW ================= -->
        <?php if ($roomData): ?>
            <?php 
                $imgSrc = !empty($roomData['Imageurl']) ? htmlspecialchars($roomData['Imageurl']) : 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80';
                $isAvail = strtolower($roomData['Available']) === 'yes';
            ?>
            <div class="room-preview">
                <div class="room-image" style="background-image: url('<?php echo $imgSrc; ?>'); background-size: cover; background-position: center; height: 120px; width: 140px; border-radius: 10px;">
                </div>

                <div class="room-info">
                    <div class="status">
                        <?php echo $isAvail ? '● Available' : '● Occupied'; ?>
                    </div>
                    <h3><?php echo htmlspecialchars($roomData['Title']); ?></h3>
                    <p>📍 <?php echo htmlspecialchars($roomData['Localarea'] . ', ' . $roomData['District']); ?></p>
                    <p class="rent">
                        Rs. <?php echo number_format($roomData['Rent']); ?>
                        <span>/ month</span>
                    </p>
                    <div class="room-type"><?php echo htmlspecialchars($roomData['RoomType']); ?></div>
                </div>
            </div>

            <!-- CONFIRMATION FORM -->
            <form action="delete.php" method="POST" class="delete-form-confirm">
                <input type="hidden" name="RoomID" value="<?php echo $roomData['RoomID']; ?>">
                <div class="confirmation">
                    <div class="confirmation-icon">!</div>
                    <div>
                        <strong>Are you sure you want to delete Room #<?php echo $roomData['RoomID']; ?>?</strong>
                        <p>The listing and associated photos will be permanently removed.</p>
                    </div>
                </div>

                <div class="delete-buttons">
                    <a href="room.php" class="cancel-btn">Cancel</a>
                    <button type="submit" name="submit_delete_room" class="delete-btn">🗑 Confirm Delete Room</button>
                </div>
            </form>
        <?php endif; ?>
    </section>
</main>
</body>
</html>