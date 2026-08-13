<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Room | RoomMate Finder</title>

    <link rel="stylesheet" href="add-room.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet">
          <link rel="stylesheet" href="addroom.css">
</head>

<body>

<!-- ================= NAVBAR ================= -->

<header class="header">

    <div class="logo">
        <span class="logo-icon">⌂</span>

        <span class="logo-room">RoomMate</span>
        <span class="logo-finder">Finder</span>
    </div>

    <nav class="navigation">

        <a href="index.php">Home</a>

        <a href="room.php">Find Rooms</a>

        <a href="#">Find Roommates</a>

        <a href="#">My Profile</a>

        <a href="addroom.php">Add Room </a>
        
        <a href="updateroom.php"> Update Room</a>
        
        <a href="deleteroom.php"> Delete Room</a>
        
        <a href="#" class="active">Dashboard</a>

    </nav>

</header>


<!-- ================= PAGE ================= -->

<main class="page">

    <div class="page-heading">

        <div>
            <h1>Add New Room</h1>

            <p>
                Add a new room listing to RoomMate Finder.
            </p>
        </div>

        <a href="dashboard.php" class="back-btn">
            ← Back to Dashboard
        </a>

    </div>


    <!-- ================= FORM CARD ================= -->

    <section class="form-card">

        <div class="form-title">

            <div class="title-icon">🏠</div>

            <div>
                <h2>Room Information</h2>

                <p>
                    Enter the details of the room you want to list.
                </p>
            </div>

        </div>


        <form action="#" method="post" enctype="multipart/form-data">

            <!-- Title -->

            <div class="form-group full">

                <label for="title">
                    Room Title
                </label>

                <input
                    type="text"
                    id="title"
                    name="Title"
                    placeholder="e.g. Comfortable Double Room near Patan"
                    required>

            </div>


            <!-- Location -->

            <div class="form-row">

                <div class="form-group">

                    <label for="localarea">
                        Local Area
                    </label>

                    <input
                        type="text"
                        id="localarea"
                        name="Localarea"
                        placeholder="e.g. Lagankhel"
                        required>

                </div>


                <div class="form-group">

                    <label for="district">
                        District
                    </label>

                    <select
                        id="district"
                        name="District"
                        required>

                        <option value="">
                            Select District
                        </option>

                        <option value="Kathmandu">
                            Kathmandu
                        </option>

                        <option value="Lalitpur">
                            Lalitpur
                        </option>

                        <option value="Bhaktapur">
                            Bhaktapur
                        </option>

                        <option value="Pokhara">
                            Pokhara
                        </option>

                        <option value="Chitwan">
                            Chitwan
                        </option>

                        <option value="Dharan">
                            Dharan
                        </option>

                        <option value="Butwal">
                            Butwal
                        </option>

                        <option value="Biratnagar">
                            Biratnagar
                        </option>

                    </select>

                </div>
            </div>
            <!-- Rent + Room Type -->

            <div class="form-row">

                <div class="form-group">

                    <label for="rent">
                        Monthly Rent (Rs.)
                    </label>

                    <input
                        type="number"
                        id="rent"
                        name="Rent"
                        placeholder="e.g. 15000"
                        min="0"
                        required>

                </div>


                <div class="form-group">

                    <label for="roomtype">
                        Room Type
                    </label>

                    <select
                        id="roomtype"
                        name="RoomType"
                        required>

                        <option value="">
                            Select Room Type
                        </option>

                        <option value="Single Room">
                            Single Room
                        </option>

                        <option value="Double Room">
                            Double Room
                        </option>

                        <option value="Shared Room">
                            Shared Room
                        </option>

                        <option value="1BHK Flat">
                            1BHK Flat
                        </option>

                        <option value="2BHK Flat">
                            2BHK Flat
                        </option>

                        <option value="Studio Apartment">
                            Studio Apartment
                        </option>

                    </select>
                </div>
            </div>


            <!-- Availability -->

            <div class="form-group full">

                <label for="available">
                    Availability
                </label>

                <select
                    id="available"
                    name="Available"
                    required>

                    <option value="">
                        Select Availability
                    </option>

                    <option value="yes">
                        Available
                    </option>

                    <option value="no">
                        Not Available
                    </option>

                </select>
            </div>
            <!-- Facilities -->

            <div class="form-group full">

                <label>
                    Facilities
                </label>

                <div class="facility-box">

                    <label class="check">
                        <input type="checkbox" name="Facilities[]" value="WiFi">
                        <span>WiFi</span>
                    </label>

                    <label class="check">
                        <input type="checkbox" name="Facilities[]" value="24/7 Water">
                        <span>24/7 Water</span>
                    </label>

                    <label class="check">
                        <input type="checkbox" name="Facilities[]" value="Electricity">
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
            <!-- Image -->

            <div class="form-group full">

                <label for="image">
                    Room Image
                </label>

                <div class="upload-box">

                    <div class="upload-icon">
                        📷
                    </div>

                    <p>Upload room image</p>

                    <span>
                        PNG, JPG or JPEG
                    </span>

                    <input type="file" id="image"name="Image"accept="image/png,image/jpeg">
                </div>
            </div>
            <!-- Buttons -->

            <div class="form-buttons">

                <button
                    type="reset"
                    class="cancel-btn">
                    Cancel
                </button>

                <button
                    type="submit"
                    class="add-btn">
                    + Add Room
                </button>
            </div>
        </form>
    </section>
</main>
</body>
</html>