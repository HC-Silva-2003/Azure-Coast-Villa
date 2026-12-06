
<?php
session_start();
require_once '../includes/db.php';

// Admin access protection
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Booking statistics
$stats = [
    'total' => 0,
    'pending' => 0,
    'confirmed' => 0,
    'cancelled' => 0,
    'completed' => 0
];

$result = $conn->query("
    SELECT booking_status, COUNT(*) AS total
    FROM bookings
    GROUP BY booking_status
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $status = strtolower($row['booking_status']);

        if (isset($stats[$status])) {
            $stats[$status] = (int)$row['total'];
        }

        $stats['total'] += (int)$row['total'];
    }
}

// Registered customers
$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE role = 'guest'
");

$customers = $result ? (int)$result->fetch_assoc()['total'] : 0;

// Total revenue (Confirmed + Completed)
$result = $conn->query("
    SELECT COALESCE(SUM(total_amount), 0) AS revenue
    FROM bookings
    WHERE booking_status IN ('Confirmed', 'Completed')
");

$revenue = $result
    ? (float)$result->fetch_assoc()['revenue']
    : 0;

// Monthly revenue
$monthlyResult = $conn->query("
    SELECT DATE_FORMAT(booking_date, '%Y-%m') AS month,
           SUM(total_amount) AS revenue
    FROM bookings
    WHERE booking_status IN ('Confirmed', 'Completed')
    GROUP BY DATE_FORMAT(booking_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 6
");

// Room performance
// Cancelled bookings are excluded
$roomResult = $conn->query("
    SELECT
        r.room_name,
        COUNT(b.booking_id) AS total_bookings
    FROM rooms r
    LEFT JOIN bookings b
        ON r.room_id = b.room_id
        AND b.booking_status IN ('Pending', 'Confirmed', 'Completed')
    GROUP BY r.room_id, r.room_name
    ORDER BY total_bookings DESC
");

$roomsData = [];
$maxBookings = 0;

if ($roomResult) {
    while ($room = $roomResult->fetch_assoc()) {
        $roomsData[] = $room;
        $maxBookings = max(
            $maxBookings,
            (int)$room['total_bookings']
        );
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Reports | Azure Coast Villa</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f0f6f5;
    color: #123b43;
}

.container {
    max-width: 1250px;
    margin: 35px auto;
    padding: 20px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    gap: 15px;
}

h1, h2 {
    font-family: Georgia, serif;
}

.header h1 {
    font-size: 38px;
}

.header p {
    color: #718b96;
    margin-top: 8px;
}

button {
    background: #12b5b5;
    color: #073b43;
    border: none;
    padding: 13px 22px;
    border-radius: 25px;
    font-weight: bold;
    cursor: pointer;
}

.cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 25px;
}

.card, .section {
    background: white;
    padding: 25px;
    border-radius: 20px;
    box-shadow: 0 8px 25px rgba(0,0,0,.04);
}

.card p {
    color: #718b96;
    margin-bottom: 12px;
}

.card h2 {
    font-size: 30px;
}

.revenue {
    background: #e0f5f1;
    margin-bottom: 25px;
}

.revenue h2 {
    color: #009c9c;
    font-size: 32px;
    margin-top: 12px;
}

.section {
    margin-bottom: 25px;
}

.section h2 {
    margin-bottom: 22px;
    font-size: 25px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #e9f5f4;
    text-align: left;
}

th, td {
    padding: 16px;
    border-bottom: 1px solid #e7eeee;
}

.bar-bg {
    background: #e7f2f1;
    height: 12px;
    border-radius: 10px;
    overflow: hidden;
    margin-top: 8px;
}

.bar {
    background: #12b5b5;
    height: 100%;
    border-radius: 10px;
}

.back {
    display: inline-block;
    margin-top: 10px;
    color: #008e91;
    text-decoration: none;
    font-weight: bold;
}

@media(max-width: 800px) {
    .cards {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 500px) {
    .cards {
        grid-template-columns: 1fr;
    }

    .header {
        align-items: flex-start;
        flex-direction: column;
    }

    .section {
        overflow-x: auto;
    }
}

/* Print layout */
@page {
    size: A4;
    margin: 12mm;
}

@media print {

    body {
        background: white;
        color: #123b43;
        font-size: 11px;
    }

    .container {
        max-width: 100%;
        margin: 0;
        padding: 0;
    }

    button, .back {
        display: none !important;
    }

    .header {
        margin-bottom: 15px;
    }

    .header h1 {
        font-size: 27px;
    }

    .cards {
        gap: 10px;
        margin-bottom: 12px;
    }

    .card, .section {
        padding: 14px;
        border: 1px solid #ddd;
        box-shadow: none;
        border-radius: 10px;
    }

    .card h2 {
        font-size: 22px;
    }

    .revenue h2 {
        font-size: 25px;
    }

    .section {
        margin-bottom: 12px;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .section h2 {
        font-size: 19px;
        margin-bottom: 12px;
    }

    th, td {
        padding: 9px;
    }

    .bar-bg {
        height: 9px;
    }
}

</style>
</head>

<body>

<div class="container">

    <!-- Header -->
    <div class="header">

        <div>
            <h1>Reports & Analytics</h1>
            <p>Azure Coast Villa – Business Overview</p>
        </div>

        <button onclick="window.print()">
            Print Report
        </button>

    </div>

    <!-- Statistics Cards -->
    <div class="cards">

        <div class="card">
            <p>Total Bookings</p>
            <h2><?= $stats['total'] ?></h2>
        </div>

        <div class="card">
            <p>Pending Bookings</p>
            <h2><?= $stats['pending'] ?></h2>
        </div>

        <div class="card">
            <p>Confirmed Bookings</p>
            <h2><?= $stats['confirmed'] ?></h2>
        </div>

        <div class="card">
            <p>Registered Customers</p>
            <h2><?= $customers ?></h2>
        </div>

    </div>

    <!-- Revenue -->
    <div class="card revenue">

        <p>Total Revenue (Confirmed + Completed)</p>

        <h2>
            Rs. <?= number_format($revenue, 2) ?>
        </h2>

    </div>

    <!-- Booking Status Report -->
    <div class="section">

        <h2>Booking Status Report</h2>

        <table>

            <tr>
                <th>Status</th>
                <th>Total Bookings</th>
            </tr>

            <?php foreach (
                ['confirmed', 'pending', 'cancelled', 'completed']
                as $status
            ): ?>

            <tr>
                <td><?= ucfirst($status) ?></td>
                <td><?= $stats[$status] ?></td>
            </tr>

            <?php endforeach; ?>

        </table>

    </div>

    <!-- Monthly Revenue Report -->
    <div class="section">

        <h2>Monthly Revenue Report</h2>

        <table>

            <tr>
                <th>Month</th>
                <th>Revenue</th>
            </tr>

            <?php if ($monthlyResult && $monthlyResult->num_rows > 0): ?>

                <?php while ($row = $monthlyResult->fetch_assoc()): ?>

                <tr>
                    <td>
                        <?= htmlspecialchars($row['month']) ?>
                    </td>

                    <td>
                        Rs. <?= number_format(
                            (float)$row['revenue'],
                            2
                        ) ?>
                    </td>
                </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="2">
                        No revenue records available.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

    <!-- Room Performance -->
    <div class="section">

        <h2>Room Performance</h2>

        <?php if (!empty($roomsData)): ?>

            <?php foreach ($roomsData as $room):

                $count = (int)$room['total_bookings'];

                $width = $maxBookings > 0
                    ? ($count / $maxBookings) * 100
                    : 0;

            ?>

                <p style="margin-top:18px;">

                    <strong>
                        <?= htmlspecialchars($room['room_name']) ?>
                    </strong>

                    <span style="float:right;">

                        <?= $count ?>

                        <?= $count === 1 ? 'booking' : 'bookings' ?>

                    </span>

                </p>

                <div class="bar-bg">

                    <div
                        class="bar"
                        style="width:<?= $width ?>%"
                    ></div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p>No room records available.</p>

        <?php endif; ?>

    </div>

    <a href="dashboard.php" class="back">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>
