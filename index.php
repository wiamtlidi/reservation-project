
<?php
require_once "config/database.php";
require_once "includes/header.php";

// Get the 4 featured rooms from the database
$sql = "SELECT rooms.*, categories.name AS category_name
        FROM rooms
        JOIN categories
        ON rooms.category_id = categories.id
        WHERE rooms.is_active = 1
        ORDER BY rooms.id ASC
        LIMIT 4";

$stmt = $conn->query($sql);
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>spaceo | Find Your Space</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<!-- NAVIGATION BAR -->
<header>
    <nav class="navbar">

        <a href="index.php" class="logo">
            SPACE<span>o</span>
        </a>

        <ul class="nav-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="rooms.php">Explore Spaces</a></li>
            <li><a href="#about">About</a></li>
        </ul>

        <div class="nav-buttons">
                <?php if ($isLoggedIn): ?>

                <span class="welcome-user">
                    Hello, <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
                </span>

                <a href="dashboard.php" class="login-btn">My Account</a>
                <a href="logout.php" class="signup-btn">Logout</a>

             <?php else: ?>

                <a href="login.php" class="login-btn">Login</a>
                <a href="register.php" class="signup-btn">Sign Up</a>

            <?php endif; ?>
        </div>

    </nav>
</header>


<!-- HERO SECTION -->
<section class="hero">

    <div class="hero-content">

        <p class="hero-label">YOUR SPACE. YOUR MOMENT.</p>

        <h1>
            Find the perfect space
            <br>
            to <span>make things happen.</span>
        </h1>

        <p class="hero-description">
            Discover inspiring meeting rooms, peaceful study spaces
            and creative workspaces designed around your needs.
        </p>

        <a href="rooms.php" class="hero-btn">
            Explore Spaces →
        </a>

    </div>

</section>


<!-- SEARCH SECTION -->
<section class="search-section">

    <form action="rooms.php" method="GET" class="search-box">

        <div class="search-field">
            <label for="search">What are you looking for?</label>

            <input
                type="text"
                id="search"
                name="search"
                placeholder="Meeting room, study room..."
            >
        </div>

        <div class="search-field">
            <label for="category">Space category</label>

            <select name="category" id="category">
                <option value="">All categories</option>
                <option value="1">Meeting Rooms</option>
                <option value="2">Study Rooms</option>
                <option value="3">Coworking Spaces</option>
                <option value="4">Creative Spaces</option>
            </select>
        </div>

        <button type="submit" class="search-btn">
            Search Spaces
        </button>

    </form>

</section>


<!-- CATEGORIES SECTION -->
<section class="categories-section">

    <div class="section-heading">
        <p class="section-label">EXPLORE BY CATEGORY</p>
        <h2>Spaces for every purpose</h2>
        <p>Find an environment that matches the way you work.</p>
    </div>

    <div class="category-grid">

        <a href="rooms.php?category=1" class="category-card">
            <div class="category-icon">◫</div>
            <h3>Meeting Rooms</h3>
            <p>Meet, discuss and present your ideas.</p>
        </a>

        <a href="rooms.php?category=2" class="category-card">
            <div class="category-icon">▤</div>
            <h3>Study Rooms</h3>
            <p>Focus, learn and achieve your goals.</p>
        </a>

        <a href="rooms.php?category=3" class="category-card">
            <div class="category-icon">⌘</div>
            <h3>Coworking Spaces</h3>
            <p>Work independently in inspiring spaces.</p>
        </a>

        <a href="rooms.php?category=4" class="category-card">
            <div class="category-icon">✳</div>
            <h3>Creative Spaces</h3>
            <p>Collaborate, create and innovate together.</p>
        </a>

    </div>

</section>


<!-- FEATURED ROOMS -->
<section class="featured-section">

    <div class="section-heading featured-heading">

        <div>
            <p class="section-label">OUR COLLECTION</p>
            <h2>Discover our spaces</h2>
            <p>Carefully designed spaces for your next great idea.</p>
        </div>

        <a href="rooms.php" class="view-all">
            View all spaces →
        </a>

    </div>


    <div class="rooms-grid">

        <?php foreach ($rooms as $room): ?>

            <article class="room-card">

                <div class="room-image">
                    <img src="<?php echo htmlspecialchars($room['image'] ?? ''); ?>"
                     alt="<?php echo htmlspecialchars($room['name']); ?>"
                 >
                  <span class="room-category">
                  <?php echo htmlspecialchars($room['category_name']); ?>
                 </span>


                </div>

                <div class="room-info">

                    <h3>
                        <?php echo htmlspecialchars($room['name']); ?>
                    </h3>

                    <p class="room-description">
                        <?php echo htmlspecialchars($room['description']); ?>
                    </p>

                    <div class="room-details">

                        <span>
                            ♧ <?php echo (int)$room['capacity']; ?> People
                        </span>

                        <span>
                            <?php echo number_format((float)$room['hourly_price'], 2); ?>
                            MAD / hour
                        </span>

                    </div>

                    <a
                        href="room-details.php?id=<?php echo (int)$room['id']; ?>"
                        class="room-btn"
                    >
                        View Details →
                    </a>

                </div>

            </article>

        <?php endforeach; ?>

        <?php if (empty($rooms)): ?>
            <p>No rooms available at the moment.</p>
        <?php endif; ?>

    </div>

</section>


<!-- ABOUT SECTION -->
<section class="about-section" id="about">

    <div class="about-content">

        <p class="section-label">ABOUT spaceo</p>

        <h2>
            More than just a place.
            <span>A space to grow.</span>
        </h2>

        <p>
            Whether you are studying, working, meeting or creating,
            spaceo helps you find the right environment to make
            your time more productive.
        </p>

        <a href="rooms.php" class="hero-btn">
            Find Your Space →
        </a>

    </div>

</section>


<!-- FOOTER -->
<footer class="footer">

    <a href="index.php" class="logo">
        SPACE<span>o.</span>
    </a>

    <p>Find your space. Make things happen.</p>

    <p class="copyright">
        © 2026 spaceo. All rights reserved.
    </p>

</footer>

<script src="assets/js/script.js"></script>

</body>
</html>
