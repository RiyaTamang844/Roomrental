<?php
$footerIsAdmin = function_exists('isAdminSession')
    ? isAdminSession()
    : (isset($_SESSION['user_type']) && strtolower(trim($_SESSION['user_type'])) === 'admin');
$footerLoggedIn = isset($_SESSION['isLogged_in']) && $_SESSION['isLogged_in'] === true;
?>
<footer class="site-footer">
    <div class="site-footer-grid">
        <div class="footer-brand">
            <a href="index.php" class="logo">
                <span class="logo-mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 11L12 3l9 8"></path>
                        <path d="M5 10v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V10"></path>
                        <path d="M12 21v-6"></path>
                    </svg>
                </span>
                <span class="logo-text-wrap">
                    <span class="logo-room">RoomMate</span><span class="logo-finder">Finder</span>
                </span>
            </a>
            <p class="footer-brand-desc">A simpler, warmer way to list spare rooms and find verified living spaces across Nepal. One account lets you do both.</p>
        </div>

        <?php if ($footerIsAdmin): ?>
            <div class="footer-col">
                <h4>Administration</h4>
                <ul>
                    <li><a href="admin.php?tab=users">Manage Users</a></li>
                    <li><a href="admin.php?tab=rooms">Available Listings</a></li>
                    <li><a href="admin.php?tab=bookings">Booking Totals</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Site</h4>
                <ul>
                    <li><a href="index.php">Homepage</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </div>
            <div class="footer-col"></div>
        <?php else: ?>
            <div class="footer-col">
                <h4>Explore</h4>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="room.php">All Open Rooms</a></li>
                    <li><a href="room.php?location=Kathmandu">Kathmandu</a></li>
                    <li><a href="room.php?location=Lalitpur">Lalitpur</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Manage</h4>
                <ul>
                    <li><a href="addroom.php">List a Room</a></li>
                    <li><a href="update.php">My Listings</a></li>
                    <li><a href="mybookings.php">Bookings</a></li>
                    <li><a href="notifications.php">Notifications</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Account</h4>
                <ul>
                    <?php if ($footerLoggedIn): ?>
                        <li><a href="mybookings.php?tab=sent">My Requests</a></li>
                        <li><a href="mybookings.php?tab=received">Incoming Requests</a></li>
                        <li><a href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="login.php">Sign In</a></li>
                        <li><a href="signup.php">Create Account</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

    <div class="footer-bottom-bar">
        <span>&copy; <?php echo date('Y'); ?> RoomMate Finder.</span>
        <span>Direct owner approvals &amp; live availability.</span>
    </div>
</footer>
