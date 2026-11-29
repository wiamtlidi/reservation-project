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
$error = "";
$success = "";

$stmt = $conn->prepare("SELECT id, full_name, email FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';

    if ($fullName === '' || $email === '') {
        $error = "Name and email are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        $dup = $conn->prepare("SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1");
        $dup->execute([':email' => $email, ':id' => $userId]);

        if ($dup->fetch()) {
            $error = "This email is already used by another account.";
        } else {
            if ($newPassword !== '') {
                if (strlen($newPassword) < 6) {
                    $error = "New password must be at least 6 characters.";
                } else {
                    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $upd = $conn->prepare("UPDATE users SET full_name = :name, email = :email, password = :pass WHERE id = :id");
                    $upd->execute([
                        ':name' => $fullName,
                        ':email' => $email,
                        ':pass' => $hash,
                        ':id' => $userId
                    ]);
                }
            } else {
                $upd = $conn->prepare("UPDATE users SET full_name = :name, email = :email WHERE id = :id");
                $upd->execute([
                    ':name' => $fullName,
                    ':email' => $email,
                    ':id' => $userId
                ]);
            }

            if ($error === '') {
                $_SESSION['user_name'] = $fullName;
                $user['full_name'] = $fullName;
                $user['email'] = $email;
                $success = "Profile updated successfully.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | espaceo</title>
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

<main class="room-details-container" style="max-width: 540px;">
    <h1>Edit Profile</h1>

    <?php if ($error !== ''): ?>
        <div style="background:#fdecea;color:#b71c1c;padding:12px;border-radius:6px;margin-bottom:18px;">
            <?php echo e($error); ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div style="background:#e8f5e9;color:#1b5e20;padding:12px;border-radius:6px;margin-bottom:18px;">
            <?php echo e($success); ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="search-box" style="flex-direction:column;align-items:stretch;">
        <div class="search-field">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" value="<?php echo e($user['full_name']); ?>" required>
        </div>

        <div class="search-field">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" value="<?php echo e($user['email']); ?>" required>
        </div>

        <div class="search-field">
            <label for="new_password">New Password (optional)</label>
            <input type="password" id="new_password" name="new_password" minlength="6" placeholder="Leave blank to keep current">
        </div>

        <button type="submit" class="search-btn">Save Changes</button>
    </form>
</main>

</body>
</html>