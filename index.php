<?php
include_once 'conn.php';
include_once 'authGuard.php';

if (isAdminSession()) {
    header("Location: admin.php");
    exit();
}

$openRoomCount = 0;
$memberCount = 0;
$cntRes = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM roomdetails r WHERE LOWER(TRIM(r.Available)) = 'yes' AND NOT EXISTS (SELECT 1 FROM bookings b WHERE b.RoomID = r.RoomID AND LOWER(TRIM(b.Status)) = 'approved')");
if ($cntRes) { $openRoomCount = (int)(mysqli_fetch_assoc($cntRes)['cnt'] ?? 0); }
$memRes = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM users");
if ($memRes) { $memberCount = (int)(mysqli_fetch_assoc($memRes)['cnt'] ?? 0); }

$activeDistrict = trim($_GET['district'] ?? '');
$allowedDistricts = ['Kathmandu', 'Lalitpur', 'Bhaktapur', 'Pokhara', 'Butwal', 'Biratnagar'];
if (!in_array($activeDistrict, $allowedDistricts, true)) {
    $activeDistrict = '';
}

$districtFilterSql = '';
if ($activeDistrict !== '') {
    $esc = mysqli_real_escape_string($conn, $activeDistrict);
    $districtFilterSql = " AND r.District = '$esc'";
}

$featured_sql = "SELECT r.*, (SELECT Imageurl FROM image WHERE RoomID = r.RoomID LIMIT 1) AS Imageurl
                FROM roomdetails r
                WHERE LOWER(TRIM(r.Available)) = 'yes'
                  AND NOT EXISTS (
                      SELECT 1 FROM bookings b
                      WHERE b.RoomID = r.RoomID AND LOWER(TRIM(b.Status)) = 'approved'
                  )$districtFilterSql
                ORDER BY r.RoomID DESC
                LIMIT 6";
$featured_res = mysqli_query($conn, $featured_sql);
$featured_rooms = [];
if ($featured_res) {
    while ($row = mysqli_fetch_assoc($featured_res)) {
        $featured_rooms[] = $row;
    }
}

$heroRoom = $featured_rooms[0] ?? null;
$heroPhoto = 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=1000&q=85';
if ($heroRoom && !empty($heroRoom['Imageurl'])) {
    $heroPhoto = $heroRoom['Imageurl'];
}

$activePage = 'index.php';
$styleVer = @filemtime('style.css') ?: time();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RoomFinder | Thoughtful Spaces for Everyday Living</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&family=Fraunces:ital,opsz,wght@0,9..144,400..700;1,9..144,400..600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css?v=<?php echo $styleVer; ?>">
</head>

<body>

    <?php include 'navbar.php'; ?>

    <section class="hero-split-wrap">
        <div class="hero-split">
            <div class="hero-copy">
                <div class="eyebrow eyebrow-light">Direct Room Rentals Across Nepal</div>
                <h1>Thoughtful spaces for <em>everyday</em> living.</h1>
                <p class="hero-description">
                    One unified membership lets you rent an open room when you need a home, or list a spare space you have available — with instant owner notifications and zero double-booking.
                </p>
                <div class="hero-actions">
                    <?php if (isAdminSession()): ?>
                        <a href="admin.php" class="hero-explore-link">Open Admin Panel</a>
                    <?php else: ?>
                        <a href="room.php" class="hero-explore-link">Explore Open Rooms</a>
                        <a href="addroom.php" class="hero-list-link">List Your Room</a>
                    <?php endif; ?>
                </div>
                <div class="hero-metrics">
                    <div class="hero-metric">
                        <strong><?php echo $openRoomCount; ?></strong>
                        <span>Open Now</span>
                    </div>
                    <div class="hero-metric">
                        <strong><?php echo $memberCount; ?></strong>
                        <span>Members</span>
                    </div>
                    <div class="hero-metric">
                        <strong>1-Click</strong>
                        <span>Owner Approval</span>
                    </div>
                </div>
            </div>

            <div class="hero-visual">
                <div class="hero-photo-frame">
                    <img src="<?php echo htmlspecialchars($heroPhoto); ?>" alt="<?php echo htmlspecialchars($heroRoom['Title'] ?? 'Featured living space'); ?>" />
                </div>
                <?php if ($heroRoom): ?>
                    <a href="view.php?room_id=<?php echo (int)$heroRoom['RoomID']; ?>" class="hero-floating-card">
                        <div class="hero-float-top">
                            <span class="live-pill">Available</span>
                            <span class="hero-float-type"><?php echo htmlspecialchars($heroRoom['RoomType']); ?></span>
                        </div>
                        <h3><?php echo htmlspecialchars($heroRoom['Title']); ?></h3>
                        <div class="hero-float-bottom">
                            <span class="hero-float-loc"><?php echo htmlspecialchars($heroRoom['Localarea'] . ', ' . $heroRoom['District']); ?></span>
                            <span class="hero-float-price">Rs. <?php echo number_format($heroRoom['Rent']); ?>/mo</span>
                        </div>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="search-bar-band">
        <div class="search-bar-inner">
            <form action="room.php" method="GET" class="search-box">
                <div class="search-field">
                    <label for="search-location">Location</label>
                    <select id="search-location" name="location">
                        <option value="">Anywhere in Nepal</option>
                        <?php foreach ($allowedDistricts as $dist): ?>
                            <option value="<?php echo $dist; ?>"><?php echo $dist; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="search-field">
                    <label for="search-min">Min Budget</label>
                    <input id="search-min" type="number" name="min_price" placeholder="Rs. 5,000" min="0">
                </div>

                <div class="search-field">
                    <label for="search-max">Max Budget</label>
                    <input id="search-max" type="number" name="max_price" placeholder="Rs. 30,000" min="0">
                </div>

                <div class="search-field">
                    <label for="search-type">Space Type</label>
                    <select id="search-type" name="room_type">
                        <option value="">All room types</option>
                        <option value="Single Room">Single Room</option>
                        <option value="Double Room">Double Room</option>
                        <option value="Shared Room">Shared Room</option>
                        <option value="1BHK Flat">1BHK Flat</option>
                        <option value="2BHK Flat">2BHK Flat</option>
                        <option value="3BHK Flat">3BHK Flat</option>
                        <option value="Studio Apartment">Studio Apartment</option>
                    </select>
                </div>

                <div class="search-submit-wrap">
                    <button type="submit" class="search-submit-btn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <span>Find Rooms</span>
                    </button>
                </div>
            </form>
        </div>
    </section>

    <section class="section-shell">
        <div class="section-header-row">
            <div>
                <div class="eyebrow">Curated Listings</div>
                <h2>Open spaces ready to book</h2>
                <p class="section-sub">Booked rooms are automatically hidden the moment an owner approves a request.</p>
            </div>
            <a href="room.php" class="section-browse-link">
                <span>Browse All Listings</span>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>

        <div class="district-chips">
            <a href="index.php" class="district-chip <?php echo $activeDistrict === '' ? 'active' : ''; ?>">All Cities</a>
            <?php foreach ($allowedDistricts as $dist): ?>
                <a href="index.php?district=<?php echo urlencode($dist); ?>" class="district-chip <?php echo $activeDistrict === $dist ? 'active' : ''; ?>">
                    <?php echo $dist; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="room-grid">
            <?php if (empty($featured_rooms)): ?>
                <div class="no-rooms-notice">
                    <h3>No open rooms found<?php echo $activeDistrict ? ' in ' . htmlspecialchars($activeDistrict) : ''; ?></h3>
                    <p>Try selecting another city, check back soon, or publish an available room of your own.</p>
                </div>
            <?php else: ?>
                <?php foreach ($featured_rooms as $room): ?>
                    <?php
                        $imgSrc = !empty($room['Imageurl'])
                            ? htmlspecialchars($room['Imageurl'])
                            : 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80';
                    ?>
                    <article class="room-card">
                        <div class="room-card-media">
                            <img src="<?php echo $imgSrc; ?>" alt="<?php echo htmlspecialchars($room['Title']); ?>" class="room-card-img" />
                            <div class="card-badges">
                                <span class="badge badge-available">Open</span>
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
                                    $facilities = array_filter(array_map('trim', explode(',', $room['Facilities'])));
                                    $shown = 0;
                                    foreach ($facilities as $f):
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
                                <a href="view.php?room_id=<?php echo (int)$room['RoomID']; ?>" class="listing-detail-link">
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
            <?php endif; ?>
        </div>
    </section>

    <section class="dual-band">
        <div class="dual-panel dark">
            <div>
                <div class="eyebrow eyebrow-light">For Hosts</div>
                <h2>Have a spare room to share?</h2>
                <p>Publish photos, rent, and amenities in minutes. Receive instant alerts when someone requests your room and approve with a single click.</p>
            </div>
            <a href="addroom.php" class="host-panel-link">List a Room Now</a>
        </div>

        <div class="dual-panel gold">
            <div>
                <div class="eyebrow" style="color: var(--olive-900);">For Renters</div>
                <h2>Looking for your next place?</h2>
                <p>Filter strictly open, unbooked rooms by city, budget, and facilities. Send a request directly to the owner and track status live.</p>
            </div>
            <a href="room.php" class="renter-panel-link">Browse Open Rooms</a>
        </div>
    </section>

    <section class="steps-band">
        <div class="section-shell">
            <div class="section-header-row" style="margin-bottom: 36px;">
                <div>
                    <div class="eyebrow">How It Works</div>
                    <h2>Simple from discovery to move-in</h2>
                </div>
            </div>
            <div class="steps-grid">
                <div class="step-item">
                    <div class="step-num">01</div>
                    <h3>Browse or list with one account</h3>
                    <p>Every user can both search for an open room and publish their own available room whenever they need.</p>
                </div>
                <div class="step-item">
                    <div class="step-num">02</div>
                    <h3>Instant notification to the owner</h3>
                    <p>Submitting a booking request immediately alerts the owner user with move-in date, phone, and message details.</p>
                </div>
                <div class="step-item">
                    <div class="step-num">03</div>
                    <h3>Approve once, reserved for good</h3>
                    <p>When approved, the room automatically disappears from the main page so no other user can double-book it.</p>
                </div>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>

</body>
</html>
