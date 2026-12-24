<?php
include_once 'conn.php';
include_once 'authGuard.php';

$userId = (int)($_SESSION['user_id'] ?? 0);
$isAdmin = isAdminSession();

$message = "";
$messageType = "";

$roomId = 0;
if (isset($_GET['room_id'])) {
    $roomId = (int)$_GET['room_id'];
} elseif (isset($_GET['id'])) {
    $roomId = (int)$_GET['id'];
}
if (isset($_POST['load_room_id']) && !empty($_POST['search_room_id'])) {
    $roomId = (int)$_POST['search_room_id'];
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit_update_room'])) {
    $roomId = (int)($_POST['RoomID'] ?? 0);

    // Ownership check
    $ownStmt = mysqli_prepare($conn, "SELECT User_ID FROM roomdetails WHERE RoomID = ?");
    mysqli_stmt_bind_param($ownStmt, "i", $roomId);
    mysqli_stmt_execute($ownStmt);
    $ownRes = mysqli_stmt_get_result($ownStmt);
    $ownRow = $ownRes ? mysqli_fetch_assoc($ownRes) : null;
    mysqli_stmt_close($ownStmt);

    if (!$ownRow || (!$isAdmin && (int)$ownRow['User_ID'] !== $userId)) {
        $message = "You are not authorized to edit this room listing.";
        $messageType = "error";
        $roomId = 0;
    } else {
        $title = trim($_POST['Title'] ?? '');
        $localarea = trim($_POST['Localarea'] ?? '');
        $district = trim($_POST['District'] ?? '');
        $nearestLandmark = trim($_POST['Nearestlandmark'] ?? '');
        $rent = (int)($_POST['Rent'] ?? 0);
        $roomType = trim($_POST['RoomType'] ?? '');
        $available = trim($_POST['Available'] ?? 'yes') === 'no' ? 'no' : 'yes';
        $description = trim($_POST['Description'] ?? '');
        $size = (int)($_POST['Size'] ?? 400);
        $floor = (int)($_POST['Floor'] ?? 1);
        $securityDeposit = isset($_POST['Securitydeposit']) && $_POST['Securitydeposit'] !== ''
            ? (int)$_POST['Securitydeposit']
            : ($rent * 2);

        $facilities = [];
        if (isset($_POST['Facilities']) && is_array($_POST['Facilities'])) {
            foreach ($_POST['Facilities'] as $f) {
                $cleaned = trim($f);
                if ($cleaned !== '') {
                    $facilities[] = $cleaned;
                }
            }
        }
        $facilitiesStr = implode(', ', $facilities);

        $updStmt = mysqli_prepare(
            $conn,
            "UPDATE roomdetails
             SET Title = ?, Localarea = ?, District = ?, Nearestlandmark = ?, Rent = ?, RoomType = ?, Available = ?, Description = ?, Size = ?, Floor = ?, Securitydeposit = ?, Facilities = ?
             WHERE RoomID = ?"
        );
        mysqli_stmt_bind_param(
            $updStmt,
            "ssssisssiiisi",
            $title,
            $localarea,
            $district,
            $nearestLandmark,
            $rent,
            $roomType,
            $available,
            $description,
            $size,
            $floor,
            $securityDeposit,
            $facilitiesStr,
            $roomId
        );

        if (mysqli_stmt_execute($updStmt)) {
            if (isset($_FILES['Image']) && $_FILES['Image']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['Image']['tmp_name'];
                $fileName = $_FILES['Image']['name'];
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

                if (in_array($fileExtension, $allowedExtensions, true)) {
                    if (!is_dir('uploads')) {
                        mkdir('uploads', 0755, true);
                    }
                    $newFileName = 'room_' . $roomId . '_' . time() . '.' . $fileExtension;
                    $destPath = 'uploads/' . $newFileName;
                    if (move_uploaded_file($fileTmpPath, $destPath)) {
                        $newImgUrl = BASEURL . $destPath;
                        $delImg = mysqli_prepare($conn, "DELETE FROM image WHERE RoomID = ?");
                        mysqli_stmt_bind_param($delImg, "i", $roomId);
                        mysqli_stmt_execute($delImg);
                        mysqli_stmt_close($delImg);

                        $insImg = mysqli_prepare($conn, "INSERT INTO image (RoomID, Imageurl) VALUES (?, ?)");
                        mysqli_stmt_bind_param($insImg, "is", $roomId, $newImgUrl);
                        mysqli_stmt_execute($insImg);
                        mysqli_stmt_close($insImg);
                    }
                }
            } elseif (!empty($_POST['Imageurl'])) {
                $newImgUrl = trim($_POST['Imageurl']);
                $delImg = mysqli_prepare($conn, "DELETE FROM image WHERE RoomID = ?");
                mysqli_stmt_bind_param($delImg, "i", $roomId);
                mysqli_stmt_execute($delImg);
                mysqli_stmt_close($delImg);

                $insImg = mysqli_prepare($conn, "INSERT INTO image (RoomID, Imageurl) VALUES (?, ?)");
                mysqli_stmt_bind_param($insImg, "is", $roomId, $newImgUrl);
                mysqli_stmt_execute($insImg);
                mysqli_stmt_close($insImg);
            }

            $message = "Room details updated successfully.";
            $messageType = "success";
        } else {
            $message = "Failed to update room: " . mysqli_error($conn);
            $messageType = "error";
        }
        mysqli_stmt_close($updStmt);
    }
}

$roomData = null;
$currentImage = "";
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
        $currentImage = $roomData['Imageurl'] ?? '';
    } else {
        $message = "Room #$roomId was not found or you do not have permission to edit it.";
        $messageType = "error";
        $roomId = 0;
    }
    mysqli_stmt_close($stmt);
}

$manageableRooms = [];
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
        $manageableRooms[] = $r;
    }
}
$userHasRooms = !empty($manageableRooms);
$activePage = 'update.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rooms | RoomMate Finder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&family=Fraunces:ital,opsz,wght@0,9..144,400..700;1,9..144,400..600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css?v=<?php echo @filemtime('style.css'); ?>">
    <link rel="stylesheet" href="update.css?v=<?php echo @filemtime('update.css'); ?>">
</head>

<body>

    <?php include 'navbar.php'; ?>

    <main class="page">
        <div class="page-heading">
            <div>
                <div class="eyebrow">Host Studio</div>
                <h1>Manage your listings</h1>
                <p>Select one of your rooms to update pricing, availability, details, or photos.</p>
            </div>
            <div class="heading-actions">
                <a href="addroom.php" class="add-link-btn">Add Room</a>
                <?php if ($userHasRooms): ?>
                    <a href="delete.php<?php echo $roomId > 0 ? '?room_id=' . $roomId : ''; ?>" class="delete-link-btn">Delete Listing</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert-box <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($userHasRooms): ?>
            <section class="room-select">
                <div class="select-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path>
                    </svg>
                </div>
                <div class="select-content">
                    <label for="search_room_id"><?php echo $isAdmin ? 'Select Any Room to Edit' : 'Select Your Room to Edit'; ?></label>
                    <form action="update.php" method="POST" class="room-search">
                        <select name="search_room_id" id="search_room_id">
                            <option value="">Choose a room...</option>
                            <?php foreach ($manageableRooms as $r): ?>
                                <option value="<?php echo (int)$r['RoomID']; ?>" <?php echo $roomId === (int)$r['RoomID'] ? 'selected' : ''; ?>>
                                    #<?php echo (int)$r['RoomID']; ?> - <?php echo htmlspecialchars($r['Title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="load_room_id" class="load-btn">Load Room</button>
                    </form>
                </div>
            </section>
        <?php else: ?>
            <section class="room-select empty-state">
                <div class="select-icon" style="width: 56px; height: 56px; margin-bottom: 12px;" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 10.5L12 3l9 7.5"></path>
                        <path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"></path>
                    </svg>
                </div>
                <h3 style="font-size: 20px; margin-bottom: 8px;">No Rooms Listed Yet</h3>
                <p style="color: var(--text-muted); max-width: 440px; margin-bottom: 20px;">
                    If you have a spare room to rent out, add it here. Looking for a place instead? Browse available rooms anytime.
                </p>
                <div class="heading-actions">
                    <a href="addroom.php" class="add-link-btn">Add Your First Room</a>
                    <a href="room.php" class="cancel-btn">Browse Rooms</a>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($roomData): ?>
            <?php
                $currentFacilities = array_filter(array_map('trim', explode(',', $roomData['Facilities'] ?? '')));
            ?>
            <section class="form-card">
                <div class="form-title">
                    <div class="title-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                    </div>
                    <div>
                        <h2>Edit Room #<?php echo (int)$roomData['RoomID']; ?></h2>
                        <p>Modify the listing details below and save your changes.</p>
                    </div>
                </div>

                <form action="update.php?room_id=<?php echo (int)$roomData['RoomID']; ?>" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="RoomID" value="<?php echo (int)$roomData['RoomID']; ?>">

                    <div class="form-section-label">01 &mdash; Basics &amp; Location</div>
                    <div class="form-group">
                        <label for="title">Room Title</label>
                        <input type="text" id="title" name="Title" value="<?php echo htmlspecialchars($roomData['Title']); ?>" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="localarea">Local Area</label>
                            <input type="text" id="localarea" name="Localarea" value="<?php echo htmlspecialchars($roomData['Localarea']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="district">District</label>
                            <select id="district" name="District" required>
                                <?php
                                    $districts = ["Kathmandu", "Lalitpur", "Bhaktapur", "Pokhara", "Chitwan", "Dharan", "Butwal", "Biratnagar"];
                                    foreach ($districts as $d):
                                ?>
                                    <option value="<?php echo $d; ?>" <?php echo $roomData['District'] === $d ? 'selected' : ''; ?>>
                                        <?php echo $d; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="landmark">Nearest Landmark</label>
                        <input type="text" id="landmark" name="Nearestlandmark" value="<?php echo htmlspecialchars($roomData['Nearestlandmark'] ?? ''); ?>">
                    </div>

                    <div class="form-section-label">02 &mdash; Pricing &amp; Specifications</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="rent">Monthly Rent (Rs.)</label>
                            <input type="number" id="rent" name="Rent" value="<?php echo (int)$roomData['Rent']; ?>" min="0" required>
                        </div>

                        <div class="form-group">
                            <label for="roomtype">Room Type</label>
                            <select id="roomtype" name="RoomType" required>
                                <?php
                                    $types = ["Single Room", "Double Room", "Shared Room", "1BHK Flat", "2BHK Flat", "3BHK Flat", "Studio Apartment"];
                                    foreach ($types as $t):
                                ?>
                                    <option value="<?php echo $t; ?>" <?php echo $roomData['RoomType'] === $t ? 'selected' : ''; ?>>
                                        <?php echo $t; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="size">Size (sq ft)</label>
                            <input type="number" id="size" name="Size" value="<?php echo (int)$roomData['Size']; ?>" min="0">
                        </div>
                        <div class="form-group">
                            <label for="floor">Floor Level</label>
                            <input type="number" id="floor" name="Floor" value="<?php echo (int)$roomData['Floor']; ?>" min="0">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="available">Availability</label>
                            <select id="available" name="Available">
                                <option value="yes" <?php echo strtolower($roomData['Available']) === 'yes' ? 'selected' : ''; ?>>Available</option>
                                <option value="no" <?php echo strtolower($roomData['Available']) === 'no' ? 'selected' : ''; ?>>Not Available / Occupied</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="deposit">Security Deposit (Rs.)</label>
                            <input type="number" id="deposit" name="Securitydeposit" value="<?php echo (int)$roomData['Securitydeposit']; ?>" min="0">
                        </div>
                    </div>

                    <div class="form-section-label">03 &mdash; Description, Amenities &amp; Media</div>
                    <div class="form-group">
                        <label for="description">Detailed Description</label>
                        <textarea id="description" name="Description" rows="4"><?php echo htmlspecialchars($roomData['Description']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Facilities</label>
                        <div class="facility-box">
                            <?php
                                $facList = ["WiFi", "24/7 Water", "Electricity", "Parking", "Kitchen", "Attached Bathroom"];
                                foreach ($facList as $fac):
                                    $checked = in_array($fac, $currentFacilities, true) ? 'checked' : '';
                            ?>
                                <label class="check">
                                    <input type="checkbox" name="Facilities[]" value="<?php echo $fac; ?>" <?php echo $checked; ?>>
                                    <span><?php echo $fac; ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Room Image</label>
                        <?php if (!empty($currentImage)): ?>
                            <img src="<?php echo htmlspecialchars($currentImage); ?>" alt="Current room image" class="current-preview-img" />
                        <?php endif; ?>
                        <input type="file" id="image" name="Image" accept="image/png,image/jpeg,image/webp" style="margin-bottom: 10px;">
                        <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 6px;">Or enter image URL:</p>
                        <input type="url" name="Imageurl" placeholder="https://example.com/new-image.jpg" value="<?php echo htmlspecialchars($currentImage); ?>">
                    </div>

                    <div class="form-buttons">
                        <a href="view.php?room_id=<?php echo (int)$roomData['RoomID']; ?>" class="cancel-btn">View Room</a>
                        <button type="submit" name="submit_update_room" class="update-btn">Save Changes</button>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>
