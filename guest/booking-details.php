
<?php
session_start();
require_once "../includes/db.php";

// Check guest login
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'guest'
) {
    header("Location: ../login.php");
    exit;
}

// Get logged-in guest ID
$user_id = (int) $_SESSION['user_id'];

// Get booking ID
$booking_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$booking_id || $booking_id <= 0) {
    header("Location: dashboard.php");
    exit;
}

// Get booking details belonging to this guest
$stmt = $conn->prepare("
    SELECT
        b.booking_id,
        b.check_in,
        b.check_out,
        b.guests,
        b.total_amount,
        b.booking_status,
        b.booking_date,
        r.room_name,
        r.room_type,
        r.description,
        r.price_per_night,
        r.max_guests,
        r.image
    FROM bookings b
    INNER JOIN rooms r ON b.room_id = r.room_id
    WHERE b.booking_id = ?
    AND b.user_id = ?
");

$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();

$result = $stmt->get_result();
$booking = $result->fetch_assoc();

$stmt->close();
$conn->close();

// If booking does not exist or does not belong to guest
if (!$booking) {
    header("Location: dashboard.php?notfound=1");
    exit;
}

// Calculate number of nights
$checkIn = new DateTime($booking['check_in']);
$checkOut = new DateTime($booking['check_out']);
$nights = $checkIn->diff($checkOut)->days;

// Status class
$statusClass = strtolower($booking['booking_status']);

// Image path
$imageName = basename($booking['image'] ?? '');
$imagePath = "../assets/images/" . $imageName;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Booking Details | Azure Coast Villa</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 35px 20px;
            font-family: Arial, sans-serif;
            color: #173942;
            background:
                radial-gradient(circle at 10% 5%, #e5f3f1 0, transparent 30%),
                #f4f7f6;
        }

        .container {
            max-width: 1050px;
            margin: 20px auto;
        }

        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading h1 {
            font-family: Georgia, serif;
            font-size: 36px;
            color: #123640;
            margin: 0 0 10px;
        }

        .page-heading p {
            color: #71868a;
            font-size: 15px;
        }

        .details-card {
            background: #ffffff;
            border-radius: 22px;
            overflow: hidden;
            border: 1px solid #e5eeee;
            box-shadow: 0 15px 40px rgba(20, 55, 60, 0.07);
        }

        .room-image {
            width: 100%;
            height: 330px;
            object-fit: cover;
            display: block;
        }

        .details-content {
            padding: 35px;
        }

        .room-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            padding-bottom: 25px;
            border-bottom: 1px solid #e8eeee;
        }

        .room-heading h2 {
            font-family: Georgia, serif;
            font-size: 29px;
            margin: 0 0 8px;
            color: #123640;
        }

        .room-heading p {
            color: #789094;
            margin: 0;
        }

        .status {
            padding: 10px 19px;
            border-radius: 25px;
            font-size: 13px;
            font-weight: bold;
        }

        .status.pending {
            background: #fff3d5;
            color: #996900;
        }

        .status.confirmed {
            background: #def5e7;
            color: #187443;
        }

        .status.cancelled {
            background: #ffe5e5;
            color: #bd3030;
        }

        .status.completed {
            background: #e5edff;
            color: #285ca8;
        }

        .section-title {
            font-family: Georgia, serif;
            font-size: 22px;
            color: #123640;
            margin: 30px 0 20px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .info-item {
            padding: 20px;
            background: #f5faf9;
            border: 1px solid #e6efed;
            border-radius: 14px;
        }

        .info-item small {
            display: block;
            color: #789094;
            font-size: 12px;
            margin-bottom: 9px;
        }

        .info-item strong {
            color: #173942;
            font-size: 16px;
        }

        .description {
            color: #637a7f;
            line-height: 1.8;
            font-size: 14px;
        }

        .total-box {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 30px;
            padding: 25px;
            border-radius: 15px;
            background: linear-gradient(120deg, #e3f5f2, #f1faf8);
            border: 1px solid #d7ece8;
        }

        .total-box span {
            color: #527176;
            font-weight: bold;
        }

        .total-box strong {
            color: #078c8d;
            font-size: 27px;
        }

        .buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 30px;
        }

        .btn {
            display: inline-block;
            padding: 13px 23px;
            border-radius: 25px;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            transition: 0.25s;
        }

        .back-btn {
            background: #123b45;
            color: #ffffff;
        }

        .back-btn:hover {
            background: #087f7d;
            transform: translateY(-2px);
        }

        .rooms-btn {
            background: #16b8b6;
            color: #08363d;
        }

        .rooms-btn:hover {
            background: #0e9997;
            color: white;
            transform: translateY(-2px);
        }

        @media(max-width: 650px) {
            body {
                padding: 15px;
            }

            .page-heading h1 {
                font-size: 29px;
            }

            .room-image {
                height: 220px;
            }

            .details-content {
                padding: 22px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .room-heading h2 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="page-heading">
        <h1>Booking Details</h1>
        <p>View your reservation information at Azure Coast Villa.</p>
    </div>

    <div class="details-card">

        <?php if (!empty($imageName) && is_file(__DIR__ . "/" . $imagePath)): ?>
            <img
                src="<?php echo htmlspecialchars($imagePath); ?>"
                alt="Room Image"
                class="room-image"
            >
        <?php endif; ?>

        <div class="details-content">

            <div class="room-heading">

                <div>
                    <h2>
                        <?php echo htmlspecialchars($booking['room_name']); ?>
                    </h2>

                    <p>
                        <?php echo htmlspecialchars($booking['room_type']); ?>
                    </p>
                </div>

                <span class="status <?php echo htmlspecialchars($statusClass); ?>">
                    <?php echo htmlspecialchars($booking['booking_status']); ?>
                </span>

            </div>

            <h3 class="section-title">Reservation Information</h3>

            <div class="info-grid">

                <div class="info-item">
                    <small>Booking ID</small>
                    <strong>
                        #<?php echo (int)$booking['booking_id']; ?>
                    </strong>
                </div>

                <div class="info-item">
                    <small>Booking Date</small>
                    <strong>
                        <?php echo date("d M Y", strtotime($booking['booking_date'])); ?>
                    </strong>
                </div>

                <div class="info-item">
                    <small>Check-in Date</small>
                    <strong>
                        <?php echo date("d M Y", strtotime($booking['check_in'])); ?>
                    </strong>
                </div>

                <div class="info-item">
                    <small>Check-out Date</small>
                    <strong>
                        <?php echo date("d M Y", strtotime($booking['check_out'])); ?>
                    </strong>
                </div>

                <div class="info-item">
                    <small>Number of Guests</small>
                    <strong>
                        <?php echo (int)$booking['guests']; ?> Guests
                    </strong>
                </div>

                <div class="info-item">
                    <small>Number of Nights</small>
                    <strong>
                        <?php echo (int)$nights; ?> Nights
                    </strong>
                </div>

                <div class="info-item">
                    <small>Room Price Per Night</small>
                    <strong>
                        Rs. <?php echo number_format((float)$booking['price_per_night'], 2); ?>
                    </strong>
                </div>

                <div class="info-item">
                    <small>Maximum Room Capacity</small>
                    <strong>
                        <?php echo (int)$booking['max_guests']; ?> Guests
                    </strong>
                </div>

            </div>

            <h3 class="section-title">Room Description</h3>

            <p class="description">
                <?php
                echo htmlspecialchars(
                    $booking['description'] ?? 'No description available.',
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </p>

            <div class="total-box">
                <span>Total Booking Amount</span>

                <strong>
                    Rs. <?php echo number_format((float)$booking['total_amount'], 2); ?>
                </strong>
            </div>

            <div class="buttons">

                <a href="dashboard.php" class="btn back-btn">
                    Back to Dashboard
                </a>

                <a href="../rooms.php" class="btn rooms-btn">
                    Explore More Rooms
                </a>

            </div>

        </div>
    </div>

</div>

</body>
</html>
