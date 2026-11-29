
<footer class="main-footer">

    <div class="footer-container">

        <div class="footer-brand">
            <h2>Espaceo<span>.</span></h2>
            <p>Your space, your productivity.</p>
        </div>

        <div class="footer-links">
            <a href="/espaceo/index.php">Home</a>
            <a href="/espaceo/rooms.php">Rooms</a>
            <a href="/espaceo/login.php">Login</a>
        </div>

    </div>

    <div class="footer-bottom">
        <p>&copy; <?= date("Y") ?> Espaceo. All rights reserved.</p>
    </div>

</footer>

<style>

.main-footer {
    background: #222;
    color: white;
    padding: 35px 6% 15px;
    margin-top: 50px;
}

.footer-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.footer-brand h2 {
    margin: 0;
    font-size: 25px;
}

.footer-brand h2 span {
    color: #c49a58;
}

.footer-brand p {
    color: #ccc;
}

.footer-links {
    display: flex;
    gap: 20px;
}

.footer-links a {
    color: white;
    text-decoration: none;
}

.footer-links a:hover {
    color: #c49a58;
}

.footer-bottom {
    border-top: 1px solid #444;
    margin-top: 25px;
    padding-top: 15px;
    text-align: center;
    color: #bbb;
    font-size: 13px;
}

</style>
