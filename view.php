<?php
include_once 'conn.php';
include_once 'authGuard.php';

if (!isset($_GET['room_id']) || empty($_GET['room_id'])) {
    header("Location: room.php");
    exit();
}

$room_id = (int)$_GET['room_id'];
$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$isAdmin = isAdminSession();
$hasAdminKey = isset($_GET['admin']) && strtolower(trim($_GET['admin'])) === 'true';

// Admins may only view room details when accessed with the admin=true key
if ($isAdmin && !$hasAdminKey) {
    header("Location: admin.php?tab=rooms");
    exit();
}

$sql = "SELECT r.*, u.Full_Name AS OwnerName, u.Email AS OwnerEmail, u.Phone AS OwnerPhone, u.Registration_Date AS OwnerJoined
        FROM roomdetails r
        LEFT JOIN users u ON r.User_ID = u.User_ID
        WHERE r.RoomID = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $room_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

if (!$res || mysqli_num_rows($res) === 0) {
    header("Location: room.php");
    exit();
}

$room = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

$img_stmt = mysqli_prepare($conn, "SELECT Imageurl FROM image WHERE RoomID = ?");
mysqli_stmt_bind_param($img_stmt, "i", $room_id);
mysqli_stmt_execute($img_stmt);
$img_res = mysqli_stmt_get_result($img_stmt);
$images = [];
if ($img_res) {
    while ($img_row = mysqli_fetch_assoc($img_res)) {
        if (!empty($img_row['Imageurl'])) {
            $images[] = $img_row['Imageurl'];
        }
    }
}
mysqli_stmt_close($img_stmt);

if (empty($images)) {
    $images[] = 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=1000&q=85';
}

$hasApprovedBooking = roomHasApprovedBooking($conn, $room_id);
$isAvailable = (strtolower(trim($room['Available'])) === 'yes') && !$hasApprovedBooking;
$isOwner = $currentUserId > 0 && (int)($room['User_ID'] ?? 0) === $currentUserId;

$hasPendingBooking = false;
if ($currentUserId > 0 && !$isOwner) {
    $pStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM bookings WHERE RoomID = ? AND User_ID = ? AND LOWER(TRIM(Status)) = 'pending'");
    mysqli_stmt_bind_param($pStmt, "ii", $room_id, $currentUserId);
    mysqli_stmt_execute($pStmt);
    $pRes = mysqli_stmt_get_result($pStmt);
    $hasPendingBooking = ((int)(mysqli_fetch_assoc($pRes)['cnt'] ?? 0)) > 0;
    mysqli_stmt_close($pStmt);
}

$floorNum = (int)$room['Floor'];
$floorSuffix = 'th';
if ($floorNum % 100 < 11 || $floorNum % 100 > 13) {
    $floorSuffix = match ($floorNum % 10) {
        1 => 'st',
        2 => 'nd',
        3 => 'rd',
        default => 'th'
    };
}
$activePage = 'view.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($room['Title']); ?> | RoomFinder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&family=Fraunces:ital,opsz,wght@0,9..144,400..700;1,9..144,400..600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css?v=<?php echo @filemtime('style.css'); ?>" />
    <link rel="stylesheet" href="view.css?v=<?php echo @filemtime('view.css'); ?>">
</head>

<body>

    <?php include 'navbar.php'; ?>

    <div class="view-page-container">
        <a href="<?php echo $isAdmin ? 'admin.php?tab=rooms' : 'room.php'; ?>" class="back-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            <span><?php echo $isAdmin ? 'Back to Admin Panel' : 'Back to Explore'; ?></span>
        </a>

        <div class="gallery-mosaic <?php echo count($images) > 1 ? 'has-thumbs' : ''; ?>">
            <div class="main-image-box">
                <img id="mainImage" src="<?php echo htmlspecialchars($images[0]); ?>" alt="<?php echo htmlspecialchars($room['Title']); ?>" />
                <span class="badge <?php echo $isAvailable ? 'badge-avail' : 'badge-occupied'; ?>">
                    <?php echo $isAvailable ? 'Available' : 'Booked / Unavailable'; ?>
                </span>
            </div>

            <?php if (count($images) > 1): ?>
                <div class="thumbnail-strip">
                    <?php foreach ($images as $idx => $img): ?>
                        <img src="<?php echo htmlspecialchars($img); ?>" class="thumb-img <?php echo $idx === 0 ? 'active' : ''; ?>" onclick="document.getElementById('mainImage').src = this.src; document.querySelectorAll('.thumb-img').forEach(t=>t.classList.remove('active')); this.classList.add('active');" alt="Room photo <?php echo $idx + 1; ?>" />
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="view-grid">
            <div>
                <div class="title-header">
                    <div class="eyebrow"><?php echo htmlspecialchars($room['RoomType'] . ' - ' . $room['District']); ?></div>
                    <h1><?php echo htmlspecialchars($room['Title']); ?></h1>
                    <p class="location-text">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        <span><?php echo htmlspecialchars($room['Localarea'] . ', ' . $room['District']); ?></span>
                    </p>
                    <?php if (!empty($room['Nearestlandmark'])): ?>
                        <p class="landmark-text">Nearest landmark: <?php echo htmlspecialchars($room['Nearestlandmark']); ?></p>
                    <?php endif; ?>
                </div>

                <div class="section-block">
                    <h3>About this space</h3>
                    <p class="description-text"><?php echo nl2br(htmlspecialchars($room['Description'])); ?></p>
                </div>

                <div class="section-block">
                    <h3>Included amenities</h3>
                    <div class="facility-grid">
                        <?php
                            $feat = array_filter(array_map('trim', explode(',', $room['Facilities'])));
                            foreach ($feat as $f):
                        ?>
                            <div class="facility-chip">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                                <span><?php echo htmlspecialchars($f); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="section-block">
                    <div class="map-head-row">
                        <h3>Location on map</h3>
                        <?php if (isset($room['Latitude'], $room['Longitude']) && is_numeric($room['Latitude']) && is_numeric($room['Longitude'])): ?>
                            <?php
                                $latVal = (float)$room['Latitude'];
                                $lngVal = (float)$room['Longitude'];
                                $googleMapsLink = 'https://www.google.com/maps?q=' . rawurlencode($latVal . ',' . $lngVal);
                                $googleEmbedSrc = 'https://maps.google.com/maps?q=' . rawurlencode($latVal . ',' . $lngVal) . '&z=15&output=embed';
                            ?>
                            <a href="<?php echo htmlspecialchars($googleMapsLink); ?>" target="_blank" rel="noopener noreferrer" class="map-external-link">
                                <span>Open in Google Maps</span>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                                    <polyline points="15 3 21 3 21 9"></polyline>
                                    <line x1="10" y1="14" x2="21" y2="3"></line>
                                </svg>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php if (isset($latVal, $lngVal)): ?>
                        <div class="map-frame-wrap">
                            <iframe
                                src="<?php echo htmlspecialchars($googleEmbedSrc); ?>"
                                title="Google Map showing room location"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                allowfullscreen>
                            </iframe>
                        </div>
                        <p class="map-coords-note">Coordinates: <?php echo htmlspecialchars($latVal . ', ' . $lngVal); ?></p>
                    <?php else: ?>
                        <p class="description-text" style="color: var(--ink-muted);">Exact map coordinates were not provided for this listing.</p>
                    <?php endif; ?>
                </div>

                <div class="section-block">
                    <h3>Listed by</h3>
                    <div class="host-card">
                        <div class="landlord-avatar">
                            <?php
                                $name = $room['OwnerName'] ?? 'User';
                                echo htmlspecialchars(strtoupper(substr($name, 0, 2)));
                            ?>
                        </div>
                        <div class="landlord-text">
                            <h4><?php echo htmlspecialchars($name); ?></h4>
                            <p class="member-meta">Member since <?php echo !empty($room['OwnerJoined']) ? date('M Y', strtotime($room['OwnerJoined'])) : '2026'; ?></p>
                            <div class="landlord-contacts">
                                <?php if (!empty($room['OwnerPhone'])): ?>
                                    <a href="tel:<?php echo htmlspecialchars($room['OwnerPhone']); ?>" class="contact-info">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                        </svg>
                                        <span><?php echo htmlspecialchars($room['OwnerPhone']); ?></span>
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($room['OwnerEmail'])): ?>
                                    <a href="mailto:<?php echo htmlspecialchars($room['OwnerEmail']); ?>" class="contact-info">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                            <polyline points="22,6 12,13 2,6"></polyline>
                                        </svg>
                                        <span><?php echo htmlspecialchars($room['OwnerEmail']); ?></span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <aside>
                <div class="pricing-card">
                    <div class="rent-display">
                        <span class="currency">Rs.</span>
                        <span class="amount"><?php echo number_format($room['Rent']); ?></span>
                        <span class="per-month">/ month</span>
                    </div>

                    <div class="spec-table">
                        <div class="spec-row">
                            <span class="spec-label">Space Type</span>
                            <span class="spec-value"><?php echo htmlspecialchars($room['RoomType']); ?></span>
                        </div>
                        <div class="spec-row">
                            <span class="spec-label">Floor Area</span>
                            <span class="spec-value"><?php echo (int)$room['Size']; ?> sq ft</span>
                        </div>
                        <div class="spec-row">
                            <span class="spec-label">Floor Level</span>
                            <span class="spec-value"><?php echo $floorNum . $floorSuffix; ?> Floor</span>
                        </div>
                        <div class="spec-row">
                            <span class="spec-label">Security Deposit</span>
                            <span class="spec-value">Rs. <?php echo number_format($room['Securitydeposit']); ?></span>
                        </div>
                        <div class="spec-row">
                            <span class="spec-label">Available From</span>
                            <span class="spec-value"><?php echo htmlspecialchars($room['Availablefrom']); ?></span>
                        </div>
                    </div>

                    <?php if ($isAdmin): ?>
                        <form method="POST" action="admin.php?tab=rooms" onsubmit="return confirm('Remove this suspicious listing permanently?');" style="margin:0 0 10px 0;">
                            <input type="hidden" name="remove_suspicious_room" value="1">
                            <input type="hidden" name="room_id" value="<?php echo $room_id; ?>">
                            <button type="submit" class="btn-book-room" style="background: var(--danger); margin-bottom: 0;">Remove Suspicious Listing</button>
                        </form>
                        <a href="admin.php?tab=rooms" class="btn-primary-contact">Back to Admin Panel</a>
                        <div class="status-note pending">
                            Administrator review mode. You can inspect this listing or remove it if suspicious.
                        </div>
                    <?php elseif ($isOwner): ?>
                        <a href="update.php?room_id=<?php echo $room_id; ?>" class="btn-manage-room">Manage This Listing</a>
                        <a href="mybookings.php?tab=received" class="btn-primary-contact">View Booking Requests</a>
                    <?php elseif (!$isAvailable): ?>
                        <button type="button" class="btn-book-room btn-book-disabled" disabled>Room Not Available</button>
                        <div class="status-note occupied">
                            This room has already been booked or marked unavailable and is no longer accepting requests.
                        </div>
                    <?php elseif ($hasPendingBooking): ?>
                        <a href="mybookings.php" class="btn-manage-room">Booking Request Pending</a>
                        <div class="status-note pending">
                            Your booking request is awaiting owner approval. You will be alerted once they respond.
                        </div>
                    <?php else: ?>
                        <a href="book.php?room_id=<?php echo $room_id; ?>" class="btn-book-room">Request to Book</a>
                        <?php if (!empty($room['OwnerPhone'])): ?>
                            <a href="tel:<?php echo htmlspecialchars($room['OwnerPhone']); ?>" class="btn-primary-contact">Call Owner Directly</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>
