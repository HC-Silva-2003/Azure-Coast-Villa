
<?php

session_start();

require_once "includes/db.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$error = "";

$today = date('Y-m-d');

// Get room ID from URL or submitted form
$room_id = isset($_GET['room_id'])
    ? (int)$_GET['room_id']
    : (int)($_POST['room_id'] ?? 0);

// Get room details
$stmt = $conn->prepare("
    SELECT *
    FROM rooms
    WHERE room_id = ?
    AND room_status = 'Available'
");

$stmt->bind_param("i", $room_id);
$stmt->execute();

$result = $stmt->get_result();

$room = $result->fetch_assoc();

$stmt->close();

if (!$room) {
    die("Room not found or unavailable.");
}


// Process booking form
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['book'])) {

    if (!isset($_POST['csrf_token']) || !hash_equals($csrfToken, $_POST['csrf_token'])) {
        $error = "Invalid request token. Please refresh the page and try again.";
    }

    if ($error !== '') {
        // Stop processing an invalid or forged form submission.
    } else {

    // Check guest login
    if (
        !isset($_SESSION['user_id']) ||
        ($_SESSION['role'] ?? '') !== 'guest'
    ) {
        header("Location: login.php");
        exit;
    }

    $user_id = (int)$_SESSION['user_id'];

    $check_in = $_POST['check_in'] ?? '';
    $check_out = $_POST['check_out'] ?? '';
    $guests = (int)($_POST['guests'] ?? 0);

    // Validate dates
    $valid_check_in = DateTime::createFromFormat('!Y-m-d', $check_in);
    $valid_check_out = DateTime::createFromFormat('!Y-m-d', $check_out);

    if (
        !$valid_check_in ||
        $valid_check_in->format('Y-m-d') !== $check_in ||
        !$valid_check_out ||
        $valid_check_out->format('Y-m-d') !== $check_out
    ) {

        $error = "Please enter valid dates.";

    } elseif ($check_in < $today) {

        $error = "Check-in date cannot be in the past.";

    } elseif ($check_out <= $check_in) {

        $error = "Check-out date must be after check-in date.";

    } elseif (
        $guests < 1 ||
        $guests > (int)$room['max_guests']
    ) {

        $error = "Invalid number of guests for this room.";

    } else {

        // Calculate number of nights
        $nights = $valid_check_in->diff($valid_check_out)->days;

        // Calculate total price
        $price_per_night = (float)$room['price_per_night'];

        $total_price = $nights * $price_per_night;

        // Check overlapping bookings
        $check = $conn->prepare("
            SELECT booking_id
            FROM bookings
            WHERE room_id = ?
            AND booking_status IN ('Pending', 'Confirmed')
            AND check_in < ?
            AND check_out > ?
            LIMIT 1
        ");

        $check->bind_param(
            "iss",
            $room_id,
            $check_out,
            $check_in
        );

        $check->execute();

        $existing_booking = $check->get_result();

        if ($existing_booking->num_rows > 0) {

            $error = "Sorry! This room is already booked for the selected dates.";

        } else {

            // Save booking
            $insert = $conn->prepare("
              INSERT INTO bookings
(user_id, room_id, check_in, check_out, guests, total_amount, booking_status)
                VALUES (?, ?, ?, ?, ?, ?, 'Pending')
            ");

            $insert->bind_param(
                "iissid",
                $user_id,
                $room_id,
                $check_in,
                $check_out,
                $guests,
                $total_price
            );

            if ($insert->execute()) {

                header("Location: guest/dashboard.php?booked=1");
                exit;

            } else {

                $error = "Booking failed. Please try again.";

            }

            $insert->close();
        }

        $check->close();
    }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Book Your Stay | Azure Coast Villa</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>

        .booking-page {
            background: #f5f8f7;
            min-height: 100vh;
            padding: 70px 7%;
        }

        .booking-heading {
            text-align: center;
            margin-bottom: 45px;
        }

        .booking-heading h1 {
            font-family: Georgia, serif;
            font-size: 45px;
            color: #12333d;
            margin-bottom: 12px;
        }

        .booking-heading p {
            color: #64777b;
            font-size: 17px;
        }

        .booking-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            max-width: 1250px;
            margin: auto;
            align-items: start;
        }

        .booking-room,
        .booking-form {
            background: white;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 10px 35px rgba(0,0,0,0.06);
        }

        .booking-room img {
            width: 100%;
            height: 410px;
            object-fit: cover;
            display: block;
        }

        .booking-room-info {
            padding: 30px;
        }

        .booking-room-info h2 {
            font-family: Georgia, serif;
            color: #12333d;
            font-size: 32px;
            margin-bottom: 12px;
        }

        .booking-category {
            color: #079b9b;
            font-size: 13px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .booking-description {
            color: #64777b;
            line-height: 1.7;
            margin: 15px 0;
        }

        .booking-price {
            color: #087f83;
            font-size: 25px;
            font-weight: bold;
            margin-top: 25px;
        }

        .booking-price small {
            font-size: 14px;
            font-weight: normal;
        }

        .booking-capacity {
            color: #64777b;
            margin-top: 10px;
        }

        .booking-form {
            padding: 35px;
        }

        .booking-form h2 {
            font-family: Georgia, serif;
            font-size: 34px;
            color: #12333d;
            margin-bottom: 25px;
        }

        .booking-form label {
            display: block;
            color: #12333d;
            font-weight: 600;
            margin: 20px 0 8px;
        }

        .booking-form input,
        .booking-form select,
        .booking-form textarea {
            width: 100%;
            padding: 15px;
            border: 1px solid #dce5e5;
            border-radius: 7px;
            font-size: 15px;
            font-family: inherit;
            outline: none;
            background: white;
        }

        .booking-form input:focus,
        .booking-form select:focus,
        .booking-form textarea:focus {
            border-color: #11b5b5;
        }

        .booking-form button {
            width: 100%;
            padding: 16px;
            margin-top: 28px;
            border: none;
            border-radius: 30px;
            background: #11b5b5;
            color: #07333a;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }

        .booking-form button:hover {
            background: #078b91;
            color: white;
        }

        .booking-error {
            background: #ffe8e8;
            color: #b42318;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .booking-note {
            color: #64777b;
            font-size: 13px;
            margin-top: 15px;
        }

        @media(max-width: 900px) {

            .booking-container {
                grid-template-columns: 1fr;
            }

            .booking-heading h1 {
                font-size: 35px;
            }

            .booking-page {
                padding: 45px 5%;
            }

        }

        @media(max-width: 500px) {

            .booking-form {
                padding: 22px;
            }

            .booking-room img {
                height: 260px;
            }

        }

    </style>

</head>

<body>

<?php include "includes/navbar.php"; ?>

<section class="booking-page">

    <div class="booking-heading">

        <h1>Reserve Your Stay</h1>

        <p>
            Complete your details and enjoy your coastal escape.
        </p>

    </div>


    <div class="booking-container">


        <!-- ROOM DETAILS -->

        <div class="booking-room">

            <img
                src="assets/images/<?php echo e($room['image']); ?>"
                alt="<?php echo e($room['room_name']); ?>"
                onerror="this.onerror=null;this.src='assets/images/room-placeholder.jpg';"
            >

            <div class="booking-room-info">

                <span class="booking-category">

                    <?php echo e($room['room_type']); ?>

                </span>

                <h2>

                    <?php echo e($room['room_name']); ?>

                </h2>

                <p class="booking-description">

                    <?php echo e($room['description']); ?>

                </p>

                <div class="booking-price" id="nightlyPrice" data-price="<?php echo e($room['price_per_night']); ?>">

                    Rs.

                    <?php echo number_format(
                        (float)$room['price_per_night'],
                        2
                    ); ?>

                    <small>/ Night</small>

                </div>

                <p class="booking-capacity">

                    Maximum Guests:

                    <?php echo (int)$room['max_guests']; ?>

                </p>

            </div>

        </div>


        <!-- BOOKING FORM -->

        <div class="booking-form">

            <h2>Booking Details</h2>

            <?php if ($error): ?>

                <div class="booking-error">

                    <?php echo e($error); ?>

                </div>

            <?php endif; ?>


            <form action="booking.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                <input
                    type="hidden"
                    name="room_id"
                    value="<?php echo (int)$room['room_id']; ?>"
                >


                <label>Check-in Date</label>

                <input
                    type="date"
                    name="check_in"
                    min="<?php echo $today; ?>"
                    value="<?php echo e($_POST['check_in'] ?? ''); ?>"
                    required
                >


                <label>Check-out Date</label>

                <input
                    type="date"
                    name="check_out"
                    min="<?php echo $today; ?>"
                    value="<?php echo e($_POST['check_out'] ?? ''); ?>"
                    required
                >


                <label>Number of Guests</label>

                <select name="guests" required>

                    <?php for (
                        $i = 1;
                        $i <= (int)$room['max_guests'];
                        $i++
                    ): ?>

                        <option
                            value="<?php echo $i; ?>"
                            <?php echo (
                                (int)($_POST['guests'] ?? 1) === $i
                            ) ? 'selected' : ''; ?>
                        >

                            <?php echo $i; ?>

                            Guest<?php echo $i > 1 ? 's' : ''; ?>

                        </option>

                    <?php endfor; ?>

                </select>

                <p id="bookingEstimate" class="booking-note" aria-live="polite">
                    Select your dates to see the estimated total.
                </p>

                <button type="submit" name="book">

                    Confirm Booking →

                </button>

                <p class="booking-note">

                    Your reservation will be submitted with Pending status.

                </p>

            </form>

        </div>

    </div>

</section>

<script>
(() => {
    const form = document.querySelector('.booking-form form');
    if (!form) return;
    const checkIn = form.querySelector('[name="check_in"]');
    const checkOut = form.querySelector('[name="check_out"]');
    const estimate = document.getElementById('bookingEstimate');
    const price = Number(document.getElementById('nightlyPrice')?.dataset.price || 0);
    const today = new Date().toISOString().slice(0, 10);
    checkIn.min = today;
    checkOut.min = today;
    function updateEstimate() {
        if (checkIn.value) checkOut.min = checkIn.value;
        if (!checkIn.value || !checkOut.value || checkOut.value <= checkIn.value) {
            estimate.textContent = 'Select a valid check-in and check-out date to calculate the estimated total.';
            return;
        }
        const start = new Date(checkIn.value + 'T00:00:00');
        const end = new Date(checkOut.value + 'T00:00:00');
        const nights = Math.round((end - start) / 86400000);
        estimate.textContent = nights + ' night(s) × Rs. ' + price.toLocaleString('en-LK', {minimumFractionDigits: 2}) + ' = Estimated total: Rs. ' + (nights * price).toLocaleString('en-LK', {minimumFractionDigits: 2});
    }
    checkIn.addEventListener('change', updateEstimate);
    checkOut.addEventListener('change', updateEstimate);
    updateEstimate();
})();
</script>

</body>
</html>
