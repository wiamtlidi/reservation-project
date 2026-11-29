<?php
session_start();
require_once "../config/database.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];

// Statistiques rapides de l'utilisateur
$statsStmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_bookings,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS active_bookings,
        COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total_price ELSE 0 END), 0) AS total_spent
    FROM bookings
    WHERE user_id = :user_id
");
$statsStmt->execute([':user_id' => $userId]);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Prochaines réservations (les 3 plus récentes)
$recentStmt = $conn->prepare("
    SELECT b.*, s.name AS space_name, s.category
    FROM bookings b
    JOIN spaces s ON b.space_id = s.id
    WHERE b.user_id = :user_id
    ORDER BY b.booking_date DESC, b.start_time DESC
    LIMIT 3
");
$recentStmt->execute([':user_id' => $userId]);
$recentBookings = $recentStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard | espaceo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<header class="navbar">
    <a href="../index.php" class="logo">espaceo<span>.</span></a>
    <ul class="nav-links">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="my-resrevations.php">My Reservations</a></li>
        <li><a href="profile.php">Profile</a></li>
        <li><a href="../rooms.php">Explore Spaces</a></li>
    </ul>
    <div class="nav-buttons">
        <a href="../logout.php" class="signup-btn">Logout</a>
    </div>
</header>

<main class="room-details-container">
    <h1>Hello, <?php echo e($_SESSION['user_name'] ?? 'Member'); ?></h1>
    <p class="room-details-description">Manage your upcoming bookings and account settings.</p>

    <div class="category-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 40px;">
        <div class="category-card">
            <p class="section-label" style="margin-bottom: 8px;">TOTAL BOOKINGS</p>
            <h2><?php echo (int)$stats['total_bookings']; ?></h2>
        </div>
        <div class="category-card">
            <p class="section-label" style="margin-bottom: 8px;">CONFIRMED</p>
            <h2><?php echo (int)$stats['active_bookings']; ?></h2>
        </div>
        <div class="category-card">
            <p class="section-label" style="margin-bottom: 8px;">TOTAL SPENT</p>
            <h2><?php echo number_format((float)$stats['total_spent'], 2); ?> MAD</h2>
        </div>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
        <h2>Recent Reservations</h2>
        <a href="my-resrevations.php" class="view-all">View all reservations →</a>
    </div>

    <?php if (empty($recentBookings)): ?>
        <p>You have no reservations yet. <a href="../rooms.php" style="font-weight:bold;color:#304c3b;">Book a space now →</a></p>
    <?php else: ?>
        <table style="width:100%;border-collapse:collapse;background:#fff;">
            <thead>
                <tr style="border-bottom:2px solid #eee;text-align:left;">
                    <th style="padding:12px;">Space</th>
                    <th style="padding:12px;">Date</th>
                    <th style="padding:12px;">Time</th>
                    <th style="padding:12px;">Total</th>
                    <th style="padding:12px;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentBookings as $b): ?>
                    <tr style="border-bottom:1px solid #eee;">
                        <td style="padding:12px;"><strong><?php echo e($b['space_name']); ?></strong></td>
                        <td style="padding:12px;"><?php echo e($b['booking_date']); ?></td>
                        <td style="padding:12px;"><?php echo e(substr($b['start_time'], 0, 5) . ' - ' . substr($b['end_time'], 0, 5)); ?></td>
                        <td style="padding:12px;"><?php echo number_format((float)$b['total_price'], 2); ?> MAD</td>
                        <td style="padding:12px;"><?php echo e(ucfirst($b['status'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>

</body>
</html>