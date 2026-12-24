<?php
include 'conn.php';
include 'authGuard.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = (int)$_SESSION['user_id'];
$isAdmin = isAdminSession();
$flashMessage = "";
$flashType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['booking_decision'])) {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $decision = trim($_POST['decision'] ?? '');
    $res = processBookingDecision($conn, $bookingId, $decision, $userId, $isAdmin);
    $flashMessage = $res['message'];
    $flashType = $res['ok'] ? 'success' : 'error';
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['mark_read_id'])) {
    $nid = (int)$_POST['mark_read_id'];
    $stmt = mysqli_prepare($conn, "UPDATE notifications SET IsRead = 1 WHERE NotificationID = ? AND User_ID = ?");
    mysqli_stmt_bind_param($stmt, "ii", $nid, $userId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['mark_all_read'])) {
    $stmt = mysqli_prepare($conn, "UPDATE notifications SET IsRead = 1 WHERE User_ID = ?");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $flashMessage = "All notifications marked as read.";
    $flashType = "success";
}

$filter = strtolower(trim($_GET['filter'] ?? 'all'));
if (!in_array($filter, ['all', 'unread', 'requests'], true)) {
    $filter = 'all';
}

$sql = "SELECT n.*,
               b.FullName AS ApplicantName,
               b.Phone AS ApplicantPhone,
               b.MoveInDate,
               b.Duration,
               b.Message AS ApplicantMessage,
               b.Status AS BookingStatus,
               r.Title AS RoomTitle,
               r.Rent,
               r.Localarea,
               r.District,
               r.User_ID AS RoomOwnerID
        FROM notifications n
        LEFT JOIN bookings b ON n.BookingID = b.BookingID
        LEFT JOIN roomdetails r ON n.RoomID = r.RoomID
        WHERE n.User_ID = ?
        ORDER BY n.IsRead ASC, n.CreatedAt DESC, n.NotificationID DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$notifications = [];
$counts = ['all' => 0, 'unread' => 0, 'requests' => 0];
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $notifications[] = $row;
        $counts['all']++;
        if ((int)$row['IsRead'] === 0) $counts['unread']++;
        if ($row['Type'] === 'booking_request') $counts['requests']++;
    }
}
mysqli_stmt_close($stmt);

$filtered = array_filter($notifications, function ($n) use ($filter) {
    if ($filter === 'unread') return (int)$n['IsRead'] === 0;
    if ($filter === 'requests') return $n['Type'] === 'booking_request';
    return true;
});

$activePage = 'notifications.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | RoomMate Finder</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400&family=Fraunces:ital,opsz,wght@0,9..144,400..700;1,9..144,400..600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=<?php echo @filemtime('style.css'); ?>">

    <style>
        .inbox-shell {
            width: 980px;
            max-width: 94%;
            margin: 40px auto 76px;
            flex: 1;
        }

        .inbox-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            flex-wrap: wrap;
            padding-bottom: 22px;
            border-bottom: 1px solid var(--rule);
            margin-bottom: 24px;
        }

        .inbox-header h1 {
            font-size: clamp(28px, 3.6vw, 40px);
            font-weight: 500;
            margin-top: 8px;
        }

        .inbox-header p {
            color: var(--ink-muted);
            font-size: 14.5px;
            margin-top: 4px;
        }

        .filter-row {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .filter-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 16px;
            border-radius: 999px;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 600;
            background: var(--surface);
            border: 1px solid var(--rule);
            color: var(--ink-soft);
            transition: all 0.18s var(--ease);
        }

        .filter-pill:hover { border-color: var(--olive); color: var(--olive); }

        .filter-pill.active {
            background: var(--olive);
            border-color: var(--olive);
            color: var(--sun);
        }

        .pill-count {
            font-size: 11px;
            font-weight: 700;
            padding: 1px 7px;
            border-radius: 999px;
            background: var(--rule-soft);
            color: var(--ink);
        }

        .filter-pill.active .pill-count {
            background: rgba(237, 218, 94, 0.24);
            color: var(--sun);
        }

        .notif-card {
            background: var(--surface);
            border: 1px solid var(--rule);
            border-left: 4px solid var(--rule);
            border-radius: var(--radius-md);
            padding: 24px;
            margin-bottom: 16px;
            display: flex;
            gap: 18px;
            align-items: flex-start;
            transition: box-shadow 0.2s var(--ease);
        }

        .notif-card.unread { border-left-color: var(--amber); background: #fffef9; }
        .notif-card.type-booking_approved { border-left-color: var(--leaf); }
        .notif-card.type-booking_rejected { border-left-color: var(--danger); }
        .notif-card:hover { box-shadow: var(--shadow-card); }

        .notif-icon {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .notif-icon.booking_request { background: var(--sun-soft); color: var(--olive); border: 1px solid var(--sun); }
        .notif-icon.booking_approved { background: var(--success-bg); color: var(--success); border: 1px solid var(--success-border); }
        .notif-icon.booking_rejected { background: var(--danger-bg); color: var(--danger); border: 1px solid var(--danger-border); }
        .notif-icon.info { background: var(--rule-soft); color: var(--ink-muted); }

        .notif-body { flex: 1; min-width: 0; }

        .notif-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 6px;
            flex-wrap: wrap;
        }

        .notif-title-wrap {
            display: flex;
            align-items: center;
            gap: 9px;
            flex-wrap: wrap;
        }

        .notif-title {
            font-family: var(--font-display);
            font-size: 20px;
            font-weight: 600;
            color: var(--ink);
        }

        .new-tag {
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--amber);
            color: var(--olive-900);
        }

        .status-pill {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 3px 9px;
            border-radius: 999px;
        }

        .status-pill.pending { background: var(--warning-bg); color: var(--warning); border: 1px solid var(--warning-border); }
        .status-pill.approved { background: var(--success-bg); color: var(--success); border: 1px solid var(--success-border); }
        .status-pill.rejected { background: var(--danger-bg); color: var(--danger); border: 1px solid var(--danger-border); }

        .notif-time { font-size: 12.5px; color: var(--ink-muted); }
        .notif-message { font-size: 14.5px; color: var(--ink-soft); line-height: 1.58; margin-bottom: 14px; }

        .meta-strip {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(145px, 1fr));
            gap: 10px;
            padding: 13px 15px;
            background: var(--surface-warm);
            border: 1px solid var(--rule);
            border-radius: var(--radius-sm);
            margin-bottom: 14px;
        }

        .meta-lbl {
            display: block;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--ink-muted);
        }

        .meta-val { font-size: 13.5px; font-weight: 700; color: var(--ink); }

        .applicant-note {
            font-size: 13.5px;
            color: var(--ink-soft);
            background: var(--surface-warm);
            border-left: 2px solid var(--amber);
            padding: 9px 13px;
            border-radius: 4px;
            margin-bottom: 14px;
            font-style: italic;
        }

        .notif-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

        .notif-mark-all-btn,
        .notif-empty-link,
        .notif-approve-btn,
        .notif-decline-btn,
        .notif-secondary-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 40px;
            padding: 0 18px;
            border-radius: var(--radius-sm);
            font-family: var(--font-sans);
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease;
        }

        .notif-approve-btn,
        .notif-empty-link {
            background: var(--olive);
            color: #ffffff;
            border: 1.5px solid var(--olive);
        }

        .notif-approve-btn:hover,
        .notif-empty-link:hover {
            background: var(--olive-700);
        }

        .notif-decline-btn {
            background: var(--surface);
            color: var(--danger);
            border: 1.5px solid var(--danger-border);
        }

        .notif-decline-btn:hover {
            background: var(--danger-bg);
        }

        .notif-mark-all-btn,
        .notif-secondary-btn {
            background: var(--surface);
            color: var(--ink);
            border: 1.5px solid var(--rule);
        }

        .notif-mark-all-btn:hover,
        .notif-secondary-btn:hover {
            border-color: var(--olive);
            color: var(--olive);
        }

        .empty-inbox {
            background: var(--surface);
            border: 1px solid var(--rule);
            border-radius: var(--radius-lg);
            padding: 68px 28px;
            text-align: center;
        }

        .empty-inbox h2 { font-size: 26px; margin-bottom: 8px; }
        .empty-inbox p { color: var(--ink-muted); max-width: 440px; margin: 0 auto 22px; }

        @media (max-width: 640px) {
            .notif-card { flex-direction: column; }
        }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="inbox-shell">
        <?php if (!empty($flashMessage)): ?>
            <div class="alert-box <?php echo $flashType; ?>">
                <span><?php echo htmlspecialchars($flashMessage); ?></span>
            </div>
        <?php endif; ?>

        <div class="inbox-header">
            <div>
                <div class="eyebrow">Inbox</div>
                <h1>Notifications</h1>
                <p>Respond to incoming booking requests and track updates on your own applications.</p>
            </div>
            <?php if ($counts['unread'] > 0): ?>
                <form method="POST" style="margin:0;">
                    <input type="hidden" name="mark_all_read" value="1">
                    <button type="submit" class="notif-mark-all-btn">Mark All Read</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="filter-row">
            <a href="notifications.php?filter=all" class="filter-pill <?php echo $filter === 'all' ? 'active' : ''; ?>">
                All <span class="pill-count"><?php echo $counts['all']; ?></span>
            </a>
            <a href="notifications.php?filter=unread" class="filter-pill <?php echo $filter === 'unread' ? 'active' : ''; ?>">
                Unread <span class="pill-count"><?php echo $counts['unread']; ?></span>
            </a>
            <a href="notifications.php?filter=requests" class="filter-pill <?php echo $filter === 'requests' ? 'active' : ''; ?>">
                Room Requests <span class="pill-count"><?php echo $counts['requests']; ?></span>
            </a>
        </div>

        <?php if (empty($filtered)): ?>
            <div class="empty-inbox">
                <h2>You are all caught up</h2>
                <p>Alerts will appear here whenever someone requests to book your room or responds to your application.</p>
                <a href="room.php" class="notif-empty-link" style="height: 46px; padding: 0 24px;">Explore Open Rooms</a>
            </div>
        <?php else: ?>
            <?php foreach ($filtered as $n): ?>
                <?php
                    $isUnread = (int)$n['IsRead'] === 0;
                    $type = $n['Type'] ?: 'info';
                    $bStatus = strtolower(trim($n['BookingStatus'] ?? ''));
                    $canDecide = ($type === 'booking_request' && !empty($n['BookingID']) && $bStatus === 'pending' && ($isAdmin || (int)($n['RoomOwnerID'] ?? 0) === $userId));
                ?>
                <article class="notif-card type-<?php echo htmlspecialchars($type); ?> <?php echo $isUnread ? 'unread' : ''; ?>">
                    <div class="notif-icon <?php echo htmlspecialchars($type); ?>" aria-hidden="true">
                        <?php if ($type === 'booking_request'): ?>
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="8.5" cy="7" r="4"></circle>
                                <line x1="20" y1="8" x2="20" y2="14"></line>
                                <line x1="23" y1="11" x2="17" y2="11"></line>
                            </svg>
                        <?php elseif ($type === 'booking_approved'): ?>
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        <?php elseif ($type === 'booking_rejected'): ?>
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                        <?php else: ?>
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="16" x2="12" y2="12"></line>
                                <line x1="12" y1="8" x2="12.01" y2="8"></line>
                            </svg>
                        <?php endif; ?>
                    </div>

                    <div class="notif-body">
                        <div class="notif-top">
                            <div class="notif-title-wrap">
                                <h2 class="notif-title"><?php echo htmlspecialchars($n['Title']); ?></h2>
                                <?php if ($isUnread): ?><span class="new-tag">New</span><?php endif; ?>
                                <?php if ($bStatus !== '' && $type === 'booking_request'): ?>
                                    <span class="status-pill <?php echo htmlspecialchars($bStatus); ?>"><?php echo $bStatus === 'rejected' ? 'Declined' : htmlspecialchars(ucfirst($bStatus)); ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="notif-time"><?php echo date('M d, Y g:i A', strtotime($n['CreatedAt'])); ?></span>
                        </div>

                        <p class="notif-message"><?php echo htmlspecialchars($n['Message']); ?></p>

                        <?php if ($type === 'booking_request' && !empty($n['ApplicantName'])): ?>
                            <div class="meta-strip">
                                <div><span class="meta-lbl">Applicant</span><span class="meta-val"><?php echo htmlspecialchars($n['ApplicantName']); ?></span></div>
                                <div><span class="meta-lbl">Phone</span><span class="meta-val"><?php echo htmlspecialchars($n['ApplicantPhone'] ?? 'N/A'); ?></span></div>
                                <div><span class="meta-lbl">Move-in</span><span class="meta-val"><?php echo htmlspecialchars($n['MoveInDate'] ?? 'N/A'); ?></span></div>
                                <div><span class="meta-lbl">Duration</span><span class="meta-val"><?php echo htmlspecialchars($n['Duration'] ?: 'Flexible'); ?></span></div>
                            </div>
                            <?php if (!empty($n['ApplicantMessage'])): ?>
                                <div class="applicant-note">"<?php echo htmlspecialchars($n['ApplicantMessage']); ?>"</div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <div class="notif-actions">
                            <?php if ($canDecide): ?>
                                <form method="POST" style="margin:0;">
                                    <input type="hidden" name="booking_decision" value="1">
                                    <input type="hidden" name="booking_id" value="<?php echo (int)$n['BookingID']; ?>">
                                    <input type="hidden" name="decision" value="Approved">
                                    <button type="submit" class="notif-approve-btn">Approve &amp; Reserve</button>
                                </form>
                                <form method="POST" style="margin:0;" onsubmit="return confirm('Decline this booking request?');">
                                    <input type="hidden" name="booking_decision" value="1">
                                    <input type="hidden" name="booking_id" value="<?php echo (int)$n['BookingID']; ?>">
                                    <input type="hidden" name="decision" value="Rejected">
                                    <button type="submit" class="notif-decline-btn">Decline</button>
                                </form>
                            <?php endif; ?>

                            <?php if (!empty($n['RoomID'])): ?>
                                <a href="view.php?room_id=<?php echo (int)$n['RoomID']; ?>" class="notif-secondary-btn">View Room</a>
                            <?php endif; ?>

                            <?php if ($isUnread && !$canDecide): ?>
                                <form method="POST" style="margin:0;">
                                    <input type="hidden" name="mark_read_id" value="<?php echo (int)$n['NotificationID']; ?>">
                                    <button type="submit" class="notif-secondary-btn">Mark Read</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
