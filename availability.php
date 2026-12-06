<?php
session_start();
require_once __DIR__ . '/includes/db.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Accept both names so the page works with the homepage form
// (checkin / checkout) and older links (check_in / check_out).
$checkIn  = trim($_GET['checkin'] ?? $_GET['check_in'] ?? '');
$checkOut = trim($_GET['checkout'] ?? $_GET['check_out'] ?? '');
$guests   = filter_var($_GET['guests'] ?? 2, FILTER_VALIDATE_INT);

$error = '';
$rooms = [];
$nights = 0;
$today = date('Y-m-d');

$inDate = DateTime::createFromFormat('!Y-m-d', $checkIn);
$outDate = DateTime::createFromFormat('!Y-m-d', $checkOut);

$validDates = $inDate instanceof DateTime &&
              $inDate->format('Y-m-d') === $checkIn &&
              $outDate instanceof DateTime &&
              $outDate->format('Y-m-d') === $checkOut;

if (!$validDates) {
    $error = 'Please select valid check-in and check-out dates.';
} elseif ($checkIn < $today) {
    $error = 'Check-in date cannot be in the past.';
} elseif ($checkOut <= $checkIn) {
    $error = 'Check-out date must be after check-in date.';
} elseif ($guests === false || $guests < 1 || $guests > 6) {
    $error = 'Please select a valid number of guests.';
} else {
    $sql = "SELECT r.*
            FROM rooms r
            WHERE r.room_status = 'Available'
              AND r.max_guests >= ?
              AND NOT EXISTS (
                  SELECT 1
                  FROM bookings b
                  WHERE b.room_id = r.room_id
                    AND b.booking_status IN ('Pending', 'Confirmed')
                    AND b.check_in < ?
                    AND b.check_out > ?
              )
            ORDER BY r.price_per_night ASC";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $error = 'Unable to search for available rooms at the moment.';
    } else {
        $stmt->bind_param('iss', $guests, $checkOut, $checkIn);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $rooms[] = $row;
        }

        $stmt->close();
        $nights = $inDate->diff($outDate)->days;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Rooms | Azure Coast Villa</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .availability-wrap{max-width:1200px;margin:55px auto;padding:20px;color:#123b43}
        .availability-head{text-align:center;margin-bottom:30px}
        .availability-head h1{font:bold 42px Georgia,serif;margin-bottom:10px}
        .search-summary,.room-result,.message{background:#fff;border-radius:18px;padding:24px;margin-bottom:22px;box-shadow:0 8px 25px rgba(0,0,0,.05)}
        .search-summary{display:flex;gap:24px;flex-wrap:wrap;justify-content:center}
        .search-summary span{font-weight:bold;color:#009c9c}
        .room-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:22px}
        .room-result img{width:100%;height:210px;object-fit:cover;border-radius:12px}
        .room-result h2{font:bold 25px Georgia,serif;margin:14px 0 8px}
        .room-result p{line-height:1.6;color:#607780;margin:7px 0}
        .room-price{font-size:22px;font-weight:bold;color:#009c9c;margin:14px 0}
        .room-action{display:inline-block;background:#12b5b5;color:#073b43;text-decoration:none;padding:12px 22px;border-radius:25px;font-weight:bold}
        .message.error{background:#ffe8e8;color:#a51d16}
        .back-link{display:inline-block;margin:10px 0 25px;color:#008e91;font-weight:bold;text-decoration:none}
        @media(max-width:600px){.availability-head h1{font-size:32px}.availability-wrap{margin:25px auto;padding:14px}}
    </style>
</head>
<body>
<?php if (file_exists(__DIR__ . '/includes/navbar.php')) { include __DIR__ . '/includes/navbar.php'; } ?>

<main class="availability-wrap">
    <a class="back-link" href="index.php#booking">← Back to Search</a>

    <div class="availability-head">
        <h1>Available Rooms</h1>
        <p>Find the right room for your coastal escape.</p>
    </div>

    <?php if ($error): ?>
        <div class="message error"><?= e($error) ?></div>
    <?php else: ?>
        <div class="search-summary">
            <div>Check-in: <span><?= e($checkIn) ?></span></div>
            <div>Check-out: <span><?= e($checkOut) ?></span></div>
            <div>Guests: <span><?= (int)$guests ?></span></div>
            <div>Nights: <span><?= (int)$nights ?></span></div>
        </div>

        <?php if (!$rooms): ?>
            <div class="message">
                Sorry, no rooms are available for the selected dates and number of guests.
                Please try different dates.
            </div>
        <?php else: ?>
            <div class="room-grid">
                <?php foreach ($rooms as $room):
                    $imageName = basename((string)($room['image'] ?? ''));
                    $imagePath = 'assets/images/' . $imageName;
                    $hasImage = $imageName !== '' && is_file(__DIR__ . '/' . $imagePath);
                    $total = (float)$room['price_per_night'] * $nights;
                    $bookingUrl = 'booking.php?' . http_build_query([
                        'room_id' => (int)$room['room_id'],
                        'check_in' => $checkIn,
                        'check_out' => $checkOut,
                        'guests' => (int)$guests
                    ]);
                ?>
                    <article class="room-result">
                        <?php if ($hasImage): ?>
                            <img src="<?= e($imagePath) ?>" alt="<?= e($room['room_name']) ?>">
                        <?php endif; ?>

                        <h2><?= e($room['room_name']) ?></h2>
                        <p><?= e($room['description']) ?></p>
                        <p>Room type: <?= e($room['room_type']) ?> · Maximum guests: <?= (int)$room['max_guests'] ?></p>
                        <div class="room-price">
                            Rs. <?= number_format((float)$room['price_per_night'], 2) ?> / night
                        </div>
                        <p>Estimated total for <?= (int)$nights ?> night(s):
                            <strong>Rs. <?= number_format($total, 2) ?></strong>
                        </p>
                        <a class="room-action" href="<?= e($bookingUrl) ?>">Book This Room →</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>
