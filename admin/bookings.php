
<?php
session_start();
require_once "../includes/db.php";

// Admin access protection
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// CSRF protection for all booking-management actions.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($csrfToken, $_POST['csrf_token'])) {
        http_response_code(403);
        exit('Invalid request token. Please go back and try again.');
    }
}

// Update booking status. A booking can only be confirmed if it does not
// overlap another confirmed reservation for the same room.
if (isset($_POST['update_status'])) {
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    $status = $_POST['booking_status'] ?? '';
    $allowed_statuses = ['Pending', 'Confirmed', 'Cancelled', 'Completed'];

    if ($booking_id > 0 && in_array($status, $allowed_statuses, true)) {
        if ($status === 'Confirmed') {
            $conflict = $conn->prepare("SELECT booking_id FROM bookings current_booking
                WHERE current_booking.booking_id = ? AND EXISTS (
                    SELECT 1 FROM bookings other_booking
                    WHERE other_booking.room_id = current_booking.room_id
                    AND other_booking.booking_id <> current_booking.booking_id
                    AND other_booking.booking_status = 'Confirmed'
                    AND other_booking.check_in < current_booking.check_out
                    AND other_booking.check_out > current_booking.check_in
                ) LIMIT 1");
            $conflict->bind_param('i', $booking_id);
            $conflict->execute();
            $hasConflict = $conflict->get_result()->num_rows > 0;
            $conflict->close();

            if ($hasConflict) {
                header('Location: bookings.php?error=overlap');
                exit;
            }
        }

        $update = $conn->prepare('UPDATE bookings SET booking_status = ? WHERE booking_id = ?');
        $update->bind_param('si', $status, $booking_id);
        $update->execute();
        $update->close();
    }
    header('Location: bookings.php?success=updated');
    exit;
}

// Delete booking
if (isset($_POST['delete_booking'])) {
    $booking_id = (int)($_POST['booking_id'] ?? 0);
    if ($booking_id > 0) {
        $delete = $conn->prepare('DELETE FROM bookings WHERE booking_id = ?');
        $delete->bind_param('i', $booking_id);
        $delete->execute();
        $delete->close();
    }
    header('Location: bookings.php?success=deleted');
    exit;
}

// Booking statistics
$totalBookings = 0;
$pendingBookings = 0;
$confirmedBookings = 0;
$cancelledBookings = 0;

$result = $conn->query("
    SELECT
        COUNT(*) AS total,
        SUM(booking_status = 'Pending') AS pending,
        SUM(booking_status = 'Confirmed') AS confirmed,
        SUM(booking_status = 'Cancelled') AS cancelled
    FROM bookings
");

if ($result && $row = $result->fetch_assoc()) {
    $totalBookings = (int)$row['total'];
    $pendingBookings = (int)$row['pending'];
    $confirmedBookings = (int)$row['confirmed'];
    $cancelledBookings = (int)$row['cancelled'];
}

// Get all bookings
$sql = "
    SELECT
        b.booking_id,
        b.check_in,
        b.check_out,
        b.guests,
        b.total_amount,
        b.booking_status,
        u.name AS customer_name,
        u.email AS customer_email,
        r.room_name,
        r.room_type
    FROM bookings b
    INNER JOIN users u ON b.user_id = u.user_id
    INNER JOIN rooms r ON b.room_id = r.room_id
    ORDER BY b.booking_date DESC
";

$bookings = $conn->query($sql);

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function statusClass($status) {
    return strtolower($status);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Bookings | Azure Coast Villa</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f0f6f5;
            color: #123b46;
        }

        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 300px;
            min-width: 300px;
            background: #103942;
            color: white;
            padding: 30px 24px;
        }

        .sidebar-logo {
            font-family: Georgia, serif;
            font-size: 25px;
            color: white;
            margin-bottom: 55px;
        }

        .sidebar-logo span {
            color: #16b5b1;
        }

        .menu-label {
            color: #a9c7ca;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 30px 14px 15px;
        }

        .sidebar a {
            display: block;
            text-decoration: none;
            color: white;
            padding: 17px 18px;
            border-radius: 13px;
            margin-bottom: 10px;
            font-size: 16px;
            transition: 0.3s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #16aaa9;
            color: #07353c;
        }

        /* Main content */
        .main-content {
            flex: 1;
            min-width: 0;
            padding: 40px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-family: Georgia, serif;
            font-size: 38px;
            margin: 0;
            color: #103942;
        }

        .admin-badge {
            background: white;
            padding: 17px 25px;
            border-radius: 35px;
            color: #079d9d;
            font-weight: bold;
            white-space: nowrap;
        }

        .page-description {
            color: #718b93;
            margin-bottom: 35px;
            font-size: 16px;
        }

        /* Alert messages */
        .alert {
            padding: 17px 22px;
            border-radius: 13px;
            margin-bottom: 25px;
            font-size: 15px;
        }

        .alert-success {
            background: #e1f6e9;
            color: #087c46;
            border: 1px solid #c5ebd3;
        }

        .alert-error {
            background: #ffe8e8;
            color: #bd3030;
        }

        /* Statistics cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 22px;
            margin-bottom: 38px;
        }

        .stat-card {
            background: white;
            padding: 27px;
            border-radius: 23px;
            box-shadow: 0 10px 30px rgba(20, 65, 70, 0.04);
            transition: 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(20, 65, 70, 0.09);
        }

        .stat-icon {
            font-size: 30px;
            margin-bottom: 18px;
        }

        .stat-title {
            color: #718b93;
            font-size: 15px;
        }

        .stat-number {
            font-size: 36px;
            font-weight: bold;
            margin-top: 10px;
            color: #103942;
        }

        /* Booking table card */
        .content-card {
            background: white;
            padding: 32px;
            border-radius: 25px;
            box-shadow: 0 10px 35px rgba(20, 65, 70, 0.04);
        }

        .content-card h2 {
            font-family: Georgia, serif;
            font-size: 29px;
            margin: 0 0 12px;
            color: #103942;
        }

        .content-card p {
            color: #718b93;
            margin-bottom: 30px;
        }

        /* Full width booking table - no horizontal scroll */
        .table-wrap {
            width: 100%;
            overflow: hidden;
            border: 1px solid #e3eeee;
            border-radius: 17px;
        }

        table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }

        /* Column widths */
        th:nth-child(1), td:nth-child(1) { width: 7%; }
        th:nth-child(2), td:nth-child(2) { width: 19%; }
        th:nth-child(3), td:nth-child(3) { width: 13%; }
        th:nth-child(4), td:nth-child(4) { width: 9%; }
        th:nth-child(5), td:nth-child(5) { width: 9%; }
        th:nth-child(6), td:nth-child(6) { width: 6%; }
        th:nth-child(7), td:nth-child(7) { width: 13%; }
        th:nth-child(8), td:nth-child(8) { width: 9%; }
        th:nth-child(9), td:nth-child(9) { width: 15%; }

        thead th {
            background: #eaf5f4;
            color: #123b46;
            padding: 16px 5px;
            text-align: center;
            font-size: 12px;
            white-space: normal;
        }

        tbody td {
            padding: 16px 5px;
            border-bottom: 1px solid #edf1f1;
            font-size: 11px;
            text-align: center;
            vertical-align: middle;
            overflow-wrap: normal;
            word-break: normal;
            line-height: 1.4;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tbody tr:hover {
            background: #fbfefe;
        }

        .booking-id {
            color: #079d9d;
            font-weight: bold;
        }

        .guest-name {
            display: block;
            font-weight: bold;
            font-size: 11px;
        }

        .email {
            display: block;
            font-size: 9px;
            margin-top: 5px;
            overflow-wrap: anywhere;
            color: #82999f;
        }

        .room-name {
            font-weight: bold;
        }

        .amount {
            color: #009f9d;
            font-weight: bold;
            white-space: nowrap;
        }

        /* Status badges */
        .status-badge {
            display: inline-block;
            white-space: nowrap;
            padding: 8px 10px;
            border-radius: 25px;
            font-size: 10px;
            font-weight: bold;
        }

        .status-pending {
            background: #fff1ce;
            color: #a66b00;
        }

        .status-confirmed {
            background: #dff6e8;
            color: #087c46;
        }

        .status-cancelled {
            background: #ffe4e7;
            color: #d33145;
        }

        .status-completed {
            background: #e3edff;
            color: #315eaa;
        }

        /* Action buttons */
        .actions {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
        }

        .actions form {
            width: 100%;
            margin: 0;
        }

        .actions select,
        .actions .btn {
            width: 100%;
            font-size: 10px;
        }

        .actions select {
            padding: 7px 3px;
            border: 1px solid #dce8e8;
            border-radius: 8px;
            background: white;
            color: #123b46;
        }

        .actions .btn {
            padding: 8px 3px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: bold;
            color: white;
        }

        .update-btn {
            background: #16aaa9;
        }

        .delete-btn {
            background: #ed4b60;
        }

        .update-btn:hover {
            background: #0d8989;
        }

        .delete-btn:hover {
            background: #ce3046;
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 55px 20px;
            background: #f7fbfa;
            border-radius: 16px;
        }

        .empty-state .empty-icon {
            font-size: 45px;
            margin-bottom: 15px;
        }

        .empty-state h3 {
            color: #123b46;
            margin-bottom: 10px;
        }

        .empty-state p {
            margin: 0;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .main-content {
                padding: 20px 15px;
            }

            .content-card {
                padding: 16px;
            }

            th, tbody td {
                padding: 10px 3px;
                font-size: 10px;
            }

            .email {
                font-size: 9px;
            }
        }

        @media (max-width: 900px) {
            .sidebar {
                width: 220px;
                min-width: 220px;
                padding: 20px 14px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .page-header h1 {
                font-size: 30px;
            }
        }

        @media (max-width: 650px) {
            .admin-layout {
                display: block;
            }

            .sidebar {
                width: 100%;
                min-width: 0;
            }

            .sidebar-logo {
                margin-bottom: 20px;
            }

            .main-content {
                padding: 20px 12px;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }

            .stat-card {
                padding: 18px;
            }

            .content-card {
                padding: 15px;
            }

            .page-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .table-wrap {
                overflow: hidden;
            }

            th, tbody td {
                padding: 7px 2px;
                font-size: 9px;
            }

            .status-badge {
                padding: 6px 4px;
                font-size: 9px;
            }
        }
    </style>
</head>

<body>

<div class="admin-layout">

    <!-- Sidebar -->
    <aside class="sidebar">

        <div class="sidebar-logo">
            Azure Coast <span>Villa</span>
        </div>

        <div class="menu-label">MAIN MENU</div>

        <a href="dashboard.php">▦ Dashboard</a>

        <a href="bookings.php" class="active">
            ▤ Manage Bookings
        </a>

        <a href="rooms.php">▣ Manage Rooms</a>

        <div class="menu-label">WEBSITE</div>

        <a href="../index.php">⌂ Visit Website</a>

        <a href="../logout.php">↪ Logout</a>

    </aside>

    <!-- Main content -->
    <main class="main-content">

        <div class="page-header">

            <h1>Manage Bookings</h1>

            <div class="admin-badge">
                ✦ Administrator
            </div>

        </div>

        <p class="page-description">
            View customer reservations and manage booking requests.
        </p>

        <!-- Alerts -->
        <?php if (isset($_GET['success'])): ?>

            <?php if ($_GET['success'] === 'updated'): ?>
                <div class="alert alert-success">
                    Booking status updated successfully!
                </div>
            <?php elseif ($_GET['success'] === 'deleted'): ?>
                <div class="alert alert-success">
                    Booking deleted successfully!
                </div>
            <?php endif; ?>

        <?php endif; ?>

        <!-- Statistics -->
        <section class="stats-grid">

            <div class="stat-card">
                <div class="stat-icon">🗓️</div>
                <div class="stat-title">Total Bookings</div>
                <div class="stat-number">
                    <?= $totalBookings ?>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">⌛</div>
                <div class="stat-title">Pending</div>
                <div class="stat-number">
                    <?= $pendingBookings ?>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">✓</div>
                <div class="stat-title">Confirmed</div>
                <div class="stat-number">
                    <?= $confirmedBookings ?>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">✕</div>
                <div class="stat-title">Cancelled</div>
                <div class="stat-number">
                    <?= $cancelledBookings ?>
                </div>
            </div>

        </section>

        <!-- All bookings -->
        <section class="content-card">

            <h2>All Customer Bookings</h2>

            <p>Review reservations and update their status.</p>

            <?php if ($bookings && $bookings->num_rows > 0): ?>

                <div class="table-wrap">

                    <table>

                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>Customer</th>
                                <th>Room</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Guests</th>
                                <th>Total Amount</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php while ($booking = $bookings->fetch_assoc()): ?>

                            <tr>

                                <td class="booking-id">
                                    #<?= (int)$booking['booking_id'] ?>
                                </td>

                                <td>
                                    <span class="guest-name">
                                        <?= h($booking['customer_name']) ?>
                                    </span>

                                    <span class="email">
                                        <?= h($booking['customer_email']) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="room-name">
                                        <?= h($booking['room_name']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= h($booking['check_in']) ?>
                                </td>

                                <td>
                                    <?= h($booking['check_out']) ?>
                                </td>

                                <td>
                                    <?= (int)$booking['guests'] ?>
                                </td>

                                <td class="amount">
                                    Rs. <?= number_format((float)$booking['total_amount'], 2) ?>
                                </td>

                                <td>
                                    <span class="status-badge status-<?= h(statusClass($booking['booking_status'])) ?>">
                                        <?= h($booking['booking_status']) ?>
                                    </span>
                                </td>

                                <td>

                                    <div class="actions">

                                        <!-- Update status -->
                                        <form method="POST" action="bookings.php">
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">

                                            <input
                                                type="hidden"
                                                name="booking_id"
                                                value="<?= (int)$booking['booking_id'] ?>"
                                            >

                                            <select name="booking_status">

                                                <?php
                                                $statuses = [
                                                    'Pending',
                                                    'Confirmed',
                                                    'Cancelled',
                                                    'Completed'
                                                ];

                                                foreach ($statuses as $status):
                                                ?>

                                                    <option
                                                        value="<?= h($status) ?>"
                                                        <?= $booking['booking_status'] === $status ? 'selected' : '' ?>
                                                    >
                                                        <?= h($status) ?>
                                                    </option>

                                                <?php endforeach; ?>

                                            </select>

                                            <button
                                                type="submit"
                                                name="update_status"
                                                class="btn update-btn"
                                            >
                                                Update
                                            </button>

                                        </form>

                                        <!-- Delete booking -->
                                        <form
                                            method="POST"
                                            action="bookings.php"
                                            onsubmit="return confirm('Are you sure you want to delete this booking?');"
                                        >
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input
                                                type="hidden"
                                                name="booking_id"
                                                value="<?= (int)$booking['booking_id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="delete_booking"
                                                class="btn delete-btn"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty-state">

                    <div class="empty-icon">📅</div>

                    <h3>No Bookings Found</h3>

                    <p>
                        Customer reservations will appear here when they make a booking.
                    </p>

                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
