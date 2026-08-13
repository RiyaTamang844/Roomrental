<?php
include_once 'conn.php';
include_once 'authGuard.php';

// Fetch top featured available rooms from database
$featured_sql = "SELECT r.*, (SELECT Imageurl FROM image WHERE RoomID = r.RoomID LIMIT 1) AS Imageurl 
                FROM roomdetails r 
                ORDER BY r.RoomID DESC LIMIT 6";
$featured_res = mysqli_query($conn, $featured_sql);
$featured_rooms = [];
if ($featured_res) {
    while ($row = mysqli_fetch_assoc($featured_res)) {
        $featured_rooms[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RoomMate Finder | Find Your Perfect Room & Roommate</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <!-- ================= NAVBAR ================= -->
    <header class="navbar">
        <div class="nav-container">
            <!-- Logo -->
            <a href="index.php" class="logo">
                <span class="logo-icon">⌂</span>
                <span class="logo-room">RoomMate</span>
                <span class="logo-finder">Finder</span>
            </a>

            <!-- Navigation Links -->
            <nav class="nav-links">
                <a href="index.php" class="active">Home</a>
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

    <!-- ================= HERO SECTION ================= -->
    <section class="hero">
        <div class="hero-content">
            <div class="hero-badge">✨ Premium Room Rental Platform</div>
            <h1>
                Find your perfect room
                <span class="gradient-text">—</span>
                and the ideal space
            </h1>
            <p class="hero-description">
                Browse verified room listings by location, budget, room type & facilities across Nepal.
                Seamless, transparent, and direct contact with landlords.
            </p>

            <!-- Mode Toggle Visual -->
            <div class="mode-toggle">
                <button class="mode-btn active" type="button">
                    <span>🏠</span> Stay Alone
                </button>
                <a href="room.php" class="mode-btn" style="text-decoration: none;">
                    <span>👥</span> Browse All Listings
                </a>
            </div>

            <p class="mode-message">
                Browsing all verified rooms — filter and find your next home easily.
            </p>
        </div>
    </section>

    <!-- ================= SEARCH SECTION ================= -->
    <section class="search-wrapper">
        <form action="room.php" method="GET" class="search-box">
            <!-- Location -->
            <div class="search-field">
                <label>📍 LOCATION</label>
                <select name="location">
                    <option value="">All Locations</option>
                    <option value="Kathmandu">Kathmandu</option>
                    <option value="Lalitpur">Lalitpur</option>
                    <option value="Bhaktapur">Bhaktapur</option>
                    <option value="Pokhara">Pokhara</option>
                    <option value="Butwal">Butwal</option>
                    <option value="Biratnagar">Biratnagar</option>
                </select>
            </div>

            <!-- Minimum Price -->
            <div class="search-field">
                <label>💰 MIN PRICE (RS.)</label>
                <input type="number" name="min_price" placeholder="e.g. 5000" min="0">
            </div>

            <!-- Maximum Price -->
            <div class="search-field">
                <label>💰 MAX PRICE (RS.)</label>
                <input type="number" name="max_price" placeholder="e.g. 30000" min="0">
            </div>

            <!-- Room Type -->
            <div class="search-field">
                <label>🛏 ROOM TYPE</label>
                <select name="room_type">
                    <option value="">All Types</option>
                    <option value="Single Room">Single Room</option>
                    <option value="Double Room">Double Room</option>
                    <option value="1BHK Flat">1BHK Flat</option>
                    <option value="2BHK Flat">2BHK Flat</option>
                    <option value="3BHK Flat">3BHK Flat</option>
                    <option value="Studio Apartment">Studio Apartment</option>
                </select>
            </div>

            <!-- Availability -->
            <div class="search-field">
                <label>🗓 AVAILABILITY</label>
                <select name="availability">
                    <option value="">Any</option>
                    <option value="yes">Available</option>
                    <option value="no">Not Available</option>
                </select>
            </div>

            <!-- Search Button -->
            <button type="submit" class="search-btn">
                🔍 Search Rooms
            </button>
        </form>
    </section>

    <!-- ================= FEATURED ROOMS ================= -->
    <section class="featured-section">
        <!-- Heading -->
        <div class="section-header">
            <div>
                <h2>✨ Featured Rooms</h2>
                <p>Top-rated verified rooms available right now</p>
            </div>

            <a href="room.php" class="browse-btn">
                Browse All Rooms →
            </a>
        </div>

        <!-- Room Cards Dynamic Grid -->
        <div class="room-grid">
            <?php if (empty($featured_rooms)): ?>
                <div class="no-rooms-notice">
                    <p>No featured rooms found right now. Check back soon!</p>
                </div>
            <?php else: ?>
                <?php foreach ($featured_rooms as $room): ?>
                    <?php 
                        $imgSrc = !empty($room['Imageurl']) ? htmlspecialchars($room['Imageurl']) : 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80';
                        $isAvailable = strtolower($room['Available']) === 'yes';
                    ?>
                    <div class="room-card">
                        <div class="card-image-wrapper">
                            <img src="<?php echo $imgSrc; ?>" alt="<?php echo htmlspecialchars($room['Title']); ?>" class="card-img" />
                            <div class="card-badges">
                                <span class="badge <?php echo $isAvailable ? 'badge-available' : 'badge-occupied'; ?>">
                                    <?php echo $isAvailable ? '● Available' : '● Occupied'; ?>
                                </span>
                                <span class="badge badge-type">
                                    <?php echo htmlspecialchars($room['RoomType']); ?>
                                </span>
                            </div>
                        </div>

                        <div class="room-content">
                            <div class="card-header">
                                <h3><?php echo htmlspecialchars($room['Title']); ?></h3>
                                <p class="location">
                                    📍 <?php echo htmlspecialchars($room['Localarea'] . ', ' . $room['District']); ?>
                                </p>
                            </div>

                            <div class="facilities-pills">
                                <?php 
                                    $facilities = array_filter(array_map('trim', explode(',', $room['Facilities'])));
                                    $facilitiesCount = 0;
                                    foreach ($facilities as $f): 
                                        if ($facilitiesCount >= 3) break;
                                ?>
                                    <span class="facility-pill"><?php echo htmlspecialchars($f); ?></span>
                                <?php 
                                        $facilitiesCount++;
                                    endforeach; 
                                ?>
                            </div>

                            <div class="card-bottom">
                                <div class="price-tag">
                                    <strong>Rs. <?php echo number_format($room['Rent']); ?></strong>
                                    <span>/ month</span>
                                </div>
                                <a href="view.php?room_id=<?php echo $room['RoomID']; ?>" class="card-view-btn">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- ================= FOOTER ================= -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-brand">
                <a href="index.php" class="logo">
                    <span class="logo-icon">⌂</span>
                    <span class="logo-room">RoomMate</span>
                    <span class="logo-finder">Finder</span>
                </a>
                <p>Simplifying room rental & roommate search across Nepal.</p>
            </div>
            <p class="copyright">
                © <?php echo date('Y'); ?> RoomMate Finder. All Rights Reserved.
            </p>
        </div>
    </footer>

</body>

</html>
