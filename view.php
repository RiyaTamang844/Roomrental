<?php
include_once 'conn.php';
include_once 'authGuard.php';

if (!isset($_GET['room_id']) || empty($_GET['room_id'])) {
    header("Location: room.php");
    exit();
}

$room_id = (int)$_GET['room_id'];


$sql = "SELECT r.*, u.Full_Name AS LandlordName, u.Email AS LandlordEmail, u.Phone AS LandlordPhone, u.Registration_Date AS LandlordJoined
        FROM roomdetails r
        LEFT JOIN users u ON r.User_ID = u.User_ID
        WHERE r.RoomID = $room_id";

$res = mysqli_query($conn, $sql);

if (!$res || mysqli_num_rows($res) === 0) {
    header("Location: room.php");
    exit();
}

$room = mysqli_fetch_assoc($res);


$img_sql = "SELECT Imageurl FROM image WHERE RoomID = $room_id";
$img_res = mysqli_query($conn, $img_sql);
$images = [];
if ($img_res) {
    while ($img_row = mysqli_fetch_assoc($img_res)) {
        if (!empty($img_row['Imageurl'])) {
            $images[] = $img_row['Imageurl'];
        }
    }
}

if (empty($images)) {
    $images[] = 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80';
}

$isAvailable = strtolower($room['Available']) === 'yes';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($room['Title']); ?> | RoomMate Finder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css" />
    <link rel="stylesheet" href="view.css">
    <style>
    a.btn-book-room {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;

        width: 100% !important;
        min-height: 58px !important;
        padding: 14px 20px !important;
        margin: 20px 0 12px 0 !important;

        background-color: #4f46e5 !important;
        color: white !important;

        border: none !important;
        border-radius: 12px !important;

        font-family: 'Plus Jakarta Sans', sans-serif !important;
        font-size: 16px !important;
        font-weight: 800 !important;

        text-decoration: none !important;
        box-sizing: border-box !important;
        cursor: pointer !important;

        transition: background-color 0.2s ease,
                    transform 0.2s ease !important;
    }

    a.btn-book-room:hover {
        background-color: #4338ca !important;
        color: white !important;
        text-decoration: none !important;
        transform: translateY(-2px);
    }

    button.btn-book-room {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;

        width: 100% !important;
        min-height: 58px !important;
        padding: 14px 20px !important;
        margin: 20px 0 12px 0 !important;

        background-color: #d1d5db !important;
        color: #6b7280 !important;

        border: none !important;
        border-radius: 12px !important;
        font-weight: 800 !important;
        cursor: not-allowed !important;
    }
</style>
    
</head>

<body>
  
    <header class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">
                <span class="logo-room">RoomMate</span>
                <span class="logo-finder">Finder</span>
            </a>

            <nav class="nav-links">
                <a href="index.php">Home</a>
                <a href="room.php" class="active">Find Rooms</a>
                <a href="addroom.php">Add Room</a>
                <a href="update.php">Manage Rooms</a>
                <a href="mybookings.php">My Bookings</a>
                <?php if (isset($_SESSION['user_type']) && strtolower(trim($_SESSION['user_type'])) === 'admin'): ?>
                    <a href="admin.php" style="color: #4f46e5; font-weight: 800;">Admin Panel</a>
                <?php endif; ?>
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

    <div class="view-page-container">
        <a href="room.php" class="back-link">← Back to Room Search</a>

        <div class="view-grid">
          
            <div class="left-details">
        
                <div class="gallery-wrapper">
                    <div class="main-image-box">
                        <img id="mainImage" src="<?php echo htmlspecialchars($images[0]); ?>" alt="<?php echo htmlspecialchars($room['Title']); ?>" />
                        <span class="badge <?php echo $isAvailable ? 'badge-avail' : 'badge-occupied'; ?>">
                            <?php echo $isAvailable ? '● Available' : '● Occupied'; ?>
                        </span>
                    </div>

                    <?php if (count($images) > 1): ?>
                        <div class="thumbnail-strip">
                            <?php foreach ($images as $idx => $img): ?>
                                <img src="<?php echo htmlspecialchars($img); ?>" class="thumb-img <?php echo $idx === 0 ? 'active' : ''; ?>" onclick="document.getElementById('mainImage').src = this.src; document.querySelectorAll('.thumb-img').forEach(t=>t.classList.remove('active')); this.classList.add('active');" alt="Thumbnail" />
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="detail-card">
                    <div class="title-header">
                        <h2><?php echo htmlspecialchars($room['Title']); ?></h2>
                        <p class="location-text"> <?php echo htmlspecialchars($room['Localarea'] . ', ' . $room['District']); ?></p>
                        <?php if (!empty($room['Nearestlandmark'])): ?>
                            <p class="landmark-text">Landmark: <?php echo htmlspecialchars($room['Nearestlandmark']); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="section-block">
                        <h3>Description</h3>
                        <p class="description-text">
                            <?php echo nl2br(htmlspecialchars($room['Description'])); ?>
                        </p>
                    </div>

                    <div class="section-block">
                        <h3>Facilities Available</h3>
                        <div class="facility-chips">
                            <?php 
                                $feat = array_filter(array_map('trim', explode(',', $room['Facilities'])));
                                foreach ($feat as $f):
                            ?>
                                <span class="facility-chip">✓ <?php echo htmlspecialchars($f); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="section-block landlord-card">
                        <h3>Property Owner Details</h3>
                        <div class="landlord-info">
                            <div class="landlord-avatar">
                                <?php 
                                    $name = $room['LandlordName'] ?? 'Owner';
                                    $initials = strtoupper(substr($name, 0, 2));
                                    echo $initials;
                                ?>
                            </div>
                            <div class="landlord-text">
                                <h4><?php echo htmlspecialchars($name); ?></h4>
                                <p>Member since: <?php echo !empty($room['LandlordJoined']) ? date('M Y', strtotime($room['LandlordJoined'])) : '2026'; ?></p>
                                <p class="contact-info"> <?php echo htmlspecialchars($room['LandlordPhone'] ?? '+977-9803114478'); ?></p>
                                <p class="contact-info"> <?php echo htmlspecialchars($room['LandlordEmail'] ?? 'contact@roommate.com'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="right-sidebar">
                <div class="pricing-card">
                    <div class="rent-display">
                        <span class="currency">Rs.</span>
                        <span class="amount"><?php echo number_format($room['Rent']); ?></span>
                        <span class="per-month">/ month</span>
                    </div>

                    <div class="spec-table">
                        <div class="spec-row">
                            <span class="spec-label">Room Type</span>
                            <span class="spec-value"><?php echo htmlspecialchars($room['RoomType']); ?></span>
                        </div>
                        <div class="spec-row">
                            <span class="spec-label">Approx Size</span>
                            <span class="spec-value"><?php echo (int)$room['Size']; ?> sq ft</span>
                        </div>
                        <div class="spec-row">
                            <span class="spec-label">Floor Level</span>
                            <span class="spec-value"><?php echo (int)$room['Floor']; ?><?php echo ($room['Floor'] == 1) ? 'st' : (($room['Floor'] == 2) ? 'nd' : (($room['Floor'] == 3) ? 'rd' : 'th')); ?> Floor</span>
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

                    <a href="tel:<?php echo htmlspecialchars($room['LandlordPhone'] ?? '+9779803114478'); ?>" class="btn-primary-contact">
                         Call Landlord Now
                    </a>

                    <?php if ($isAvailable): ?>
                        <a href="book.php?room_id=<?php echo $room_id; ?>" class="btn-book-room">
                             Book This Room
                        </a>
                       <?php else: ?>
                            <button type="button" class="btn-book-room" disabled>
                                Room Not Available
                            </button>
                        <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>