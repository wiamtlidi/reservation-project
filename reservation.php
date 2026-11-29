
<?php
date_default_timezone_set("Africa/Casablanca");

session_start();
require_once "config/database.php";
require_once "includes/header.php";

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

function escapeBooking($value) {
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

$error = "";

// Récupérer l'identifiant de la salle
$room_id = filter_input(INPUT_GET, "room_id", FILTER_VALIDATE_INT);

if (!$room_id) {
    die("Salle invalide.");
}

// Récupérer les informations de la salle
$sql = "SELECT id, name, capacity, hourly_price
        FROM rooms
        WHERE id = :room_id AND is_active = 1";

$stmt = $conn->prepare($sql);

$stmt->execute([
    ":room_id" => $room_id
]);

$room = $stmt->fetch();

if (!$room) {
    die("Cette salle n'existe pas ou n'est plus disponible.");
}

// Date minimale pour le formulaire
$today = date("Y-m-d");
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Book a Room - Spaceo</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6fa;
            padding: 40px 20px;
        }

        .container {
            max-width: 650px;
            margin: auto;
            background: white;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        h1 {
            color: #263b5e;
            margin-bottom: 10px;
        }

        .description {
            color: #777;
            margin-bottom: 25px;
        }

        .room-info {
            background: #f4f6fa;
            padding: 18px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .room-info h2 {
            color: #263b5e;
            margin-bottom: 8px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: #4169a1;
        }

        .time-fields {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        button {
            width: 100%;
            padding: 14px;
            background: #263b5e;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #365786;
        }

        .back {
            display: inline-block;
            margin-top: 20px;
            color: #263b5e;
            text-decoration: none;
        }

        @media(max-width: 500px) {
            .time-fields {
                grid-template-columns: 1fr;
            }
        }
        
        .availability {
         background: #f4f6fa;
         padding: 15px;
         border-radius: 8px;
         margin-bottom: 20px;
         color: #555;
         line-height: 1.8;
        }

        .booked-slot {
          color: #dc3545;
         font-weight: bold;
        }

        .available-message {
          color: #198754;
         font-weight: bold;
      }

        .error-message {
         color: #dc3545;
         margin: 12px 0;
         font-size: 14px;
       }
    </style>
</head>

<body>

<div class="container">

    <h1>Book Your Space</h1>

    <p class="description">
        Choose your preferred date and time.
    </p>

    <div class="room-info">

        <h2><?= escapeBooking($room["name"]) ?></h2>

        <p>
            Capacity: <?= (int)$room["capacity"] ?> persons
        </p>

        <p>
            Price: <?= number_format($room["hourly_price"], 2) ?> DH / hour
        </p>

    </div>
          <form action="reservation_create.php" method="POST" id="reservationForm">

    <input type="hidden" name="room_id"
           value="<?= (int)$room_id ?>">

    <div class="form-group">
        <label for="reservation_date">Reservation date</label>

        <input
            type="date"
            id="reservation_date"
            name="reservation_date"
            min="<?= $today ?>"
            required
        >
    </div>

    <!-- Affichage des réservations existantes -->
    <div id="availability" class="availability">
        Please select a date to check availability.
    </div>

    <div class="time-fields">

        <div class="form-group">
            <label for="start_time">Starting time</label>

            <input
                type="time"
                id="start_time"
                name="start_time"
                required
            >
        </div>

        <div class="form-group">
            <label for="end_time">Ending time</label>

            <input
                type="time"
                id="end_time"
                name="end_time"
                required
            >
        </div>

    </div>

         <div id="bookingMessage"></div>

         <button type="submit" id="confirmButton">
            Confirm Reservation
         </button>

        </form>
           
     <a href="rooms.php" class="back">
        ← Back to Rooms
     </a>

 
<script> 
 const dateInput = document.getElementById("reservation_date");
 const startInput = document.getElementById("start_time");
 const endInput = document.getElementById("end_time");

 const availability = document.getElementById("availability");
 const bookingMessage = document.getElementById("bookingMessage");
 const reservationForm = document.getElementById("reservationForm");

 const confirmButton = document.getElementById("confirmButton");

 let bookedSlots = [];

// Convertir une heure HH:MM en minutes
 function toMinutes(time) {
 const parts = time.split(":");

    return Number(parts[0]) * 60 + Number(parts[1]);
 }

// Charger les réservations lorsqu'une date est sélectionnée
 async function checkAvailability() {

    const selectedDate = dateInput.value;

    bookedSlots = [];

    startInput.setCustomValidity("");
    endInput.setCustomValidity("");
    bookingMessage.textContent = "";

    if (!selectedDate) {
        availability.textContent =
            "Please select a date to check availability.";

        return;
    }

    availability.textContent = "Checking availability...";

    try {

        const roomId = <?= (int)$room_id ?>;

        const response = await fetch(
            `availability.php?room_id=${roomId}&date=${encodeURIComponent(selectedDate)}`
        );

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || "Unable to check availability.");
        }

        bookedSlots = data.bookings;

        if (bookedSlots.length === 0) {

            availability.innerHTML =
                '<p class="available-message">✓ This room has no bookings for this date.</p>';

        } else {

            let html = "<strong>Already booked:</strong>";

            bookedSlots.forEach(slot => {

                html += `
                    <div class="booked-slot">
                        ${slot.start} - ${slot.end}
                    </div>
                `;

            });

            availability.innerHTML = html;

        }

        checkSelectedTime();

    } catch (error) {

        availability.textContent = error.message;
        bookedSlots = [];

    }
}

// Vérifier les horaires choisis
function checkSelectedTime() {

    const start = startInput.value;
    const end = endInput.value;

    bookingMessage.textContent = "";

    if (!start || !end) {
        return true;
    }

    const startMinutes = toMinutes(start);
    const endMinutes = toMinutes(end);

    if (endMinutes <= startMinutes) {

        bookingMessage.textContent =
            "The ending time must be after the starting time.";

        bookingMessage.className = "error-message";

        return false;
    }

    // Vérifier les chevauchements
    const conflict = bookedSlots.some(slot => {

        const bookedStart = toMinutes(slot.start);
        const bookedEnd = toMinutes(slot.end);

        return (
            startMinutes < bookedEnd &&
            endMinutes > bookedStart
        );

    });

    if (conflict) {

        bookingMessage.textContent =
            "Sorry! This room is already booked during this time.";

        bookingMessage.className = "error-message";

        return false;
    }

    bookingMessage.textContent =
        "✓ This time slot is available!";

    bookingMessage.className = "available-message";

    return true;
}

// Événements
dateInput.addEventListener("change", checkAvailability);

startInput.addEventListener("change", checkSelectedTime);
endInput.addEventListener("change", checkSelectedTime);

// Vérification avant d'envoyer le formulaire
reservationForm.addEventListener("submit", function(event) {

    if (!dateInput.value) {
        event.preventDefault();
        alert("Please select a reservation date.");
        return;
    }

    if (!checkSelectedTime()) {
        event.preventDefault();
        alert("Please choose an available time slot.");
    }

});
</script>
</body>
</html>
