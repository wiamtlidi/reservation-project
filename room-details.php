
<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once "config/database.php";
require_once "includes/header.php";

// Get room ID from URL
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    die("Invalid room ID.");
}

$room_id = (int) $_GET['id'];

// Get room information
$sql = "SELECT rooms.*, categories.name AS category_name
        FROM rooms
        LEFT JOIN categories
        ON rooms.category_id = categories.id
        WHERE rooms.id = :id
        AND rooms.is_active = 1";

$stmt = $conn->prepare($sql);
$stmt->execute(['id' => $room_id]);

$room = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if room exists
if (!$room) {
    die("Room not found.");
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo e($room['name']); ?> | Espaceo</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f7f7f5;
            color: #222;
        }

        header {
            background: white;
            padding: 22px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 27px;
            font-weight: bold;
            color: #304b3b;
            text-decoration: none;
        }

        .logo span {
            color: #7b9b7e;
        }

        nav a {
            text-decoration: none;
            color: #333;
            margin-left: 25px;
        }

        .container {
            max-width: 1100px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .back {
            display: inline-block;
            margin-bottom: 25px;
            color: #193c35;
            text-decoration: none;
        }

        .room-layout {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 35px;
        }

        .room-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 12px;
        }

        .room-information {
            background: white;
            padding: 30px;
            border-radius: 12px;
        }

        .category {
            color: #9a7950;
            margin-bottom: 12px;
        }

        h1 {
            color: #193c35;
            margin-bottom: 18px;
            font-size: 32px;
        }

        .description {
            color: #777;
            line-height: 1.7;
            margin-bottom: 25px;
        }

        .detail {
            padding: 12px 0;
            border-bottom: 1px solid #eee;
            color: #555;
        }

        .price {
            font-size: 23px;
            font-weight: bold;
            color: #193c35;
            margin: 25px 0;
        }

        .book-button {
            display: block;
            text-align: center;
            padding: 15px;
            background: #193c35;
            color: white;
            border-radius: 7px;
            text-decoration: none;
        }

        .book-button:hover {
            background: #28584d;
        }

        @media (max-width: 750px) {
            .room-layout {
                grid-template-columns: 1fr;
            }

            .room-image {
                height: 280px;
            }

            header {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>

</head>

<body>

<header>

    <a href="index.php" class="logo">
        SPACE<span>o</span>
    </a>

    <nav>
        <a href="index.php">Home</a>
        <a href="rooms.php">Rooms</a>
        <a href="login.php">Login</a>
    </nav>

</header>


<main class="container">

    <a href="rooms.php" class="back">← Back to Rooms</a>

    <div class="room-layout">

        <div>

            <img
                class="room-image"
                src="<?php echo e($room['image']); ?>"
                alt="<?php echo e($room['name']); ?>"
            >

        </div>


        <div class="room-information">

            <p class="category">
                <?php echo e($room['category_name']); ?>
            </p>

            <h1><?php echo e($room['name']); ?></h1>

            <p class="description">
                <?php echo e($room['description']); ?>
            </p>

            <div class="detail">
                Capacity: <?php echo e($room['capacity']); ?> people
            </div>

            <div class="detail">
                Equipment: <?php echo e($room['equipment']); ?>
            </div>

            <p class="price">
                <?php echo e($room['hourly_price']); ?> MAD / hour
            </p>

            <a
                href="reservation.php?room_id=<?php echo (int)$room['id']; ?>"
                class="book-button"
            >
                Book This Room
            </a>

        </div>

    </div>

</main>

</body>
</html>
