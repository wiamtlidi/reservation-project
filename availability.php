
<?php
date_default_timezone_set("Africa/Casablanca");
require_once "includes/header.php";
require_once "config/database.php";

header("Content-Type: application/json");

// 1. Récupérer les informations envoyées par JavaScript
$room_id = filter_input(INPUT_GET, "room_id", FILTER_VALIDATE_INT);
$reservation_date = $_GET["date"] ?? "";

// 2. Vérifier les données
$date = DateTime::createFromFormat("!Y-m-d", $reservation_date);

if (
    !$room_id ||
    !$date ||
    $date->format("Y-m-d") !== $reservation_date
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid room or date."
    ]);

    exit();
}

try {

    // 3. Vérifier que la salle existe
    $sql = "SELECT id
            FROM rooms
            WHERE id = :room_id
            AND is_active = 1";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ":room_id" => $room_id
    ]);

    if (!$stmt->fetch()) {

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Room not found."
        ]);

        exit();
    }

    // 4. Récupérer les réservations de cette date
    $sql = "SELECT start_datetime, end_datetime
            FROM reservations
            WHERE room_id = :room_id
            AND status IN ('pending', 'confirmed')
            AND DATE(start_datetime) = :reservation_date
            ORDER BY start_datetime ASC";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ":room_id" => $room_id,
        ":reservation_date" => $reservation_date
    ]);

    $bookings = $stmt->fetchAll();

    // 5. Retourner les horaires au format JSON
    $unavailable_slots = [];

    foreach ($bookings as $booking) {

        $unavailable_slots[] = [
            "start" => date(
                "H:i",
                strtotime($booking["start_datetime"])
            ),
            "end" => date(
                "H:i",
                strtotime($booking["end_datetime"])
            )
        ];
    }

    echo json_encode([
        "success" => true,
        "bookings" => $unavailable_slots
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Database error."
    ]);
}
