<?php
include_once 'conn.php';
include_once 'authGuard.php';

$message = "";
$messageType = "";

$roomId = isset($_GET['room_id']) ? (int)$_GET['room_id'] : 0;
if (isset($_POST['load_room_id']) && !empty($_POST['search_room_id'])) {
    $roomId = (int)$_POST['search_room_id'];
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submit_update_room'])) {
    $roomId = (int)$_POST['RoomID'];
    $title = mysqli_real_escape_string($conn, trim($_POST['Title'] ?? ''));
    $localarea = mysqli_real_escape_string($conn, trim($_POST['Localarea'] ?? ''));
    $district = mysqli_real_escape_string($conn, trim($_POST['District'] ?? ''));
    $rent = (int)($_POST['Rent'] ?? 0);
    $roomType = mysqli_real_escape_string($conn, trim($_POST['RoomType'] ?? ''));
    $available = mysqli_real_escape_string($conn, trim($_POST['Available'] ?? 'yes'));
    $description = mysqli_real_escape_string($conn, trim($_POST['Description'] ?? ''));
    $size = (int)($_POST['Size'] ?? 400);
    $floor = (int)($_POST['Floor'] ?? 1);
    $securityDeposit = (int)($_POST['Securitydeposit'] ?? ($rent * 2));

    
    $facilities = [];
    if (isset($_POST['Facilities']) && is_array($_POST['Facilities'])) {
        foreach ($_POST['Facilities'] as $f) {
            $facilities[] = mysqli_real_escape_string($conn, trim($f));
        }
    }
    $facilitiesStr = implode(', ', $facilities);

    $sqlUpdate = "UPDATE roomdetails SET 
                    Title = '$title',
                    Localarea = '$localarea',
                    District = '$district',
                    Rent = '$rent',
                    RoomType = '$roomType',
                    Available = '$available',
                    Description = '$description',
                    Size = '$size',
                    Floor = '$floor',
                    Securitydeposit = '$securityDeposit',
                    Facilities = '$facilitiesStr'
                  WHERE RoomID = $roomId";

    if (mysqli_query($conn, $sqlUpdate)) {
      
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
                    $newImgUrl = BASEURL . $dest_path;
                    // Delete existing images & replace
                    mysqli_query($conn, "DELETE FROM image WHERE RoomID = $roomId");
                    mysqli_query($conn, "INSERT INTO image (RoomID, Imageurl) VALUES ('$roomId', '$newImgUrl')");
                }
            }
        } elseif (!empty($_POST['Imageurl'])) {
            $newImgUrl = mysqli_real_escape_string($conn, trim($_POST['Imageurl']));
            mysqli_query($conn, "DELETE FROM image WHERE RoomID = $roomId");
            mysqli_query($conn, "INSERT INTO image (RoomID, Imageurl) VALUES ('$roomId', '$newImgUrl')");
        }

        $message = "Room details updated successfully!";
        $messageType = "success";
    } else {
        $message = "Failed to update room: " . mysqli_error($conn);
        $messageType = "error";
    }
}

$roomData = null;
$currentImage = "";
if ($roomId > 0) {
    $res = mysqli_query($conn, "SELECT r.*, (SELECT Imageurl FROM image WHERE RoomID = r.RoomID LIMIT 1) AS Imageurl FROM roomdetails r WHERE r.RoomID = $roomId");
    if ($res && mysqli_num_rows($res) > 0) {
        $roomData = mysqli_fetch_assoc($res);
        $currentImage = $roomData['Imageurl'] ?? '';
    } else {
        $message = "Room ID #$roomId not found!";
        $messageType = "error";
        $roomId = 0;
    }
}


$userId = $_SESSION['user_id'] ?? 0;
$allRoomsRes = mysqli_query($conn, "SELECT RoomID, Title FROM roomdetails WHERE User_ID = '$userId' ORDER BY RoomID DESC");
$userHasRooms = $allRoomsRes && mysqli_num_rows($allRoomsRes) > 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Room | RoomMate Finder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="update.css">
</head>

<body>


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
            <a href="addroom.php">Add Room</a>
            <a href="update.php" class="active">Manage Rooms</a>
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


<main class="page">
    <div class="page-heading">
        <div>
            <h1>Update Room Listing</h1>
            <p>Select a room to edit its details, pricing, availability, or photos.</p>
        </div>
        <a href="delete.php" class="delete-link-btn">🗑 Delete Room Listing</a>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert-box <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

   
    <?php if ($userHasRooms): ?>
    <section class="room-select">
        <div class="select-icon">🔑</div>
        <div class="select-content">
            <label for="search_room_id">Select Your Room to Edit</label>
            <form action="update.php" method="POST" class="room-search">
                <select name="search_room_id" id="search_room_id" style="padding: 10px; border-radius: 8px; border: 1px solid #ccc; flex: 1;">
                    <option value="">-- Choose a Room --</option>
                    <?php
                   
                    $allRoomsRes2 = mysqli_query($conn, "SELECT RoomID, Title FROM roomdetails WHERE User_ID = '$userId' ORDER BY RoomID DESC");
                    if ($allRoomsRes2):
                        while ($r = mysqli_fetch_assoc($allRoomsRes2)):
                    ?>
                        <option value="<?php echo $r['RoomID']; ?>" <?php echo $roomId == $r['RoomID'] ? 'selected' : ''; ?>>
                            ID #<?php echo $r['RoomID']; ?> - <?php echo htmlspecialchars($r['Title']); ?>
                        </option>
                    <?php
                        endwhile;
                    endif;
                    ?>
                </select>
                <button type="submit" name="load_room_id" class="load-btn">Load Room</button>
            </form>
        </div>
    </section>
    <?php else: ?>
    <section class="room-select" style="text-align: center; padding: 50px 30px;">
        <div class="select-icon" style="font-size: 48px; margin-bottom: 15px;">🏠</div>
        <h3 style="color: #1e293b; margin-bottom: 10px;">No Rooms Posted Yet</h3>
        <p style="color: #64748b; margin-bottom: 25px;">You haven't listed any rooms yet. Post a room first to manage and edit it here.</p>
        <a href="addroom.php" style="display: inline-block; background: #4f46e5; color: white; padding: 12px 28px; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 15px;">+ Add Your First Room</a>
    </section>
    <?php endif; ?>

   
    <?php if ($roomData): ?>
        <?php 
            $currentFacilities = array_filter(array_map('trim', explode(',', $roomData['Facilities'] ?? '')));
        ?>
        <section class="form-card">
            <div class="form-title">
                <div class="title-icon">✏️</div>
                <div>
                    <h2>Edit Room #<?php echo $roomData['RoomID']; ?></h2>
                    <p>Modify the information below and click Update.</p>
                </div>
            </div>

            <form action="update.php?room_id=<?php echo $roomData['RoomID']; ?>" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="RoomID" value="<?php echo $roomData['RoomID']; ?>">

           
                <div class="form-group full">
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

               
                <div class="form-row">
                    <div class="form-group">
                        <label for="rent">Monthly Rent (Rs.)</label>
                        <input type="number" id="rent" name="Rent" value="<?php echo (int)$roomData['Rent']; ?>" required>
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
                        <input type="number" id="size" name="Size" value="<?php echo (int)$roomData['Size']; ?>">
                    </div>
                    <div class="form-group">
                        <label for="floor">Floor Level</label>
                        <input type="number" id="floor" name="Floor" value="<?php echo (int)$roomData['Floor']; ?>">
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
                        <input type="number" id="deposit" name="Securitydeposit" value="<?php echo (int)$roomData['Securitydeposit']; ?>">
                    </div>
                </div>

           
                <div class="form-group full">
                    <label for="description">Detailed Description</label>
                    <textarea id="description" name="Description" rows="4"><?php echo htmlspecialchars($roomData['Description']); ?></textarea>
                </div>

                
                <div class="form-group full">
                    <label>Facilities</label>
                    <div class="facility-box">
                        <?php 
                            $facList = ["WiFi", "24/7 Water", "Electricity", "Parking", "Kitchen", "Attached Bathroom"];
                            foreach ($facList as $fac):
                                $checked = in_array($fac, $currentFacilities) ? 'checked' : '';
                        ?>
                            <label class="check">
                                <input type="checkbox" name="Facilities[]" value="<?php echo $fac; ?>" <?php echo $checked; ?>>
                                <span><?php echo $fac; ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

             
                <div class="form-group full">
                    <label>Current Image Preview</label>
                    <?php if (!empty($currentImage)): ?>
                        <div style="margin-bottom: 10px;">
                            <img src="<?php echo htmlspecialchars($currentImage); ?>" alt="Current Image" style="max-width: 200px; height: 120px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd;" />
                        </div>
                    <?php endif; ?>

                    <label for="image">Replace Room Image File</label>
                    <input type="file" id="image" name="Image" accept="image/png,image/jpeg,image/webp" style="margin-bottom: 10px;">
                    <p style="font-size: 13px; color: #666; margin-bottom: 5px;">Or enter new Image URL:</p>
                    <input type="url" name="Imageurl" placeholder="https://example.com/new-image.jpg" value="<?php echo htmlspecialchars($currentImage); ?>">
                </div>

             
                <div class="form-buttons">
                    <a href="view.php?room_id=<?php echo $roomData['RoomID']; ?>" class="cancel-btn">View Room</a>
                    <button type="submit" name="submit_update_room" class="update-btn">✓ Update Room Details</button>
                </div>
            </form>
        </section>
    <?php endif; ?>
</main>
</body>
</html>