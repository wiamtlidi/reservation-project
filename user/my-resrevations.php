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
$message = "";

// Annuler une réservation appartenant bien à l'utilisateur connecté
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id']) && ctype_digit($_POST['cancel_id'])) {
    $cancelId = (int)$_POST['cancel_id'];

    $cancelStmt = $conn->prepare("
        UPDATE bookings
        SET status = 'cancelled'
        WHERE id = :id AND user_id = :user_id AND status != 'cancelled'
    ");
    $cancelStmt->execute([
        ':id' => $cancelId,
        ':user_id' => $userId
    ]);

    if ($cancelStmt->rowCount() > 0) {
        $message = "Reservation #$cancelId has been cancelled.";
    }
}

$stmt = $conn->prepare("
    SELECT b.*, s.name AS space_name, s.category
    FROM bookings b
    JOIN spaces s ON b.space_id = s.id
    WHERE b.user_id = :user_id
    ORDER BY b.booking_date DESC, b.start_time DESC
");
$stmt->execute([':user_id' => $userId]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reservations | espaceo</title>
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
    <h1>My Reservations</h1>
    <p class="room-details-description">View the status of your bookings or cancel an upcoming slot.</p>

    <?php if ($message !== ''): ?>
        <div style="background:#e8f5e9;color:#1b5e20;padding:12px;border-radius:6px;margin-bottom:20px;">
            <?php echo e($message); ?>
        </div>
    <?php endif; ?>

    <?php if (empty($bookings)): ?>
        <p>No reservations found. <a href="../rooms.php" style="font-weight:bold;color:#304c3b;">Explore spaces →</a></p>
    <?php else: ?>
        <table style="width:100%;border-collapse:collapse;background:#fff;">
            <thead>
                <tr style="border-bottom:2px solid #eee;text-align:left;">
                    <th style="padding:12px;">Space</th>
                    <th style="padding:12px;">Category</th>
                    <th style="padding:12px;">Date</th>
                    <th style="padding:12px;">Hours</th>
                    <th style="padding:12px;">Total</th>
                    <th style="padding:12px;">Status</th>
                    <th style="padding:12px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr style="border-bottom:1px solid #eee;">
                        <td style="padding:12px;"><strong><?php echo e($b['space_name']); ?></strong></td>
                        <td style="padding:12px;"><?php echo e($b['category']); ?></td>
                        <td style="padding:12px;"><?php echo e($b['booking_date']); ?></td>
                        <td style="padding:12px;"><?php echo e(substr($b['start_time'], 0, 5) . ' - ' . substr($b['end_time'], 0, 5)); ?></td>
                        <td style="padding:12px;"><?php echo number_format((float)$b['total_price'], 2); ?> MAD</td>
                        <td style="padding:12px;"><strong><?php echo e(ucfirst($b['status'])); ?></strong></td>
                        <td style="padding:12px;">
                            <?php if ($b['status'] !== 'cancelled'): ?>
                                <form method="POST" onsubmit="return confirm('Cancel this reservation?');" style="display:inline;">
                                    <input type="hidden" name="cancel_id" value="<?php echo (int)$b['id']; ?>">
                                    <button type="submit" style="background:#c0392b;color:#fff;border:none;padding:6px 12px;border-radius:4px;cursor:pointer;">
                                        Cancel
                                    </button>
                                </form>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>

</body>
</html>