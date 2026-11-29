
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
function requireLogin() {
    if (!isset($_SESSION["user_id"])) {
        header("Location: /espaceo/login.php");
        exit();
    }
}

// Vérifier si l'utilisateur est administrateur
function requireAdmin() {
    requireLogin();

    if (($_SESSION["user_role"] ?? "") !== "admin") {
        header("Location: /espaceo/dashboard.php");
        exit();
    }
}
