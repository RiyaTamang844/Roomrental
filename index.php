<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>RoomMate Finder</title>

    <link rel="stylesheet" href="style.css">

    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">

     
</head>

<body>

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


    <!-- ================= HERO SECTION ================= -->

    <section class="hero">

        <div class="hero-content">

            <h1>
                Find your perfect room
                <span>—</span>
                and the perfect roommate
            </h1>

            <p class="hero-description">

                Search rooms by location, price, type & availability.
                Stay alone, or let our smart matcher recommend
                compatible roommates for you.

            </p>


            <!-- Stay Alone / Roommate -->

            <div class="mode-toggle">

                <button class="mode-btn active">
                    🧍 &nbsp; Stay Alone
                </button>

                <button class="mode-btn">
                    👥 &nbsp; Find a Roommate
                </button>

            </div>


            <p class="mode-message">

                You're browsing solo — we'll show all rooms,
                no roommate needed.

            </p>

        </div>

    </section>


    <!-- ================= SEARCH SECTION ================= -->

    <section class="search-wrapper">

        <div class="search-box">


            <!-- Location -->

            <div class="search-field">

                <label>
                    📍 LOCATION
                </label>

                <select>

                    <option>
                        All Locations
                    </option>

                    <option>
                        Kathmandu
                    </option>

                    <option>
                        Lalitpur
                    </option>

                    <option>
                        Bhaktapur
                    </option>

                    <option>
                        Pokhara
                    </option>

                    <option>
                        Biratnagar
                    </option>

                </select>

            </div>


            <!-- Minimum Price -->

            <div class="search-field">

                <label>
                    💰 MIN PRICE (RS.)
                </label>

                <input type="number" placeholder="Any">

            </div>


            <!-- Maximum Price -->

            <div class="search-field">

                <label>
                    💰 MAX PRICE (RS.)
                </label>

                <input type="number" placeholder="Any">

            </div>


            <!-- Room Type -->

            <div class="search-field">

                <label>
                    🛏 ROOM TYPE
                </label>

                <select>

                    <option>
                        All Types
                    </option>

                    <option>
                        Single Room
                    </option>

                    <option>
                        Double Room
                    </option>

                    <option>
                        Shared Room
                    </option>

                    <option>
                        Studio Apartment
                    </option>

                </select>

            </div>


            <!-- Availability -->

            <div class="search-field">

                <label>
                    🗓 AVAILABILITY
                </label>

                <select>

                    <option>
                        Any
                    </option>

                    <option>
                        Available
                    </option>

                    <option>
                        Not Available
                    </option>

                </select>

            </div>


            <!-- Search -->

            <button class="search-btn">
                🔍 Search
            </button>

        </div>

    </section>


    <!-- ================= FEATURED ROOMS ================= -->

    <section class="featured-section">


        <!-- Heading -->

        <div class="section-header">

            <div>

                <h2>
                    ✨ Featured Rooms
                </h2>

                <p>
                    Top-rated rooms available right now
                </p>

            </div>


            <a href="rooms.html" class="browse-btn">
                Browse All Rooms →
            </a>

        </div>


        <!-- Room Cards -->

        <div class="room-grid">


            <!-- ROOM 1 -->

            <div class="room-card">

                <div class="card-top">

                    <span class="available">
                        ● Available
                    </span>

                    <span class="room-type">
                        Double Room
                    </span>

                    <button class="favorite">
                        ♡
                    </button>

                </div>


                <div class="room-image image-one">

                    <span>
                        🛏️
                    </span>

                </div>


                <div class="room-content">

                    <h3>
                        Comfortable Double Room
                    </h3>

                    <p class="location">
                        📍 Lagankhel, Lalitpur
                    </p>

                    <div class="card-bottom">

                        <strong>
                            Rs. 15,000
                        </strong>

                        <span>
                            / month
                        </span>

                    </div>

                </div>

            </div>


            <!-- ROOM 2 -->

            <div class="room-card">

                <div class="card-top">

                    <span class="available">
                        ● Available
                    </span>

                    <span class="room-type">
                        Studio Apartment
                    </span>

                    <button class="favorite">
                        ♡
                    </button>

                </div>


                <div class="room-image image-two">

                    <span>
                        🏢
                    </span>

                </div>


                <div class="room-content">

                    <h3>
                        Modern Studio Apartment
                    </h3>

                    <p class="location">
                        📍 Baneshwor, Kathmandu
                    </p>

                    <div class="card-bottom">

                        <strong>
                            Rs. 20,000
                        </strong>

                        <span>
                            / month
                        </span>

                    </div>

                </div>

            </div>


            <!-- ROOM 3 -->

            <div class="room-card">

                <div class="card-top">

                    <span class="available">
                        ● Available
                    </span>

                    <span class="room-type">
                        Single Room
                    </span>

                    <button class="favorite">
                        ♡
                    </button>

                </div>


                <div class="room-image image-three">

                    <span>
                        🛏️
                    </span>

                </div>


                <div class="room-content">

                    <h3>
                        Peaceful Single Room
                    </h3>

                    <p class="location">
                        📍 Patan, Lalitpur
                    </p>

                    <div class="card-bottom">

                        <strong>
                            Rs. 10,000
                        </strong>

                        <span>
                            / month
                        </span>

                    </div>

                </div>

            </div>


        </div>

    </section>


    <!-- ================= FOOTER ================= -->

    <footer class="footer">

        <p>
            © 2026 RoomMate Finder. All Rights Reserved.
        </p>

    </footer>

</body>

</html>
