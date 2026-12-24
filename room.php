<?php
include_once 'conn.php';
include_once 'authGuard.php';

if (isAdminSession()) {
    header("Location: admin.php?tab=rooms");
    exit();
}

// Strictly show only available rooms with no approved booking
$whereClauses = [
    "LOWER(TRIM(r.Available)) = 'yes'",
    "NOT EXISTS (SELECT 1 FROM bookings b WHERE b.RoomID = r.RoomID AND LOWER(TRIM(b.Status)) = 'approved')"
];

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
if ($currentUserId > 0) {
    $whereClauses[] = "(r.User_ID IS NULL OR r.User_ID <> $currentUserId)";
}

if (!empty($_GET['location'])) {
    $loc = mysqli_real_escape_string($conn, trim($_GET['location']));
    $whereClauses[] = "(r.District LIKE '%$loc%' OR r.Localarea LIKE '%$loc%')";
}

if (isset($_GET['min_price']) && $_GET['min_price'] !== '' && is_numeric($_GET['min_price'])) {
    $min = (int)$_GET['min_price'];
    $whereClauses[] = "r.Rent >= $min";
}

if (isset($_GET['max_price']) && $_GET['max_price'] !== '' && is_numeric($_GET['max_price'])) {
    $max = (int)$_GET['max_price'];
    $whereClauses[] = "r.Rent <= $max";
}

if (!empty($_GET['room_type'])) {
    $rt = mysqli_real_escape_string($conn, trim($_GET['room_type']));
    $whereClauses[] = "r.RoomType = '$rt'";
}

if (!empty($_GET['facilities']) && is_array($_GET['facilities'])) {
    foreach ($_GET['facilities'] as $fac) {
        $facEsc = mysqli_real_escape_string($conn, trim($fac));
        $whereClauses[] = "r.Facilities LIKE '%$facEsc%'";
    }
}

$orderBy = "ORDER BY r.RoomID DESC";
$sort = $_GET['sort'] ?? '';
if ($sort === 'price_asc') {
    $orderBy = "ORDER BY r.Rent ASC";
} elseif ($sort === 'price_desc') {
    $orderBy = "ORDER BY r.Rent DESC";
}

$sql = "SELECT r.*, i.Imageid, i.Imageurl
        FROM roomdetails r
        LEFT JOIN image i ON r.RoomID = i.RoomID
        WHERE " . implode(" AND ", $whereClauses) . "
        " . $orderBy;

$res = mysqli_query($conn, $sql);
$rooms = [];
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $roomID = $row['RoomID'];
        if (!isset($rooms[$roomID])) {
            $rooms[$roomID] = $row;
            $rooms[$roomID]['Imageurl'] = [];
        }
        if (!empty($row['Imageurl'])) {
            $rooms[$roomID]['Imageurl'][] = $row['Imageurl'];
        }
    }
    $rooms = array_values($rooms);
}

$selectedFacilities = isset($_GET['facilities']) && is_array($_GET['facilities']) ? $_GET['facilities'] : [];
$activePage = 'room.php';
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Explore Rooms | RoomMate Finder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&family=Fraunces:ital,opsz,wght@0,9..144,400..700;1,9..144,400..600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css?v=<?php echo @filemtime('style.css'); ?>" />
    <link rel="stylesheet" href="roomstyle.css?v=<?php echo @filemtime('roomstyle.css'); ?>" />
</head>

<body>

    <?php include 'navbar.php'; ?>

    <section class="explore-header">
        <div class="explore-header-inner">
            <div>
                <div class="eyebrow">Directory</div>
                <h1>Explore open rooms</h1>
                <p>Filter bookable spaces by city, budget, room type, and amenities.</p>
            </div>
            <div class="explore-count-chip">
                <span aria-hidden="true"></span>
                <?php echo count($rooms); ?> <?php echo count($rooms) === 1 ? 'open room' : 'open rooms'; ?>
            </div>
        </div>
    </section>

    <div class="page-container">
        <form action="room.php" method="GET" class="filters-container">
            <div class="filter-head">
                <div class="left">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                    </svg>
                    <span>Refine Search</span>
                </div>
                <a href="room.php" class="right">Reset</a>
            </div>

            <div class="filter-group">
                <label for="filter-loc">Location</label>
                <select id="filter-loc" name="location">
                    <option value="">All Locations</option>
                    <?php
                        $locations = ["Kathmandu", "Lalitpur", "Bhaktapur", "Pokhara", "Butwal", "Biratnagar"];
                        $selectedLoc = $_GET['location'] ?? '';
                        foreach ($locations as $loc):
                    ?>
                        <option value="<?php echo $loc; ?>" <?php echo $selectedLoc === $loc ? 'selected' : ''; ?>>
                            <?php echo $loc; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label>Monthly Budget (Rs.)</label>
                <div class="price-range">
                    <div class="price-input">
                        <input type="number" name="min_price" placeholder="Min" value="<?php echo htmlspecialchars($_GET['min_price'] ?? ''); ?>" min="0" />
                    </div>
                    <span class="separator">&ndash;</span>
                    <div class="price-input">
                        <input type="number" name="max_price" placeholder="Max" value="<?php echo htmlspecialchars($_GET['max_price'] ?? ''); ?>" min="0" />
                    </div>
                </div>
            </div>

            <div class="filter-group">
                <label for="filter-type">Space Type</label>
                <select id="filter-type" name="room_type">
                    <option value="">All Types</option>
                    <?php
                        $types = ["Single Room", "Double Room", "1BHK Flat", "2BHK Flat", "3BHK Flat", "Shared Room", "Studio Apartment"];
                        $selectedType = $_GET['room_type'] ?? '';
                        foreach ($types as $t):
                    ?>
                        <option value="<?php echo $t; ?>" <?php echo $selectedType === $t ? 'selected' : ''; ?>>
                            <?php echo $t; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label>Amenities</label>
                <div class="checkbox-list">
                    <?php
                        $facList = ["WiFi", "24/7 Water", "Electricity", "Parking", "Kitchen", "Attached Bathroom"];
                        foreach ($facList as $fac):
                            $checked = in_array($fac, $selectedFacilities, true) ? 'checked' : '';
                    ?>
                        <label class="check-item">
                            <input type="checkbox" name="facilities[]" value="<?php echo $fac; ?>" <?php echo $checked; ?> />
                            <span><?php echo $fac; ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="filter-group">
                <label for="filter-sort">Sort Order</label>
                <select id="filter-sort" name="sort">
                    <option value="">Newest First</option>
                    <option value="price_asc" <?php echo ($sort === 'price_asc') ? 'selected' : ''; ?>>Price: Low to High</option>
                    <option value="price_desc" <?php echo ($sort === 'price_desc') ? 'selected' : ''; ?>>Price: High to Low</option>
                </select>
            </div>

            <button type="submit" class="apply-filter-btn">Apply Filters</button>
        </form>

        <div class="roomContainer">
            <?php if (empty($rooms)): ?>
                <div class="no-results">
                    <div class="no-results-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </div>
                    <h3>No open rooms match</h3>
                    <p>Try widening your budget, selecting another location, or clearing some amenity filters.</p>
                    <a href="room.php" class="empty-reset-link">Reset All Filters</a>
                </div>
            <?php else: ?>
                <div class="cards-grid">
                    <?php foreach ($rooms as $room): ?>
                        <?php
                            $firstImg = !empty($room['Imageurl'][0])
                                ? htmlspecialchars($room['Imageurl'][0])
                                : 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80';
                        ?>
                        <article class="room-card">
                            <div class="room-card-media">
                                <img src="<?php echo $firstImg; ?>" alt="<?php echo htmlspecialchars($room['Title']); ?>" class="room-card-img" />
                                <div class="card-badges">
                                    <span class="badge badge-avail">Open</span>
                                    <span class="badge badge-type"><?php echo htmlspecialchars($room['RoomType']); ?></span>
                                </div>
                            </div>

                            <div class="room-content">
                                <div class="card-meta-line">
                                    <span><?php echo htmlspecialchars($room['District']); ?></span>
                                    <span><?php echo (int)$room['Size']; ?> sq ft</span>
                                </div>
                                <h3><?php echo htmlspecialchars($room['Title']); ?></h3>

                                <p class="location">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                        <circle cx="12" cy="10" r="3"></circle>
                                    </svg>
                                    <span><?php echo htmlspecialchars($room['Localarea'] . ', ' . $room['District']); ?></span>
                                </p>

                                <div class="facilities-pills">
                                    <?php
                                        $feat = array_filter(array_map('trim', explode(',', $room['Facilities'])));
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
                                        <strong>Rs. <?php echo number_format($room['Rent']); ?></strong>
                                        <span>/ mo</span>
                                    </div>
                                    <a href="<?php echo BASEURL . "view.php?room_id=" . (int)$room['RoomID']; ?>" class="listing-detail-link">
                                        <span>Details</span>
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <line x1="5" y1="12" x2="19" y2="12"></line>
                                            <polyline points="12 5 19 12 12 19"></polyline>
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
