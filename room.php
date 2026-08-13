<?php
include 'conn.php';
include 'authGuard.php';


$sql = "SELECT r.*, i.Imageid, i.Imageurl
        FROM roomdetails r
        LEFT JOIN image i
        ON r.RoomID = i.RoomID
        ORDER BY r.RoomID";

$res = mysqli_query($conn, $sql);

$rooms = [];

if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {

                $roomID = $row['RoomID'];

                if (!isset($rooms[$roomID])) {
                        $rooms[$roomID] = $row;
                        $rooms[$roomID]['Imageurl'] = [];
                }

                if ($row['Imageurl'] !== null) {
                        $rooms[$roomID]['Imageurl'][] = $row['Imageurl'];
                }
        }

        $rooms = array_values($rooms);
}


?>

<!doctype html>
<html lang="en">

<head>
        <meta charset="UTF-8" />
        <meta
                name="viewport"
                content="width=device-width, initial-scale=1.0" />
        <title>Find Room</title>
        <link rel="stylesheet" href="roomstyle.css" />
           <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">
</head>

<body>
        <!-- navbar section first part of code -->
      <!-- ================= NAVBAR ================= -->

    <header class="navbar">

        <div class="nav-container">

            <!-- Logo -->
            <a href="index.php" class="logo">

                <span class="logo-icon">⌂</span>

                <span class="logo-room">
                    RoomMate
                </span>

                <span class="logo-finder">
                    Finder
                </span>

            </a>


            <!-- Navigation -->
            <nav class="nav-links">

                <a href="index.php" class="active">Home</a>

                <a href="room.php">Find Rooms</a>

                <a href="roommates.php">Find Roommates</a>

                <a href="profile.php">My Profile</a>

                <!-- CRUD -->
                <a href="addroom.php">Add Room</a>

                <a href="updateroom.php">Update Room</a>

                <a href="deleteroom.php">Delete Room</a>

                <a href="dashboard.php">Dashboard</a>

            </nav>

        </div>

    </header>

        <!-- hero-section -->
        <div class="hero-section">
                <h2>Find Rooms</h2>
                <br />
                <p>
                        Filter by location, price range, room type,
                        facilities & availability
                </p>
        </div>

        <div style="display: flex; gap: 20px; justify-content: center; padding: 35px">
                <div class="filters-container">
                        <!-- heading section -->
                        <div class="head">
                                <div class="left">Filters</div>
                                <div class="right">Reset all</div>
                        </div>

                        <!-- locations -->
                        <h4>Location</h4>
                        <select name="" id="" style="margin-top: 9px">
                                <option value="">All Locations</option>
                                <option value="">Kathmandu</option>
                                <option value="">Lalitpur</option>
                                <option value="">Bhaktapur</option>
                                <option value="">Pokhara</option>
                                <option value="">Butwal</option>
                                <option value="">Biratnagar</option>
                        </select>

                        <!-- price range -->
                        <h4 style="margin-top: 15px">
                                Price Range (Rs. / month)
                        </h4>
                        <div class="price-range">
                                <div class="price-input">
                                        <input
                                                type="number"
                                                placeholder="Min" />
                                </div>

                                <span class="separator">—</span>

                                <div class="price-input">
                                        <input
                                                type="number"
                                                placeholder="Max" />
                                </div>
                        </div>

                        <!-- room type -->
                        <h4 style="margin-top: 15px">Room Types</h4>
                        <select name="" id="" style="margin-top: 10px">
                                <option value="">All Types</option>
                                <option value="">Single Room</option>
                                <option value="">Double Room</option>
                                <option value="">1BHK Flat</option>
                                <option value="">2BHK Flat</option>
                                <option value="">Shared Room</option>
                                <option value="">
                                        Studio Apartment
                                </option>
                        </select>

                        <!-- available status -->
                        <h4 style="margin-top: 15px">Availability</h4>
                        <select name="" id="" style="margin-top: 10px">
                                <option value="">Any</option>
                                <option value="">Available Now</option>
                                <option value="">Available Soon</option>
                                <option value="">Occupied</option>
                        </select>
                        <br />

                        <!-- facility available -->
                        <h4 style="margin-top: 15px">Facilities</h4>
                        <input type="checkbox" name="" id="" /> WiFi
                        <br />
                        <input type="checkbox" name="" id="" /> 24/7
                        Water <br />
                        <input type="checkbox" name="" id="" />
                        Electricity <br />
                        <input type="checkbox" name="" id="" /> Parking
                        <br />
                        <input type="checkbox" name="" id="" /> Kitchen
                        <br />
                        <input type="checkbox" name="" id="" /> Attached
                        Bathroom

                        <!-- price recommendation -->
                        <h4 style="margin-top: 15px">Sort By</h4>
                        <select name="" id="" style="margin-top: 10px">
                                <option value="">Recommended</option>
                                <option value="">
                                        Price: Low -> High
                                </option>
                                <option value="">
                                        Price: High -> Low
                                </option>
                                <option value="">
                                        Rating: High -> Low
                                </option>
                        </select>
                </div>

                <!-- second part of the code -->
                <div class="roomContainer">


                        <?php
                        foreach ($rooms as $room) {
                        ?>

                                <div class="room-card">
                                        <!-- image section -->
                                        <div class="room">
                                                <div class="room-head">
                                                        <div>
                                                                <div class="available">
                                                                        <?php echo $room['Available'] == "yes" ? "Available" : "Not Available" ?>
                                                                </div>
                                                        </div>

                                                        <div style="display: flex">
                                                                <div class="roomtype">
                                                                        <?php echo $room['RoomType'] ?>
                                                                </div>

                                                                <!-- fav button -->
                                                        </div>
                                                </div>

                                                <!-- room image -->
                                                <div class="image">
                                                        <img src="<?php echo $room["Imageurl"][0] ?>" alt="" width="100%" style="object-fit: cover;" />
                                                </div>
                                        </div>

                                        <div class="room-content">
                                                <!-- room title -->
                                                <h2 style="margin-top: 15px">
                                                        <?php echo $room['Title'] ?>
                                                </h2>

                                                <!-- room location -->
                                                <p style="margin-top: 15px">
                                                        <?php echo $room['Localarea'] . ", " . $room['District'] ?>
                                                </p>

                                                <!-- rent amount -->
                                                <p class="price">
                                                        Rs. <?php echo $room['Rent'] ?>
                                                        <span>/ month</span>
                                                </p>

                                                <!-- rating -->
                                                <div class="rating">
                                                        <span class="stars"> </span>
                                                        <span>5.0 (1 review)</span>
                                                </div>

                                                <!-- features -->
                                                <div class="features">
                                                        <?php
                                                        $feat =  explode(",", $room['Facilities']);
                                                        foreach ($feat as $f) {
                                                        ?>
                                                                <span style="padding: 8px 12px;border-radius:15px; background-color:#D9FAEE"><?php echo $f ?></span>
                                                        <?php
                                                        }
                                                        ?>
                                                </div>

                                                <!-- button -->
                                                <div class="buttons">
                                                        <a href='<?php echo BASEURL . "view.php?room_id=" . $room['RoomID'] ?>' class="details-btn" style="background-color: rgb(79, 79, 209);width:100%;padding:10px 14px;text-align:center;border-radius:25px;color: aliceblue;"> View Details </a>
                                                </div>
                                        </div>
                                </div>



                        <?php
                        }

                        ?>
                </div>
        </div>
</body>

</html>