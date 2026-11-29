
<?php

// 1. Database connection
require_once "config/database.php";
require_once "includes/header.php";

// 2. Get search and filter values
$search = trim($_GET['search'] ?? '');
$category_id = $_GET['category'] ?? '';


// 3. Get all categories
$category_sql = "SELECT * FROM categories ORDER BY name ASC";
$category_stmt = $conn->query($category_sql);
$categories = $category_stmt->fetchAll(PDO::FETCH_ASSOC);


// 4. Get rooms from database
$sql = "SELECT rooms.*, categories.name AS category_name
        FROM rooms
        LEFT JOIN categories
        ON rooms.category_id = categories.id
        WHERE rooms.is_active = 1";

$params = [];


// 5. Search by room name
if ($search !== '') {
    $sql .= " AND rooms.name LIKE :search";
    $params['search'] = "%" . $search . "%";
}


// 6. Filter by category
if ($category_id !== '' && ctype_digit((string)$category_id)) {
    $sql .= " AND rooms.category_id = :category";
    $params['category'] = (int)$category_id;
}


// 7. Order rooms
$sql .= " ORDER BY rooms.id ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);


// 8. Secure displayed information
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Rooms | Espaceo</title>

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
            border-bottom: 1px solid #eee;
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

        .page-title {
            padding: 55px 7% 25px;
        }

        .page-title h1 {
            font-size: 38px;
            margin-bottom: 12px;
            color: #193c35;
        }

        .page-title p {
            color: #777;
        }

        .filters {
            margin: 20px 7% 35px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .filters input,
        .filters select {
            padding: 14px;
            border: 1px solid #ddd;
            border-radius: 7px;
            background: white;
            font-size: 15px;
        }

        .filters input {
            flex: 1;
            min-width: 200px;
        }

        .filters button {
            background: #193c35;
            color: white;
            border: none;
            padding: 14px 25px;
            border-radius: 7px;
            cursor: pointer;
        }

        .rooms-container {
            padding: 0 7% 60px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        .room-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(0,0,0,0.06);
        }

        .room-card img {
            width: 100%;
            height: 220px;
            object-fit: cover;
            display: block;
        }

        .room-info {
            padding: 20px;
        }

        .category {
            color: #9a7950;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .room-info h2 {
            font-size: 21px;
            margin-bottom: 12px;
            color: #193c35;
        }

        .description {
            color: #777;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .details {
            font-size: 14px;
            line-height: 1.9;
            color: #555;
        }

        .price {
            font-weight: bold;
            font-size: 18px;
            margin: 15px 0;
        }

        .details-button {
            display: block;
            text-align: center;
            background: #193c35;
            color: white;
            padding: 13px;
            border-radius: 7px;
            text-decoration: none;
        }

        .details-button:hover {
            background: #28584d;
        }

        .no-rooms {
            grid-column: 1 / -1;
            text-align: center;
            padding: 40px;
            color: #777;
        }

        @media (max-width: 900px) {
            .rooms-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            header {
                flex-direction: column;
                gap: 15px;
            }

            nav a {
                margin: 0 8px;
            }

            .rooms-container {
                grid-template-columns: 1fr;
            }

            .page-title h1 {
                font-size: 30px;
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
    <a href="rooms.php">Explore Spaces</a>

    <?php if ($isLoggedIn): ?>

        <a href="dashboard.php">My Account</a>
        <a href="logout.php">Logout</a>

    <?php else: ?>

        <a href="login.php">Login</a>

    <?php endif; ?>
    </nav>
</header>


<section class="page-title">
    <h1>Explore Our Spaces</h1>
    <p>Find the perfect space for your next meeting, study session or project.</p>
</section>


<!-- Search and category filters -->
<form method="GET" action="rooms.php" class="filters">

    <input
        type="text"
        name="search"
        placeholder="Search for a room..."
        value="<?php echo e($search); ?>"
    >

    <select name="category">
        <option value="">All Categories</option>

        <?php foreach ($categories as $category): ?>
            <option
                value="<?php echo (int)$category['id']; ?>"
                <?php echo ((string)$category_id === (string)$category['id']) ? 'selected' : ''; ?>
            >
                <?php echo e($category['name']); ?>
            </option>
        <?php endforeach; ?>

    </select>

    <button type="submit">Search</button>

</form>


<!-- Rooms catalogue -->
<section class="rooms-container">

    <?php if (count($rooms) > 0): ?>

        <?php foreach ($rooms as $room): ?>

            <article class="room-card">

                <img
                    src="<?php echo e($room['image_url']); ?>"
                    alt="<?php echo e($room['name']); ?>"
                    onerror="this.style.display='none'"
                >

                <div class="room-info">

                    <p class="category">
                        <?php echo e($room['category_name']); ?>
                    </p>

                    <h2><?php echo e($room['name']); ?></h2>

                    <p class="description">
                        <?php echo e($room['description']); ?>
                    </p>

                    <div class="details">
                        <p>Capacity: <?php echo e($room['capacity']); ?> people</p>

                        <p>Equipment: <?php echo e($room['equipment']); ?></p>
                    </div>

                    <p class="price">
                        <?php echo e($room['hourly_price']); ?> MAD / hour
                    </p>

                    <a
                        class="details-button"
                        href="room-details.php?id=<?php echo (int)$room['id']; ?>"
                    >
                        View Details
                    </a>

                </div>

            </article>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="no-rooms">
            <h2>No rooms found</h2>
            <p>Try another search or category.</p>
        </div>

    <?php endif; ?>

</section>

</body>
</html>
