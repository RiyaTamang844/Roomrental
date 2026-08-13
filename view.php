<?php
include 'conn.php';
$room_id = $_GET['room_id'];

$sql = "SELECT r.*, i.Imageid, i.Imageurl
        FROM roomdetails r
        LEFT JOIN image i
        ON r.RoomID = i.RoomID
        WHERE r.RoomID = $room_id
        ORDER BY r.RoomID";

$res = mysqli_query($conn, $sql);

$room = mysqli_fetch_assoc($res);


?>

<!DOCTYPE html>
<html lang="en">

<head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>View details</title>
        <link rel="stylesheet" href="style.css" />
        <link rel="stylesheet" href="view.css">
</head>

<body>
        <!-- navbar section first part of code -->
        <div class="header">
                <div class="logoname">
                        <p
                                style="
                                                font-family:
                                                        Georgia,
                                                        Times New Roman,
                                                        Times, serif;
                                        ">
                                RoomMate Finder
                        </p>
                </div>

                <div class="home">
                        <a href="index.html">Home</a>

                        <a href="room.html">Find Rooms</a>

                        <!-- <a href="">Find Roommates</a>

                        <a href="">My Profile</a> -->

                        <a href="">Dashboard</a>
                </div>
        </div>

        <div style="display: flex; gap:1rem">


                <!-- Left side -->

                <div class="first-div" style="margin-top: 15px; padding-left:50px">

                        <div class="image" style="height:500px;border-radius:10px;overflow:hidden;">
                                <img src="<?php echo $room["Imageurl"] ?>" alt="" width="100%" style="object-fit: cover;border-radius:10px;overflow:hidden;"" />
                        </div>

                        <!-- room description -->
                        <div class=" description-container">


                                <!-- room title -->
                                <div class="index">
                                        <div class="title"> <?php echo $room['Title'] ?></div>

                                        <!-- fav button -->
                                        <div class="fav-btn"> </div>

                                        <!-- room location -->
                                        <p class="location"> <?php echo $room['Localarea'] . ", " . $room['District'] ?></p>

                                        <!-- rating and review number -->
                                        <div class="rating">
                                                <span class="star"></span>
                                                <span class="num">4.7</span>
                                                <span>3 reviews</span>
                                        </div>

                                        <!-- room description -->
                                        <p class="description">Fully furnised studio apartment in the heart of Jhamsikhel. Attached kitchen and Bathrooms, high-speed fiber WiFi included in rent, bike parking available. Ideal for working professionals.</p>
                                </div>
                        </div>

                        <!-- facilities availabke for room -->
                        <div class="facility-container">
                                <h4 style="font-size: 25px;"> Facilities</h4>

                                <div class="faclity-available">

                                        <?php
                                        $feat =  explode(",", $room['Facilities']);
                                        foreach ($feat as $f) {
                                        ?>
                                                <div class="facility" ><?php echo $f ?></div>
                                        <?php
                                        }
                                        ?>
                                        
                                </div>

                        </div>

                        <!-- landlord details -->
                        <div class="landlord-container">
                                <h3>Landlord Details</h3>

                                <div class="details">
                                        <!-- for starting and ending letters -->
                                        <div class="aiphabets">AM</div>

                                        <!-- full name of landlord -->
                                        <div class="name">
                                                <p style="font-weight: bold; margin-top: 15px;"> Anita Yolmoo </p>
                                                <p style="color: #637287; margin-top: 6px;"> Listing on platform since 2021 <br> </p>
                                                <p style="color: #637287; margin-top: 6px;"> +977-9803-114478 . anita.yolmo@gmail.com </p>
                                        </div>

                                        <!-- for contact container in landlord details -->
                                        <button class="search-btn" style="width: 85px; margin-top: 25px;">Contact</button>
                                </div>
                        </div>

                        <!-- reviews -->
                        <div class="review-group">
                                <h3>Reviews & Ratings</h3>

                                <div class="name" style="margin-top: 20px;">
                                        <p>Dr. Anita Y.</p>
                                        <p style="color: #637287; margin-top: 6px;">2026-05-22</p>
                                        <p style="color: #637287; margin-top: 6px;">Perfect for hospital staff on shifts. Quiet at night, very secure building.</p>
                                </div>

                                <div class="stars">

                                </div>

                                <button class="btn">Write a Review</button>
                        </div>
                </div>


                <!-- right side  -->
                <div class="left-side">

                        <div class="room-details">
                                <h3>Rs. <?php echo $room['Rent'] ?> / month
                                </h3>

                                <div class="room-type">
                                        <p>Room Type</p>
                                        <p><?php echo $room['RoomType'] ?></p>
                                </div>

                                <div class="room-type">
                                        <p>Size</p>
                                        <p>16 x 12 ft</p>
                                </div>

                                <div class="room-type">
                                        <p>Floor</p>
                                        <p>2nd Floor</p>
                                </div>

                                <div class="room-type">
                                        <p>Security Deposit</p>
                                        <p>Rs. <?php echo $room['Securitydeposit'] ?></p>
                                </div>

                                <div class="room-type">
                                        <p>Available From</p>
                                        <p><?php echo $room['Availablefrom'] ?></p>
                                </div>

                                <button class="search-btn">Contact Landlord</button> <br>
                                <br>

                                <button class="save-room">Svae Room</button>
                        </div>
                </div>

        </div>
</body>

</html>