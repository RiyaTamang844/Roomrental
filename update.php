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

$roomId = 0;
if (isset($_GET['room_id'])) {
    $roomId = (int)$_GET['room_id'];
} elseif (isset($_GET['id'])) {
    $roomId = (int)$_GET['id'];
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['toggle_room_id'])) {
    $toggleId = (int)$_POST['toggle_room_id'];
    $ownStmt = mysqli_prepare($conn, "SELECT User_ID, Available FROM roomdetails WHERE RoomID = ?");
    mysqli_stmt_bind_param($ownStmt, "i", $toggleId);
    mysqli_stmt_execute($ownStmt);
    $ownRes = mysqli_stmt_get_result($ownStmt);
    $ownRow = $ownRes ? mysqli_fetch_assoc($ownRes) : null;
    mysqli_stmt_close($ownStmt);

    if (!$ownRow || (int)$ownRow['User_ID'] !== $userId) {
        $message = "You are not authorized to update this room.";
        $messageType = "error";
    } elseif (roomHasApprovedBooking($conn, $toggleId)) {
        $message = "This room already has an approved booking and cannot be re-opened.";
        $messageType = "error";
    } else {
        $newAvail = strtolower(trim($ownRow['Available'])) === 'yes' ? 'no' : 'yes';
        $tStmt = mysqli_prepare($conn, "UPDATE roomdetails SET Available = ? WHERE RoomID = ? AND User_ID = ?");
        mysqli_stmt_bind_param($tStmt, "sii", $newAvail, $toggleId, $userId);
        if (mysqli_stmt_execute($tStmt)) {
            $message = "Room #$toggleId marked as " . ($newAvail === 'yes' ? 'Open' : 'Occupied') . ".";
            $messageType = "success";
        }
        mysqli_stmt_close($tStmt);
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit_update_room'])) {
    $roomId = (int)($_POST['RoomID'] ?? 0);

    $ownStmt = mysqli_prepare($conn, "SELECT User_ID FROM roomdetails WHERE RoomID = ?");
    mysqli_stmt_bind_param($ownStmt, "i", $roomId);
    mysqli_stmt_execute($ownStmt);
    $ownRes = mysqli_stmt_get_result($ownStmt);
    $ownRow = $ownRes ? mysqli_fetch_assoc($ownRes) : null;
    mysqli_stmt_close($ownStmt);

    if (!$ownRow || (int)$ownRow['User_ID'] !== $userId) {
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
        $latRaw = trim($_POST['Latitude'] ?? '');
        $lngRaw = trim($_POST['Longitude'] ?? '');
        $latitude = ($latRaw !== '' && is_numeric($latRaw)) ? (float)$latRaw : null;
        $longitude = ($lngRaw !== '' && is_numeric($lngRaw)) ? (float)$lngRaw : null;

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
             SET Title = ?, Localarea = ?, District = ?, Nearestlandmark = ?, Rent = ?, RoomType = ?, Available = ?, Description = ?, Size = ?, Floor = ?, Securitydeposit = ?, Facilities = ?, Latitude = ?, Longitude = ?
             WHERE RoomID = ? AND User_ID = ?"
        );
        mysqli_stmt_bind_param(
            $updStmt,
            "ssssisssiiisddii",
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
            $latitude,
            $longitude,
            $roomId,
            $userId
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
    $stmt = mysqli_prepare($conn, "SELECT r.*, (SELECT Imageurl FROM image WHERE RoomID = r.RoomID LIMIT 1) AS Imageurl FROM roomdetails r WHERE r.RoomID = ? AND r.User_ID = ?");
    mysqli_stmt_bind_param($stmt, "ii", $roomId, $userId);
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

$listSql = "SELECT r.*,
                   (SELECT Imageurl FROM image WHERE RoomID = r.RoomID LIMIT 1) AS Imageurl,
                   (SELECT COUNT(*) FROM bookings b WHERE b.RoomID = r.RoomID AND LOWER(TRIM(b.Status)) = 'pending') AS PendingCount,
                   (SELECT COUNT(*) FROM bookings b WHERE b.RoomID = r.RoomID AND LOWER(TRIM(b.Status)) = 'approved') AS ApprovedCount
            FROM roomdetails r
            WHERE r.User_ID = ?
            ORDER BY r.RoomID DESC";
$listStmt = mysqli_prepare($conn, $listSql);
mysqli_stmt_bind_param($listStmt, "i", $userId);
mysqli_stmt_execute($listStmt);
$allRes = mysqli_stmt_get_result($listStmt);

$manageableRooms = [];
$listingStats = ['total' => 0, 'open' => 0, 'unavailable' => 0, 'pending' => 0];
if ($allRes) {
    while ($r = mysqli_fetch_assoc($allRes)) {
        $manageableRooms[] = $r;
        $listingStats['total']++;
        $listingStats['pending'] += (int)$r['PendingCount'];
        $isOpen = strtolower(trim($r['Available'])) === 'yes' && (int)$r['ApprovedCount'] === 0;
        if ($isOpen) {
            $listingStats['open']++;
        } else {
            $listingStats['unavailable']++;
        }
    }
}
mysqli_stmt_close($listStmt);

$userHasRooms = !empty($manageableRooms);
$statusFilter = strtolower(trim($_GET['status'] ?? 'all'));
if (!in_array($statusFilter, ['all', 'open', 'unavailable', 'pending'], true)) {
    $statusFilter = 'all';
}

$filteredRooms = array_filter($manageableRooms, function ($rm) use ($statusFilter) {
    $isBooked = (int)$rm['ApprovedCount'] > 0;
    $isOpen = strtolower(trim($rm['Available'])) === 'yes' && !$isBooked;
    if ($statusFilter === 'open') return $isOpen;
    if ($statusFilter === 'unavailable') return !$isOpen;
    if ($statusFilter === 'pending') return (int)$rm['PendingCount'] > 0;
    return true;
});

$activePage = 'update.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Listings | RoomFinder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&family=Fraunces:ital,opsz,wght@0,9..144,400..700;1,9..144,400..600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css?v=<?php echo @filemtime('style.css'); ?>">
    <link rel="stylesheet" href="roomstyle.css?v=<?php echo @filemtime('roomstyle.css'); ?>">
    <link rel="stylesheet" href="addroom.css?v=<?php echo @filemtime('addroom.css'); ?>">
    <link rel="stylesheet" href="update.css?v=<?php echo @filemtime('update.css'); ?>">
</head>

<body>

    <?php include 'navbar.php'; ?>

    <section class="explore-header">
        <div class="explore-header-inner">
            <div>
                <div class="eyebrow">Host Studio</div>
                <h1>My listings</h1>
                <p>Manage your rooms, toggle availability, or update pricing and photos.</p>
            </div>
            <div class="heading-actions">
                <a href="addroom.php" class="add-link-btn">Add New Room</a>
                <?php if ($roomData): ?>
                    <a href="update.php" class="back-btn">Close Editor</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="page-container">
        <aside class="filters-container">
            <div class="filter-head">
                <div class="left">
                    <span>Overview</span>
                </div>
                <a href="update.php" class="right">Reset</a>
            </div>

            <div class="listings-summary-list">
                <div class="summary-row"><span>Total Listings</span><strong><?php echo $listingStats['total']; ?></strong></div>
                <div class="summary-row"><span>Open Now</span><strong><?php echo $listingStats['open']; ?></strong></div>
                <div class="summary-row"><span>Booked / Occupied</span><strong><?php echo $listingStats['unavailable']; ?></strong></div>
                <div class="summary-row"><span>Pending Requests</span><strong><?php echo $listingStats['pending']; ?></strong></div>
            </div>

            <div class="filter-group" style="border-bottom: none; padding-bottom: 0; margin-bottom: 0;">
                <label>Filter by Status</label>
                <div class="summary-filter-links">
                    <a href="update.php?status=all" class="summary-filter-link <?php echo $statusFilter === 'all' ? 'active' : ''; ?>">
                        <span>All Listings</span>
                        <span><?php echo $listingStats['total']; ?></span>
                    </a>
                    <a href="update.php?status=open" class="summary-filter-link <?php echo $statusFilter === 'open' ? 'active' : ''; ?>">
                        <span>Open</span>
                        <span><?php echo $listingStats['open']; ?></span>
                    </a>
                    <a href="update.php?status=unavailable" class="summary-filter-link <?php echo $statusFilter === 'unavailable' ? 'active' : ''; ?>">
                        <span>Booked / Occupied</span>
                        <span><?php echo $listingStats['unavailable']; ?></span>
                    </a>
                    <a href="update.php?status=pending" class="summary-filter-link <?php echo $statusFilter === 'pending' ? 'active' : ''; ?>">
                        <span>Has Requests</span>
                        <span><?php echo $listingStats['pending']; ?></span>
                    </a>
                </div>
            </div>
        </aside>

        <div class="roomContainer">
            <?php if (!empty($message)): ?>
                <div class="alert-box <?php echo $messageType; ?>">
                    <span><?php echo htmlspecialchars($message); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($roomData): ?>
                <?php
                    $currentFacilities = array_filter(array_map('trim', explode(',', $roomData['Facilities'] ?? '')));
                ?>
                <section class="form-card edit-banner-card">
                    <div class="form-title">
                        <div class="title-icon" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                        </div>
                        <div>
                            <h2>Editing #<?php echo (int)$roomData['RoomID']; ?> &mdash; <?php echo htmlspecialchars($roomData['Title']); ?></h2>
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

                        <div class="form-row">
                            <div class="form-group">
                                <label for="latitude">Latitude</label>
                                <input type="number" id="latitude" name="Latitude" step="any" min="-90" max="90" placeholder="e.g. 27.7172" value="<?php echo htmlspecialchars((string)($roomData['Latitude'] ?? '')); ?>">
                            </div>
                            <div class="form-group">
                                <label for="longitude">Longitude</label>
                                <input type="number" id="longitude" name="Longitude" step="any" min="-180" max="180" placeholder="e.g. 85.3240" value="<?php echo htmlspecialchars((string)($roomData['Longitude'] ?? '')); ?>">
                            </div>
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
                            <div class="upload-area">
                                <input type="file" id="image" name="Image" accept="image/png,image/jpeg,image/webp">
                                <p class="upload-hint">Or enter image URL:</p>
                                <input type="url" name="Imageurl" placeholder="https://example.com/new-image.jpg" value="<?php echo htmlspecialchars($currentImage); ?>">
                            </div>
                        </div>

                        <div class="form-buttons">
                            <a href="update.php" class="cancel-btn">Cancel</a>
                            <button type="submit" name="submit_update_room" class="update-btn">Save Changes</button>
                        </div>
                    </form>
                </section>
            <?php endif; ?>

            <?php if (!$userHasRooms): ?>
                <div class="no-results">
                    <div class="no-results-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 10.5L12 3l9 7.5"></path>
                            <path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"></path>
                        </svg>
                    </div>
                    <h3>No rooms listed yet</h3>
                    <p>If you have a spare room to rent out, add it here. Looking for a place instead? Explore open rooms anytime.</p>
                    <a href="addroom.php" class="empty-reset-link">Add Your First Room</a>
                </div>
            <?php elseif (empty($filteredRooms)): ?>
                <div class="no-results">
                    <h3>No listings in this category</h3>
                    <p>Try another status filter on the left or view all of your listings.</p>
                    <a href="update.php" class="empty-reset-link">Show All Listings</a>
                </div>
            <?php else: ?>
                <div class="cards-grid">
                    <?php foreach ($filteredRooms as $rm): ?>
                        <?php
                            $rmId = (int)$rm['RoomID'];
                            $isBooked = (int)$rm['ApprovedCount'] > 0;
                            $isOpen = strtolower(trim($rm['Available'])) === 'yes' && !$isBooked;
                            $imgSrc = !empty($rm['Imageurl'])
                                ? htmlspecialchars($rm['Imageurl'])
                                : 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80';
                        ?>
                        <article class="room-card <?php echo $roomId === $rmId ? 'is-editing' : ''; ?>">
                            <div class="room-card-media">
                                <img src="<?php echo $imgSrc; ?>" alt="<?php echo htmlspecialchars($rm['Title']); ?>" class="room-card-img" />
                                <div class="card-badges">
                                    <span class="badge <?php echo $isOpen ? 'badge-avail' : 'badge-occupied'; ?>">
                                        <?php echo $isBooked ? 'Booked' : ($isOpen ? 'Open' : 'Occupied'); ?>
                                    </span>
                                    <span class="badge badge-type"><?php echo htmlspecialchars($rm['RoomType']); ?></span>
                                </div>
                                <?php if ((int)$rm['PendingCount'] > 0): ?>
                                    <a href="mybookings.php?tab=received" class="card-pending-badge">
                                        <?php echo (int)$rm['PendingCount']; ?> pending <?php echo (int)$rm['PendingCount'] === 1 ? 'request' : 'requests'; ?>
                                    </a>
                                <?php endif; ?>
                            </div>

                            <div class="room-content">
                                <div class="card-meta-line">
                                    <span><?php echo htmlspecialchars($rm['District']); ?></span>
                                    <span><?php echo (int)$rm['Size']; ?> sq ft</span>
                                </div>

                                <h3><?php echo htmlspecialchars($rm['Title']); ?></h3>

                                <p class="location">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                        <circle cx="12" cy="10" r="3"></circle>
                                    </svg>
                                    <span><?php echo htmlspecialchars($rm['Localarea'] . ', ' . $rm['District']); ?></span>
                                </p>

                                <div class="facilities-pills">
                                    <?php
                                        $feat = array_filter(array_map('trim', explode(',', $rm['Facilities'])));
                                        $shown = 0;
                                        foreach ($feat as $f):
                                            if ($shown >= 3) break;
                                    ?>
                                        <span class="facility-pill"><?php echo htmlspecialchars($f); ?></span>
                                    <?php
                                            $shown++;
                                        endforeach;
                                    ?>
                                </div>

                                <div class="card-bottom">
                                    <div class="price-tag">
                                        <strong>Rs. <?php echo number_format($rm['Rent']); ?></strong>
                                        <span>/ mo</span>
                                    </div>
                                    <a href="view.php?room_id=<?php echo $rmId; ?>" class="listing-detail-link">
                                        <span>View</span>
                                    </a>
                                </div>

                                <div class="listing-actions-bar">
                                    <a href="update.php?room_id=<?php echo $rmId; ?>" class="listing-edit-btn">
                                        <?php echo $roomId === $rmId ? 'Editing' : 'Edit'; ?>
                                    </a>
                                    <?php if (!$isBooked): ?>
                                        <form method="POST" action="update.php" style="margin:0;">
                                            <input type="hidden" name="toggle_room_id" value="<?php echo $rmId; ?>">
                                            <button type="submit" class="listing-toggle-btn">
                                                <?php echo $isOpen ? 'Set Occupied' : 'Set Open'; ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="delete.php?room_id=<?php echo $rmId; ?>" class="listing-delete-btn" title="Delete listing" aria-label="Delete listing">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'footer.php'; ?>

</body>
</html>
