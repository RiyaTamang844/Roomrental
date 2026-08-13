<?php
include_once 'conn.php';
include_once 'authGuard.php';

// Build dynamic WHERE clause based on GET filters
$whereClauses = [];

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

if (!empty($_GET['availability'])) {
    $avail = mysqli_real_escape_string($conn, trim($_GET['availability']));
    $whereClauses[] = "r.Available = '$avail'";
}

if (!empty($_GET['facilities']) && is_array($_GET['facilities'])) {
    foreach ($_GET['facilities'] as $fac) {
        $facEsc = mysqli_real_escape_string($conn, trim($fac));
        $whereClauses[] = "r.Facilities LIKE '%$facEsc%'";
    }
}

// Sorting logic
$orderBy = "ORDER BY r.RoomID DESC";
$sort = $_GET['sort'] ?? '';
if ($sort === 'price_asc') {
    $orderBy = "ORDER BY r.Rent ASC";
} elseif ($sort === 'price_desc') {
    $orderBy = "ORDER BY r.Rent DESC";
}

$sql = "SELECT r.*, i.Imageid, i.Imageurl 
        FROM roomdetails r 
        LEFT JOIN image i ON r.RoomID = i.RoomID";

if (!empty($whereClauses)) {
    $sql .= " WHERE " . implode(" AND ", $whereClauses);
}

$sql .= " " . $orderBy;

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

// Helper function to check selected facilities
$selectedFacilities = isset($_GET['facilities']) && is_array($_GET['facilities']) ? $_GET['facilities'] : [];
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Find Rooms | RoomMate Finder</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="roomstyle.css" />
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
                <a href="room.php" class="active">Find Rooms</a>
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

    <!-- ================= HERO SECTION ================= -->
    <div class="hero-section">
        <h2>Find Your Ideal Room</h2>
        <p>Filter by location, price range, room type, facilities & availability</p>
    </div>

    <!-- ================= MAIN LAYOUT ================= -->
    <div class="page-container">
        <!-- FILTER SIDEBAR -->
        <form action="room.php" method="GET" class="filters-container">
            <div class="filter-head">
                <div class="left">🔍 Filters</div>
                <a href="room.php" class="right">Reset all</a>
            </div>

            <!-- Locations -->
            <div class="filter-group">
                <label>Location</label>
                <select name="location">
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

            <!-- Price Range -->
            <div class="filter-group">
                <label>Price Range (Rs. / month)</label>
                <div class="price-range">
                    <div class="price-input">
                        <input type="number" name="min_price" placeholder="Min" value="<?php echo htmlspecialchars($_GET['min_price'] ?? ''); ?>" min="0" />
                    </div>
                    <span class="separator">—</span>
                    <div class="price-input">
                        <input type="number" name="max_price" placeholder="Max" value="<?php echo htmlspecialchars($_GET['max_price'] ?? ''); ?>" min="0" />
                    </div>
                </div>
            </div>

            <!-- Room Type -->
            <div class="filter-group">
                <label>Room Types</label>
                <select name="room_type">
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

            <!-- Availability Status -->
            <div class="filter-group">
                <label>Availability</label>
                <select name="availability">
                    <option value="">Any Status</option>
                    <option value="yes" <?php echo (($_GET['availability'] ?? '') === 'yes') ? 'selected' : ''; ?>>Available</option>
                    <option value="no" <?php echo (($_GET['availability'] ?? '') === 'no') ? 'selected' : ''; ?>>Not Available</option>
                </select>
            </div>

            <!-- Facilities -->
            <div class="filter-group">
                <label>Facilities</label>
                <div class="checkbox-list">
                    <?php 
                        $facList = ["WiFi", "24/7 Water", "Electricity", "Parking", "Kitchen", "Attached Bathroom"];
                        foreach ($facList as $fac):
                            $checked = in_array($fac, $selectedFacilities) ? 'checked' : '';
                    ?>
                        <label class="check-item">
                            <input type="checkbox" name="facilities[]" value="<?php echo $fac; ?>" <?php echo $checked; ?> />
                            <span><?php echo $fac; ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Sort By -->
            <div class="filter-group">
                <label>Sort By</label>
                <select name="sort">
                    <option value="">Newest Listings</option>
                    <option value="price_asc" <?php echo ($sort === 'price_asc') ? 'selected' : ''; ?>>Price: Low → High</option>
                    <option value="price_desc" <?php echo ($sort === 'price_desc') ? 'selected' : ''; ?>>Price: High → Low</option>
                </select>
            </div>

            <button type="submit" class="apply-filter-btn">Apply Filters</button>
        </form>

        <!-- ROOM CARDS CONTAINER -->
        <div class="roomContainer">
            <div class="results-header">
                <h3>Available Listings (<?php echo count($rooms); ?>)</h3>
            </div>

            <?php if (empty($rooms)): ?>
                <div class="no-results">
                    <div class="no-results-icon">🏠</div>
                    <h3>No rooms match your filter criteria</h3>
                    <p>Try adjusting your location, price range, or facilities to see more options.</p>
                    <a href="room.php" class="reset-link">Reset Filters</a>
                </div>
            <?php else: ?>
                <div class="cards-grid">
                    <?php foreach ($rooms as $room): ?>
                        <?php 
                            $isAvailable = strtolower($room['Available']) === 'yes';
                            $firstImg = !empty($room['Imageurl'][0]) ? htmlspecialchars($room['Imageurl'][0]) : 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80';
                        ?>
                        <div class="room-card">
                            <div class="card-image-box">
                                <img src="<?php echo $firstImg; ?>" alt="<?php echo htmlspecialchars($room['Title']); ?>" />
                                <div class="badge-overlay">
                                    <span class="badge <?php echo $isAvailable ? 'badge-avail' : 'badge-occupied'; ?>">
                                        <?php echo $isAvailable ? '● Available' : '● Occupied'; ?>
                                    </span>
                                    <span class="badge badge-type">
                                        <?php echo htmlspecialchars($room['RoomType']); ?>
                                    </span>
                                </div>
                            </div>

                            <div class="room-content">
                                <h3 class="room-title">
                                    <?php echo htmlspecialchars($room['Title']); ?>
                                </h3>

                                <p class="room-location">
                                    📍 <?php echo htmlspecialchars($room['Localarea'] . ', ' . $room['District']); ?>
                                </p>

                                <div class="price-row">
                                    <span class="price-amount">Rs. <?php echo number_format($room['Rent']); ?></span>
                                    <span class="price-period">/ month</span>
                                </div>

                                <div class="rating-strip">
                                    <span class="stars">★★★★★</span>
                                    <span class="score">4.8 (Verified)</span>
                                </div>

                                <div class="features-list">
                                    <?php 
                                        $feat = array_filter(array_map('trim', explode(',', $room['Facilities'])));
                                        foreach ($feat as $f):
                                    ?>
                                        <span class="feature-tag"><?php echo htmlspecialchars($f); ?></span>
                                    <?php endforeach; ?>
                                </div>

                                <div class="card-footer-btn">
                                    <a href="<?php echo BASEURL . "view.php?room_id=" . $room['RoomID']; ?>" class="details-btn">
                                        View Details →
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>