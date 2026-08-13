<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Update Room | RoomMate Finder</title>

    <link rel="stylesheet" href="update-room.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet">

          <link rel="stylesheet" href="update.css">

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

        <a href="index.php">
            Home
        </a>

        <a href="room.php">
            Find Rooms
        </a>

        <a href="#">
            Find Roommates
        </a>

        <a href="#">
            My Profile
        </a>

        <a href="addroom.php">Add Room</a>
        
        <a href="updateroom.php">Update Room</a>
        
        <a href="deleteroom.php">Delete Room</a>

        <a href="#" class="active">Dashboard</a>

        </nav>

</header>



<!-- ================= PAGE ================= -->

<main class="page">


    <div class="page-heading">

        <div>

            <h1>
                Update Room
            </h1>

            <p>
                Edit the details of your room listing.
            </p>

        </div>


        <a href="dashboard.php"
           class="back-btn">

            ← Back to Dashboard

        </a>

    </div>



    <!-- ================= ROOM ID ================= -->

    <section class="room-select">

        <div class="select-icon">
            🔑
        </div>


        <div class="select-content">

            <label for="roomID">
                Room ID
            </label>

            <div class="room-search">

                <input
                    type="number"
                    id="roomID"
                    placeholder="Enter Room ID"
                    value="1">

                <button type="button">
                    Load Room
                </button>

            </div>

        </div>

    </section>



    <!-- ================= UPDATE FORM ================= -->

    <section class="form-card">


        <div class="form-title">

            <div class="title-icon">
                ✏️
            </div>

            <div>

                <h2>
                    Room Information
                </h2>

                <p>
                    Update the information below.
                </p>

            </div>

        </div>



        <form action="#" method="post">


            <!-- Hidden ID -->

            <input
                type="hidden"
                name="RoomID"
                value="1">



            <!-- Title -->

            <div class="form-group full">

                <label for="title">
                    Room Title
                </label>

                <input
                    type="text"
                    id="title"
                    name="Title"
                    value="Comfortable Double Room near Patan"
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
                        value="Lagankhel"
                        required>

                </div>



                <div class="form-group">

                    <label for="district">
                        District
                    </label>

                    <select
                        id="district"
                        name="District">

                        <option>
                            Kathmandu
                        </option>

                        <option selected>
                            Lalitpur
                        </option>

                        <option>
                            Bhaktapur
                        </option>

                        <option>
                            Pokhara
                        </option>

                        <option>
                            Chitwan
                        </option>

                        <option>
                            Dharan
                        </option>

                        <option>
                            Butwal
                        </option>

                        <option>
                            Biratnagar
                        </option>

                    </select>

                </div>

            </div>



            <!-- Rent + Type -->

            <div class="form-row">


                <div class="form-group">

                    <label for="rent">
                        Monthly Rent (Rs.)
                    </label>

                    <input
                        type="number"
                        id="rent"
                        name="Rent"
                        value="15000"
                        required>

                </div>



                <div class="form-group">

                    <label for="roomtype">
                        Room Type
                    </label>

                    <select
                        id="roomtype"
                        name="RoomType">

                        <option>
                            Single Room
                        </option>

                        <option selected>
                            Double Room
                        </option>

                        <option>
                            Shared Room
                        </option>

                        <option>
                            1BHK Flat
                        </option>

                        <option>
                            2BHK Flat
                        </option>

                        <option>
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
                    name="Available">

                    <option selected value="yes">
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

                        <input
                            type="checkbox"
                            checked
                            name="Facilities[]"
                            value="WiFi">

                        <span>
                            WiFi
                        </span>

                    </label>



                    <label class="check">

                        <input
                            type="checkbox"
                            checked
                            name="Facilities[]"
                            value="24/7 Water">

                        <span>
                            24/7 Water
                        </span>

                    </label>



                    <label class="check">

                        <input
                            type="checkbox"
                            name="Facilities[]"
                            value="Electricity">

                        <span>
                            Electricity
                        </span>

                    </label>



                    <label class="check">

                        <input
                            type="checkbox"
                            checked
                            name="Facilities[]"
                            value="Parking">

                        <span>
                            Parking
                        </span>

                    </label>



                    <label class="check">

                        <input
                            type="checkbox"
                            name="Facilities[]"
                            value="Kitchen">

                        <span>
                            Kitchen
                        </span>

                    </label>



                    <label class="check">

                        <input
                            type="checkbox"
                            checked
                            name="Facilities[]"
                            value="Attached Bathroom">

                        <span>
                            Attached Bathroom
                        </span>

                    </label>

                </div>

            </div>



            <!-- Current Image -->

            <div class="form-group full">

                <label>
                    Current Room Image
                </label>

                <div class="current-image">

                    <div class="image-placeholder">
                        🏠
                    </div>

                    <div>

                        <strong>
                            Current Room Image
                        </strong>

                        <p>
                            You can replace this image if required.
                        </p>

                    </div>

                </div>

            </div>



            <!-- New Image -->

            <div class="form-group full">

                <label for="image">
                    Replace Image
                </label>

                <input
                    class="file-input"
                    type="file"
                    id="image"
                    name="Image"
                    accept="image/png,image/jpeg">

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
                    class="update-btn">

                    ✓ Update Room

                </button>

            </div>


        </form>

    </section>

</main>


</body>
</html>