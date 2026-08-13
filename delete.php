<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Delete Room | RoomMate Finder</title>

    <link rel="stylesheet" href="delete-room.css">

    <link rel="preconnect"
          href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet">

    <link rel="stylesheet" href="delete.css">

</head>


<body>


<!-- ================= NAVBAR ================= -->

<header class="header">


    <div class="logo">

        <span class="logo-icon">
            ⌂
        </span>

        <span class="logo-room">
            RoomMate
        </span>

        <span class="logo-finder">
            Finder
        </span>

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
                Delete Room
            </h1>

            <p>
                Remove a room listing from RoomMate Finder.
            </p>

        </div>


        <a href="dashboard.php"
           class="back-btn">

            ← Back to Dashboard

        </a>

    </div>



    <!-- ================= DELETE CARD ================= -->

    <section class="delete-card">


        <div class="warning-icon">
            ⚠
        </div>


        <h2>
            Delete Room Listing
        </h2>


        <p class="warning-text">

            Enter the Room ID of the room you want to delete.

            <br>

            This action cannot be undone.

        </p>



        <!-- Room ID -->

        <div class="room-id">

            <label for="roomID">
                Room ID
            </label>

            <div class="id-row">

                <input
                    type="number"
                    id="roomID"
                    placeholder="Enter Room ID"
                    value="1">

                <button class="load-btn">
                    Search
                </button>

            </div>

        </div>



        <!-- ================= ROOM PREVIEW ================= -->

        <div class="room-preview">


            <div class="room-image">

                🏠

            </div>


            <div class="room-info">


                <div class="status">
                    ● Available
                </div>


                <h3>
                    Comfortable Double Room near Patan
                </h3>


                <p>
                    📍 Lagankhel, Lalitpur
                </p>


                <p class="rent">
                    Rs. 15,000
                    <span>
                        / month
                    </span>
                </p>


                <div class="room-type">
                    Double Room
                </div>


            </div>

        </div>



        <!-- ================= CONFIRMATION ================= -->

        <div class="confirmation">


            <div class="confirmation-icon">
                !
            </div>


            <div>

                <strong>
                    Are you sure you want to delete this room?
                </strong>

                <p>
                    The room listing will be permanently removed.
                </p>

            </div>

        </div>



        <!-- ================= BUTTONS ================= -->

        <div class="delete-buttons">


            <a href="dashboard.php"
               class="cancel-btn">

                Cancel

            </a>


            <button
                type="button"
                class="delete-btn">

                🗑 Delete Room

            </button>


        </div>


    </section>

</main>


</body>

</html>