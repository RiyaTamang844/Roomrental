<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$navActive = $activePage ?? basename($_SERVER['PHP_SELF']);
$navLoggedIn = isset($_SESSION['isLogged_in']) && $_SESSION['isLogged_in'] === true;
$navUserId = (int)($_SESSION['user_id'] ?? 0);
$navUserName = $_SESSION['user_name'] ?? 'User';
$navInitials = strtoupper(substr(trim($navUserName), 0, 2));
$navIsAdmin = function_exists('isAdminSession') ? isAdminSession() : (isset($_SESSION['user_type']) && strtolower(trim($_SESSION['user_type'])) === 'admin');
$navPendingIncoming = 0;
if ($navLoggedIn && !$navIsAdmin && $navUserId > 0 && isset($conn)) {
    $pStmt = @mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM bookings b INNER JOIN roomdetails r ON b.RoomID = r.RoomID WHERE r.User_ID = ? AND LOWER(TRIM(b.Status)) = 'pending'");
    if ($pStmt) {
        mysqli_stmt_bind_param($pStmt, "i", $navUserId);
        mysqli_stmt_execute($pStmt);
        $pRes = mysqli_stmt_get_result($pStmt);
        $navPendingIncoming = (int)(mysqli_fetch_assoc($pRes)['cnt'] ?? 0);
        mysqli_stmt_close($pStmt);
    }
}
?>
<header class="navbar">
    <div class="nav-container">
        <a href="<?php echo $navIsAdmin ? 'admin.php' : 'index.php'; ?>" class="logo">
            <span class="logo-mark" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 11L12 3l9 8"></path>
                    <path d="M5 10v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V10"></path>
                    <path d="M12 21v-6"></path>
                </svg>
            </span>
            <span class="logo-text-wrap">
                <span class="logo-room">Room</span><span class="logo-finder">Finder</span>
            </span>
        </a>

        <nav class="nav-links" aria-label="Main navigation">
            <?php if ($navIsAdmin): ?>
                <a href="admin.php" class="nav-link nav-admin-link <?php echo in_array($navActive, ['admin.php', 'admin_booking.php', 'admin_bookings.php'], true) ? 'active' : ''; ?>">Admin Panel</a>
            <?php else: ?>
                <a href="index.php" class="nav-link <?php echo $navActive === 'index.php' ? 'active' : ''; ?>">Home</a>
                <a href="room.php" class="nav-link <?php echo in_array($navActive, ['room.php', 'view.php', 'book.php'], true) ? 'active' : ''; ?>">Explore</a>
                <a href="addroom.php" class="nav-link <?php echo $navActive === 'addroom.php' ? 'active' : ''; ?>">List a Room</a>
                <a href="update.php" class="nav-link <?php echo in_array($navActive, ['update.php', 'updateroom.php', 'delete.php', 'deleteroom.php'], true) ? 'active' : ''; ?>">My Listings</a>
                <?php if ($navLoggedIn): ?>
                    <a href="mybookings.php" class="nav-link <?php echo in_array($navActive, ['mybookings.php', 'booking.php'], true) ? 'active' : ''; ?>">
                        Bookings<?php if ($navPendingIncoming > 0): ?> <span class="nav-bookings-count"><?php echo $navPendingIncoming; ?></span><?php endif; ?>
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>

        <div class="nav-actions">
            <?php if ($navLoggedIn): ?>
                <span class="nav-user-pill">
                    <span class="nav-user-avatar"><?php echo htmlspecialchars($navInitials); ?></span>
                    <span class="nav-user-name"><?php echo htmlspecialchars($navUserName); ?></span>
                </span>
                <a href="logout.php" class="nav-auth-outline">Logout</a>
            <?php else: ?>
                <a href="login.php" class="nav-auth-outline">Sign In</a>
                <a href="signup.php" class="nav-auth-solid">Join Free</a>
            <?php endif; ?>
        </div>
    </div>
</header>
