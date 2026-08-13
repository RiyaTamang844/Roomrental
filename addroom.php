<?php
include_once 'conn.php';
include_once 'authGuard.php';

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit_add_room'])) {
    $title = mysqli_real_escape_string($conn, trim($_POST['Title'] ?? ''));
    $localarea = mysqli_real_escape_string($conn, trim($_POST['Localarea'] ?? ''));
    $district = mysqli_real_escape_string($conn, trim($_POST['District'] ?? ''));
    $rent = (int)($_POST['Rent'] ?? 0);
    $roomType = mysqli_real_escape_string($conn, trim($_POST['RoomType'] ?? ''));
    $available = mysqli_real_escape_string($conn, trim($_POST['Available'] ?? 'yes'));
    $description = mysqli_real_escape_string($conn, trim($_POST['Description'] ?? 'Clean and spacious room with modern amenities.'));
    $size = (int)($_POST['Size'] ?? 400);
    $floor = (int)($_POST['Floor'] ?? 1);
    $securityDeposit = (int)($_POST['Securitydeposit'] ?? ($rent * 2));
    $availableFrom = mysqli_real_escape_string($conn, trim($_POST['Availablefrom'] ?? 'Immediate'));
    $nearestLandmark = mysqli_real_escape_string($conn, trim($_POST['Nearestlandmark'] ?? ''));

    // Facilities
    $facilities = [];
    if (isset($_POST['Facilities']) && is_array($_POST['Facilities'])) {
        foreach ($_POST['Facilities'] as $f) {
            $facilities[] = mysqli_real_escape_string($conn, trim($f));
        }
    }
    $facilitiesStr = implode(', ', $facilities);

    $userId = $_SESSION['user_id'] ?? 1;

    // Insert into roomdetails
    $sqlInsert = "INSERT INTO roomdetails (User_ID, Title, Description, Facilities, Rent, RoomType, Size, Floor, Securitydeposit, Availablefrom, Available, District, Localarea, Nearestlandmark)
                  VALUES ('$userId', '$title', '$description', '$facilitiesStr', '$rent', '$roomType', '$size', '$floor', '$securityDeposit', '$availableFrom', '$available', '$district', '$localarea', '$nearestLandmark')";

    if (mysqli_query($conn, $sqlInsert)) {
        $roomId = mysqli_insert_id($conn);
        $imageUrl = "https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80";

        // Handle Image Upload if provided
        if (isset($_FILES['Image']) && $_FILES['Image']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['Image']['tmp_name'];
            $fileName = $_FILES['Image']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($fileExtension, $allowedExtensions)) {
                $newFileName = 'room_' . $roomId . '_' . time() . '.' . $fileExtension;
                $uploadFileDir = 'uploads/';
                $dest_path = $uploadFileDir . $newFileName;

                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $imageUrl = BASEURL . $dest_path;
                }
            }
        } elseif (!empty($_POST['Imageurl'])) {
            $imageUrl = mysqli_real_escape_string($conn, trim($_POST['Imageurl']));
        }

        // Insert into image table
        $sqlImg = "INSERT INTO image (RoomID, Imageurl) VALUES ('$roomId', '$imageUrl')";
        mysqli_query($conn, $sqlImg);

        header("Location: view.php?room_id=" . $roomId);
        exit();
    } else {
        $message = "Error adding room: " . mysqli_error($conn);
        $messageType = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Room | RoomMate Finder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="addroom.css">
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
            <a href="addroom.php" class="active">Add Room</a>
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
            <h1>Add New Room Listing</h1>
            <p>Fill in the details below to list your room on RoomMate Finder.</p>
        </div>
        <a href="room.php" class="back-btn">← Back to Rooms</a>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert-box <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- ================= FORM CARD ================= -->
    <section class="form-card">
        <div class="form-title">
            <div class="title-icon">🏠</div>
            <div>
                <h2>Room Details</h2>
                <p>Provide complete details to attract potential tenants.</p>
            </div>
        </div>

        <form action="addroom.php" method="POST" enctype="multipart/form-data">
            <!-- Title -->
            <div class="form-group full">
                <label for="title">Room Title *</label>
                <input type="text" id="title" name="Title" placeholder="e.g. Modern 1BHK Apartment near Putalisadak" required>
            </div>

            <!-- Location -->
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

            <!-- Rent + Room Type -->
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

            <!-- Specs Row -->
            <div class="form-row">
                <div class="form-group">
                    <label for="size">Size (sq ft)</label>
                    <input type="number" id="size" name="Size" placeholder="e.g. 500" value="500">
                </div>
                <div class="form-group">
                    <label for="floor">Floor Level</label>
                    <input type="number" id="floor" name="Floor" placeholder="e.g. 2" value="2">
                </div>
            </div>

            <!-- Availability & Deposit -->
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

            <!-- Description -->
            <div class="form-group full">
                <label for="description">Detailed Description</label>
                <textarea id="description" name="Description" rows="4" placeholder="Describe the room, building features, neighborhood..."></textarea>
            </div>

            <!-- Facilities -->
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

            <!-- Image Upload -->
            <div class="form-group full">
                <label for="image">Upload Room Image</label>
                <input type="file" id="image" name="Image" accept="image/png,image/jpeg,image/webp" style="margin-bottom: 10px;">
                <p style="font-size: 13px; color: #666; margin-bottom: 5px;">Or enter Image URL:</p>
                <input type="url" name="Imageurl" placeholder="https://example.com/image.jpg">
            </div>

            <!-- Buttons -->
            <div class="form-buttons">
                <button type="reset" class="cancel-btn">Reset</button>
                <button type="submit" name="submit_add_room" class="add-btn">+ Publish Listing</button>
            </div>
        </form>
    </section>
</main>
</body>
</html>