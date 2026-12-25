<?php
include_once 'conn.php';
include_once 'authGuard.php';

if (isAdminSession()) {
    header("Location: admin.php");
    exit();
}

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit_add_room'])) {
    $title = trim($_POST['Title'] ?? '');
    $localarea = trim($_POST['Localarea'] ?? '');
    $district = trim($_POST['District'] ?? '');
    $nearestLandmark = trim($_POST['Nearestlandmark'] ?? '');
    $rent = (int)($_POST['Rent'] ?? 0);
    $roomType = trim($_POST['RoomType'] ?? '');
    $available = trim($_POST['Available'] ?? 'yes') === 'no' ? 'no' : 'yes';
    $description = trim($_POST['Description'] ?? 'Clean and spacious room with modern amenities.');
    $size = (int)($_POST['Size'] ?? 400);
    $floor = (int)($_POST['Floor'] ?? 1);
    $securityDeposit = isset($_POST['Securitydeposit']) && $_POST['Securitydeposit'] !== ''
        ? (int)$_POST['Securitydeposit']
        : ($rent * 2);
    $availableFrom = trim($_POST['Availablefrom'] ?? 'Immediate');
    if ($availableFrom === '') {
        $availableFrom = 'Immediate';
    }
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
    $userId = (int)($_SESSION['user_id'] ?? 0);

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO roomdetails (User_ID, Title, Description, Facilities, Rent, RoomType, Size, Floor, Securitydeposit, Availablefrom, Available, Latitude, Longitude, District, Localarea, Nearestlandmark)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    if ($stmt) {
        mysqli_stmt_bind_param(
            $stmt,
            "isssisiiissddsss",
            $userId,
            $title,
            $description,
            $facilitiesStr,
            $rent,
            $roomType,
            $size,
            $floor,
            $securityDeposit,
            $availableFrom,
            $available,
            $latitude,
            $longitude,
            $district,
            $localarea,
            $nearestLandmark
        );

        if (mysqli_stmt_execute($stmt)) {
            $roomId = (int)mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            $imageUrl = "https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80";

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
                        $imageUrl = BASEURL . $destPath;
                    }
                }
            } elseif (!empty($_POST['Imageurl'])) {
                $imageUrl = trim($_POST['Imageurl']);
            }

            $imgStmt = mysqli_prepare($conn, "INSERT INTO image (RoomID, Imageurl) VALUES (?, ?)");
            mysqli_stmt_bind_param($imgStmt, "is", $roomId, $imageUrl);
            mysqli_stmt_execute($imgStmt);
            mysqli_stmt_close($imgStmt);

            header("Location: view.php?room_id=" . $roomId);
            exit();
        } else {
            $message = "Error adding room: " . mysqli_error($conn);
            $messageType = "error";
            mysqli_stmt_close($stmt);
        }
    } else {
        $message = "Database error: " . mysqli_error($conn);
        $messageType = "error";
    }
}

$activePage = 'addroom.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Room | RoomFinder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&family=Fraunces:ital,opsz,wght@0,9..144,400..700;1,9..144,400..600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css?v=<?php echo @filemtime('style.css'); ?>">
    <link rel="stylesheet" href="addroom.css?v=<?php echo @filemtime('addroom.css'); ?>">
</head>

<body>

    <?php include 'navbar.php'; ?>

    <main class="page">
        <div class="page-heading">
            <div>
                <div class="eyebrow">Host Studio</div>
                <h1>List a new room</h1>
                <p>Have a spare space available? Publish it so members can discover and request to book it.</p>
            </div>
            <a href="room.php" class="back-btn">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Back to Rooms</span>
            </a>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert-box <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <section class="form-card">
            <div class="form-title">
                <div class="title-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 10.5L12 3l9 7.5"></path>
                        <path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"></path>
                    </svg>
                </div>
                <div>
                    <h2>Room Details</h2>
                    <p>Provide accurate details and a clear photo to attract genuine renters.</p>
                </div>
            </div>

            <form action="addroom.php" method="POST" enctype="multipart/form-data">
                <div class="form-section-label">01 &mdash; Basics &amp; Location</div>
                <div class="form-group full">
                    <label for="title">Room Title *</label>
                    <input type="text" id="title" name="Title" placeholder="e.g. Modern 1BHK Apartment near Putalisadak" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="localarea">Local Area *</label>
                        <input type="text" id="localarea" name="Localarea" placeholder="e.g. Putalisadak" required>
                    </div>

                    <div class="form-group">
                        <label for="district">District *</label>
                        <select id="district" name="District" required>
                            <option value="">Select District</option>
                            <option value="Kathmandu">Kathmandu</option>
                            <option value="Lalitpur">Lalitpur</option>
                            <option value="Bhaktapur">Bhaktapur</option>
                            <option value="Pokhara">Pokhara</option>
                            <option value="Chitwan">Chitwan</option>
                            <option value="Dharan">Dharan</option>
                            <option value="Butwal">Butwal</option>
                            <option value="Biratnagar">Biratnagar</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="landmark">Nearest Landmark</label>
                        <input type="text" id="landmark" name="Nearestlandmark" placeholder="e.g. Near Shanker Dev Campus">
                    </div>

                    <div class="form-group">
                        <label for="availablefrom">Available From</label>
                        <input type="text" id="availablefrom" name="Availablefrom" placeholder="e.g. Immediate or 2026-09-01" value="Immediate">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="latitude">Latitude (Optional)</label>
                        <input type="number" id="latitude" name="Latitude" step="any" min="-90" max="90" placeholder="e.g. 27.7172">
                    </div>

                    <div class="form-group">
                        <label for="longitude">Longitude (Optional)</label>
                        <input type="number" id="longitude" name="Longitude" step="any" min="-180" max="180" placeholder="e.g. 85.3240">
                    </div>
                </div>

                <div class="form-section-label">02 &mdash; Pricing &amp; Specifications</div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="rent">Monthly Rent (Rs.) *</label>
                        <input type="number" id="rent" name="Rent" placeholder="e.g. 18000" min="0" required>
                    </div>

                    <div class="form-group">
                        <label for="roomtype">Room Type *</label>
                        <select id="roomtype" name="RoomType" required>
                            <option value="">Select Room Type</option>
                            <option value="Single Room">Single Room</option>
                            <option value="Double Room">Double Room</option>
                            <option value="Shared Room">Shared Room</option>
                            <option value="1BHK Flat">1BHK Flat</option>
                            <option value="2BHK Flat">2BHK Flat</option>
                            <option value="3BHK Flat">3BHK Flat</option>
                            <option value="Studio Apartment">Studio Apartment</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="size">Size (sq ft)</label>
                        <input type="number" id="size" name="Size" placeholder="e.g. 500" value="500" min="0">
                    </div>
                    <div class="form-group">
                        <label for="floor">Floor Level</label>
                        <input type="number" id="floor" name="Floor" placeholder="e.g. 2" value="2" min="0">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="available">Availability *</label>
                        <select id="available" name="Available" required>
                            <option value="yes" selected>Available</option>
                            <option value="no">Not Available / Occupied</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="deposit">Security Deposit (Rs.)</label>
                        <input type="number" id="deposit" name="Securitydeposit" placeholder="e.g. 30000" min="0">
                    </div>
                </div>

                <div class="form-section-label">03 &mdash; Description, Amenities &amp; Media</div>
                <div class="form-group full">
                    <label for="description">Detailed Description</label>
                    <textarea id="description" name="Description" rows="4" placeholder="Describe the room, building features, and neighborhood..."></textarea>
                </div>

                <div class="form-group full">
                    <label>Facilities Included</label>
                    <div class="facility-box">
                        <label class="check">
                            <input type="checkbox" name="Facilities[]" value="WiFi" checked>
                            <span>WiFi</span>
                        </label>
                        <label class="check">
                            <input type="checkbox" name="Facilities[]" value="24/7 Water" checked>
                            <span>24/7 Water</span>
                        </label>
                        <label class="check">
                            <input type="checkbox" name="Facilities[]" value="Electricity" checked>
                            <span>Electricity</span>
                        </label>
                        <label class="check">
                            <input type="checkbox" name="Facilities[]" value="Parking">
                            <span>Parking</span>
                        </label>
                        <label class="check">
                            <input type="checkbox" name="Facilities[]" value="Kitchen">
                            <span>Kitchen</span>
                        </label>
                        <label class="check">
                            <input type="checkbox" name="Facilities[]" value="Attached Bathroom">
                            <span>Attached Bathroom</span>
                        </label>
                    </div>
                </div>

                <div class="form-group full">
                    <label for="image">Room Photo</label>
                    <div class="upload-area">
                        <input type="file" id="image" name="Image" accept="image/png,image/jpeg,image/webp">
                        <p class="upload-hint">Or paste an image URL:</p>
                        <input type="url" name="Imageurl" placeholder="https://example.com/image.jpg">
                    </div>
                </div>

                <div class="form-buttons">
                    <button type="reset" class="cancel-btn">Reset</button>
                    <button type="submit" name="submit_add_room" class="add-btn">Publish Listing</button>
                </div>
            </form>
        </section>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>
