<?php
include 'conn.php';
include 'authGuard.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = (int)$_SESSION['user_id'];
$isAdmin = isAdminSession();
if ($isAdmin) {
    header("Location: admin.php");
    exit();
}
$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['cancel_booking_id'])) {
    $cancelId = (int)$_POST['cancel_booking_id'];
    if ($cancelId > 0) {
        $cancelStmt = mysqli_prepare($conn, "DELETE FROM bookings WHERE BookingID = ? AND User_ID = ? AND LOWER(TRIM(Status)) = 'pending'");
        mysqli_stmt_bind_param($cancelStmt, "ii", $cancelId, $userId);
        if (mysqli_stmt_execute($cancelStmt) && mysqli_stmt_affected_rows($cancelStmt) > 0) {
            $delNotif = mysqli_prepare($conn, "DELETE FROM notifications WHERE BookingID = ? AND Type = 'booking_request'");
            mysqli_stmt_bind_param($delNotif, "i", $cancelId);
            mysqli_stmt_execute($delNotif);
            mysqli_stmt_close($delNotif);
            $message = "Booking request #$cancelId has been cancelled.";
            $messageType = "success";
        } else {
            $message = "Unable to cancel this request. It may already have been processed.";
            $messageType = "error";
        }
        mysqli_stmt_close($cancelStmt);
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['booking_decision'])) {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $decision = trim($_POST['decision'] ?? '');
    $res = processBookingDecision($conn, $bookingId, $decision, $userId, $isAdmin);
    $message = $res['message'];
    $messageType = $res['ok'] ? 'success' : 'error';
}

$tab = strtolower(trim($_GET['tab'] ?? 'sent'));
if (!in_array($tab, ['sent', 'received'], true)) $tab = 'sent';
$filter = strtolower(trim($_GET['filter'] ?? 'all'));

$sentStmt = mysqli_prepare($conn, "SELECT b.*, r.Title, r.Rent, r.RoomType, r.District, r.Localarea, u.Full_Name AS OwnerName, u.Phone AS OwnerPhone, u.Email AS OwnerEmail, (SELECT Imageurl FROM image WHERE RoomID = r.RoomID LIMIT 1) AS Imageurl FROM bookings b LEFT JOIN roomdetails r ON b.RoomID = r.RoomID LEFT JOIN users u ON r.User_ID = u.User_ID WHERE b.User_ID = ? ORDER BY b.BookingDate DESC");
mysqli_stmt_bind_param($sentStmt, "i", $userId);
mysqli_stmt_execute($sentStmt);
$sentRes = mysqli_stmt_get_result($sentStmt);
$sentBookings = [];
$sentCounts = ['all' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
if ($sentRes) {
    while ($row = mysqli_fetch_assoc($sentRes)) {
        $sentBookings[] = $row;
        $sentCounts['all']++;
        $st = strtolower(trim($row['Status']));
        if (isset($sentCounts[$st])) $sentCounts[$st]++;
    }
}
mysqli_stmt_close($sentStmt);

$recvStmt = mysqli_prepare($conn, "SELECT b.*, r.Title, r.Rent, r.RoomType, r.District, r.Localarea, (SELECT Imageurl FROM image WHERE RoomID = r.RoomID LIMIT 1) AS Imageurl FROM bookings b INNER JOIN roomdetails r ON b.RoomID = r.RoomID WHERE r.User_ID = ? ORDER BY b.BookingDate DESC");
mysqli_stmt_bind_param($recvStmt, "i", $userId);
mysqli_stmt_execute($recvStmt);
$recvRes = mysqli_stmt_get_result($recvStmt);
$recvBookings = [];
$recvCounts = ['all' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
if ($recvRes) {
    while ($row = mysqli_fetch_assoc($recvRes)) {
        $recvBookings[] = $row;
        $recvCounts['all']++;
        $st = strtolower(trim($row['Status']));
        if (isset($recvCounts[$st])) $recvCounts[$st]++;
    }
}
mysqli_stmt_close($recvStmt);

$activeList = $tab === 'received' ? $recvBookings : $sentBookings;
$activeCounts = $tab === 'received' ? $recvCounts : $sentCounts;
$filteredBookings = array_filter($activeList, function ($b) use ($filter) {
    if ($filter === 'all') return true;
    return strtolower(trim($b['Status'])) === $filter;
});

$activePage = 'mybookings.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings | RoomMate Finder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&family=Fraunces:ital,opsz,wght@0,9..144,400..700;1,9..144,400..600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=<?php echo @filemtime('style.css'); ?>">

    <style>
        .bookings-shell {
            width: 1140px;
            max-width: 94%;
            margin: 40px auto 76px;
            flex: 1;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            flex-wrap: wrap;
            padding-bottom: 22px;
            border-bottom: 1px solid var(--rule);
            margin-bottom: 24px;
        }

        .page-header h1 {
            font-size: clamp(28px, 3.6vw, 40px);
            font-weight: 500;
            margin-top: 8px;
        }

        .page-header p { color: var(--ink-muted); font-size: 14.5px; margin-top: 4px; }

        .mode-tabs {
            display: flex;
            gap: 28px;
            border-bottom: 1px solid var(--rule);
            margin-bottom: 22px;
        }

        .mode-tab {
            position: relative;
            padding: 12px 0;
            text-decoration: none;
            font-weight: 700;
            font-size: 14.5px;
            color: var(--ink-muted);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .mode-tab.active { color: var(--ink); }
        .mode-tab.active::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            bottom: -1px;
            height: 3px;
            background: var(--amber);
        }

        .pending-dot {
            font-size: 11px;
            font-weight: 800;
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--amber);
            color: var(--olive-900);
        }

        .filter-row { display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap; }

        .filter-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 999px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            background: var(--surface);
            border: 1px solid var(--rule);
            color: var(--ink-soft);
        }

        .filter-pill.active {
            background: var(--olive);
            border-color: var(--olive);
            color: var(--sun);
        }

        .ticket-card {
            background: var(--surface);
            border: 1px solid var(--rule);
            border-radius: var(--radius-md);
            padding: 22px;
            margin-bottom: 18px;
            display: grid;
            grid-template-columns: 120px 1fr;
            gap: 22px;
            align-items: start;
        }

        .ticket-thumb {
            width: 120px;
            height: 110px;
            border-radius: var(--radius-sm);
            object-fit: cover;
            display: block;
            background: var(--rule-soft);
        }

        .ticket-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .ticket-top h2 { font-size: 21px; font-weight: 600; }
        .ticket-loc { font-size: 13px; color: var(--ink-muted); margin-top: 2px; }

        .status-badge {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            padding: 5px 11px;
            border-radius: 999px;
        }

        .status-pending { background: var(--warning-bg); color: var(--warning); border: 1px solid var(--warning-border); }
        .status-approved { background: var(--success-bg); color: var(--success); border: 1px solid var(--success-border); }
        .status-rejected { background: var(--danger-bg); color: var(--danger); border: 1px solid var(--danger-border); }

        .ticket-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 10px;
            padding: 12px 14px;
            background: var(--surface-warm);
            border: 1px solid var(--rule-soft);
            border-radius: var(--radius-xs);
            margin-bottom: 12px;
        }

        .meta-lbl {
            display: block;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--ink-muted);
        }

        .meta-val { font-size: 13.5px; font-weight: 700; color: var(--ink); font-variant-numeric: tabular-nums; }

        .status-box {
            padding: 12px 15px;
            border-radius: var(--radius-xs);
            font-size: 13.5px;
            margin-bottom: 12px;
        }

        .status-box.approved { background: var(--success-bg); border: 1px solid var(--success-border); color: var(--success); }
        .status-box.pending { background: var(--warning-bg); border: 1px solid var(--warning-border); color: var(--warning); }
        .status-box.rejected { background: var(--danger-bg); border: 1px solid var(--danger-border); color: var(--danger); }

        .owner-contact {
            margin-top: 6px;
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            font-weight: 700;
        }

        .owner-contact a { color: var(--olive); }

        .ticket-msg {
            font-size: 13px;
            color: var(--ink-soft);
            border-left: 2px solid var(--amber);
            padding: 6px 12px;
            margin-bottom: 12px;
            font-style: italic;
        }

        .ticket-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding-top: 12px;
            border-top: 1px solid var(--rule-soft);
            flex-wrap: wrap;
        }

        .action-group { display: flex; gap: 8px; flex-wrap: wrap; }

        .bookings-explore-link,
        .ticket-view-link,
        .ticket-approve-btn,
        .ticket-decline-btn,
        .ticket-empty-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 38px;
            padding: 0 16px;
            border-radius: var(--radius-sm);
            font-family: var(--font-sans);
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease;
        }

        .bookings-explore-link,
        .ticket-empty-link {
            height: 44px;
            padding: 0 22px;
            background: var(--olive);
            color: #ffffff;
            border: 1.5px solid var(--olive);
        }

        .bookings-explore-link:hover,
        .ticket-empty-link:hover {
            background: var(--olive-700);
        }

        .ticket-approve-btn {
            background: var(--olive);
            color: #ffffff;
            border: 1.5px solid var(--olive);
        }

        .ticket-approve-btn:hover { background: var(--olive-700); }

        .ticket-decline-btn {
            background: var(--surface);
            color: var(--danger);
            border: 1.5px solid var(--danger-border);
        }

        .ticket-decline-btn:hover { background: var(--danger-bg); }

        .ticket-view-link {
            background: var(--surface);
            color: var(--ink);
            border: 1.5px solid var(--rule);
        }

        .ticket-view-link:hover { border-color: var(--olive); color: var(--olive); }

        .empty-state-box {
            background: var(--surface);
            border: 1px solid var(--rule);
            border-radius: var(--radius-lg);
            padding: 68px 28px;
            text-align: center;
        }

        .empty-state-box h2 { font-size: 26px; margin-bottom: 8px; }
        .empty-state-box p { color: var(--ink-muted); max-width: 440px; margin: 0 auto 22px; }

        @media (max-width: 700px) {
            .ticket-card { grid-template-columns: 1fr; }
            .ticket-thumb { width: 100%; height: 170px; }
        }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="bookings-shell">
        <?php if (!empty($message)): ?>
            <div class="alert-box <?php echo $messageType; ?>">
                <span><?php echo htmlspecialchars($message); ?></span>
            </div>
        <?php endif; ?>

        <div class="page-header">
            <div>
                <div class="eyebrow">Reservations</div>
                <h1>Bookings</h1>
                <p>Manage rooms you requested to rent and approve requests on rooms you listed.</p>
            </div>
            <a href="room.php" class="bookings-explore-link">Explore Open Rooms</a>
        </div>

        <div class="mode-tabs">
            <a href="mybookings.php?tab=sent" class="mode-tab <?php echo $tab === 'sent' ? 'active' : ''; ?>">
                My Requests (<?php echo $sentCounts['all']; ?>)
            </a>
            <a href="mybookings.php?tab=received" class="mode-tab <?php echo $tab === 'received' ? 'active' : ''; ?>">
                Incoming Requests (<?php echo $recvCounts['all']; ?>)
                <?php if ($recvCounts['pending'] > 0): ?>
                    <span class="pending-dot"><?php echo $recvCounts['pending']; ?></span>
                <?php endif; ?>
            </a>
        </div>

        <div class="filter-row">
            <a href="mybookings.php?tab=<?php echo $tab; ?>&filter=all" class="filter-pill <?php echo $filter === 'all' ? 'active' : ''; ?>">All (<?php echo $activeCounts['all']; ?>)</a>
            <a href="mybookings.php?tab=<?php echo $tab; ?>&filter=pending" class="filter-pill <?php echo $filter === 'pending' ? 'active' : ''; ?>">Pending (<?php echo $activeCounts['pending']; ?>)</a>
            <a href="mybookings.php?tab=<?php echo $tab; ?>&filter=approved" class="filter-pill <?php echo $filter === 'approved' ? 'active' : ''; ?>">Approved (<?php echo $activeCounts['approved']; ?>)</a>
            <a href="mybookings.php?tab=<?php echo $tab; ?>&filter=rejected" class="filter-pill <?php echo $filter === 'rejected' ? 'active' : ''; ?>">Declined (<?php echo $activeCounts['rejected']; ?>)</a>
        </div>

        <?php if (!empty($filteredBookings)): ?>
            <?php foreach ($filteredBookings as $b): ?>
                <?php
                    $st = strtolower(trim($b['Status']));
                    $imgUrl = !empty($b['Imageurl'])
                        ? htmlspecialchars($b['Imageurl'])
                        : 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80';
                ?>
                <article class="ticket-card">
                    <img src="<?php echo $imgUrl; ?>" alt="Room image" class="ticket-thumb">
                    <div>
                        <div class="ticket-top">
                            <div>
                                <h2><?php echo htmlspecialchars($b['Title'] ?? 'Room Listing'); ?></h2>
                                <p class="ticket-loc"><?php echo htmlspecialchars(($b['Localarea'] ?? '') . ', ' . ($b['District'] ?? '')); ?></p>
                            </div>
                            <span class="status-badge status-<?php echo htmlspecialchars($st); ?>">
                                <?php echo $st === 'rejected' ? 'Declined' : htmlspecialchars(ucfirst($st)); ?>
                            </span>
                        </div>

                        <div class="ticket-meta">
                            <?php if ($tab === 'received'): ?>
                                <div><span class="meta-lbl">Applicant</span><span class="meta-val"><?php echo htmlspecialchars($b['FullName']); ?></span></div>
                                <div><span class="meta-lbl">Phone</span><span class="meta-val"><?php echo htmlspecialchars($b['Phone']); ?></span></div>
                            <?php else: ?>
                                <div><span class="meta-lbl">Rent</span><span class="meta-val" style="color: var(--olive);">Rs. <?php echo number_format($b['Rent'] ?? 0); ?>/mo</span></div>
                                <div><span class="meta-lbl">Type</span><span class="meta-val"><?php echo htmlspecialchars($b['RoomType'] ?? 'N/A'); ?></span></div>
                            <?php endif; ?>
                            <div><span class="meta-lbl">Move-in</span><span class="meta-val"><?php echo htmlspecialchars($b['MoveInDate']); ?></span></div>
                            <div><span class="meta-lbl">Duration</span><span class="meta-val"><?php echo htmlspecialchars($b['Duration'] ?: 'Flexible'); ?></span></div>
                            <div><span class="meta-lbl">Reference</span><span class="meta-val">#BK-<?php echo (int)$b['BookingID']; ?></span></div>
                        </div>

                        <?php if ($tab === 'sent'): ?>
                            <?php if ($st === 'approved'): ?>
                                <div class="status-box approved">
                                    <strong>Approved — reach out to finalize move-in.</strong>
                                    <div class="owner-contact">
                                        <span>Owner: <?php echo htmlspecialchars($b['OwnerName'] ?? 'Member'); ?></span>
                                        <?php if (!empty($b['OwnerPhone'])): ?><a href="tel:<?php echo htmlspecialchars($b['OwnerPhone']); ?>"><?php echo htmlspecialchars($b['OwnerPhone']); ?></a><?php endif; ?>
                                        <?php if (!empty($b['OwnerEmail'])): ?><a href="mailto:<?php echo htmlspecialchars($b['OwnerEmail']); ?>"><?php echo htmlspecialchars($b['OwnerEmail']); ?></a><?php endif; ?>
                                    </div>
                                </div>
                            <?php elseif ($st === 'rejected'): ?>
                                <div class="status-box rejected">Declined — explore other open rooms anytime.</div>
                            <?php else: ?>
                                <div class="status-box pending">Awaiting owner approval. You will be alerted as soon as they respond.</div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (!empty($b['Message'])): ?>
                            <div class="ticket-msg">"<?php echo htmlspecialchars($b['Message']); ?>"</div>
                        <?php endif; ?>

                        <div class="ticket-actions">
                            <a href="view.php?room_id=<?php echo (int)$b['RoomID']; ?>" class="ticket-view-link">View Room</a>
                            <div class="action-group">
                                <?php if ($tab === 'sent' && $st === 'pending'): ?>
                                    <form method="POST" onsubmit="return confirm('Cancel this booking request?');" style="margin:0;">
                                        <input type="hidden" name="cancel_booking_id" value="<?php echo (int)$b['BookingID']; ?>">
                                        <button type="submit" class="ticket-decline-btn">Cancel Request</button>
                                    </form>
                                <?php elseif ($tab === 'received' && $st === 'pending'): ?>
                                    <form method="POST" style="margin:0;">
                                        <input type="hidden" name="booking_decision" value="1">
                                        <input type="hidden" name="booking_id" value="<?php echo (int)$b['BookingID']; ?>">
                                        <input type="hidden" name="decision" value="Approved">
                                        <button type="submit" class="ticket-approve-btn">Approve &amp; Reserve</button>
                                    </form>
                                    <form method="POST" onsubmit="return confirm('Decline this booking request?');" style="margin:0;">
                                        <input type="hidden" name="booking_decision" value="1">
                                        <input type="hidden" name="booking_id" value="<?php echo (int)$b['BookingID']; ?>">
                                        <input type="hidden" name="decision" value="Rejected">
                                        <button type="submit" class="ticket-decline-btn">Decline</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state-box">
                <h2>No <?php echo $tab === 'received' ? 'incoming requests' : 'bookings'; ?> yet</h2>
                <p><?php echo $tab === 'received' ? 'When another user requests one of your rooms, it will appear here and trigger a notification.' : 'Explore our open listings and submit a request when you find the right space.'; ?></p>
                <a href="<?php echo $tab === 'received' ? 'addroom.php' : 'room.php'; ?>" class="ticket-empty-link">
                    <?php echo $tab === 'received' ? 'List a Room' : 'Explore Open Rooms'; ?>
                </a>
            </div>
        <?php endif; ?>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
