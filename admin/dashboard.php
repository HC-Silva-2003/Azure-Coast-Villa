
<?php
session_start();

require_once "../includes/db.php";

// Check admin login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Dashboard statistics
$totalBookings = 0;
$pendingBookings = 0;
$confirmedBookings = 0;
$totalGuests = 0;
$totalRooms = 0;

$result = $conn->query("SELECT COUNT(*) AS total FROM bookings");
if ($result) {
    $totalBookings = $result->fetch_assoc()['total'];
}

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM bookings
    WHERE booking_status = 'Pending'
");
if ($result) {
    $pendingBookings = $result->fetch_assoc()['total'];
}

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM bookings
    WHERE booking_status = 'Confirmed'
");
if ($result) {
    $confirmedBookings = $result->fetch_assoc()['total'];
}

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE role = 'guest'
");
if ($result) {
    $totalGuests = $result->fetch_assoc()['total'];
}

$result = $conn->query("SELECT COUNT(*) AS total FROM rooms");
if ($result) {
    $totalRooms = $result->fetch_assoc()['total'];
}

// Recent bookings
$recentBookings = $conn->query("
    SELECT b.booking_id, b.check_in, b.check_out,
           b.guests, b.total_amount, b.booking_status,
           u.name, r.room_name
    FROM bookings b
    INNER JOIN users u ON b.user_id = u.user_id
    INNER JOIN rooms r ON b.room_id = r.room_id
    ORDER BY b.booking_date DESC
    LIMIT 5
");

$adminName = $_SESSION['full_name'] ?? 'Administrator';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard | Azure Coast Villa</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f1f6f5;
    color: #12333d;
}

.admin-layout {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 250px;
    background: #10343d;
    color: white;
    padding: 30px 20px;
    flex-shrink: 0;
}

.brand {
    font-family: Georgia, serif;
    font-size: 24px;
    margin-bottom: 45px;
}

.brand span {
    color: #19b9b5;
}

.sidebar h4 {
    color: #9db5b8;
    font-size: 12px;
    margin: 25px 12px 12px;
    letter-spacing: 1px;
}

.sidebar a {
    display: block;
    text-decoration: none;
    color: #dce9e9;
    padding: 14px 15px;
    border-radius: 10px;
    margin-bottom: 7px;
    transition: .3s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #17aaa9;
    color: #07333a;
}

.main-content {
    flex: 1;
    padding: 35px;
    min-width: 0;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 35px;
}

.topbar h1 {
    font-family: Georgia, serif;
    font-size: 32px;
}

.admin-label {
    background: white;
    padding: 13px 20px;
    border-radius: 30px;
    color: #078d91;
    font-weight: bold;
}

.welcome {
    background: linear-gradient(120deg, #10343d, #17616a);
    color: white;
    padding: 35px;
    border-radius: 20px;
    margin-bottom: 30px;
    box-shadow: 0 12px 30px rgba(16,52,61,.12);
}

.welcome h2 {
    font-family: Georgia, serif;
    font-size: 28px;
    margin-bottom: 12px;
}

.welcome p {
    color: #d5e7e8;
    line-height: 1.6;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 35px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 18px;
    border: 1px solid #e4eeee;
    box-shadow: 0 8px 25px rgba(15,55,60,.04);
}

.stat-card .icon {
    font-size: 27px;
    margin-bottom: 17px;
}

.stat-card p {
    color: #718990;
    font-size: 14px;
}

.stat-card h3 {
    font-size: 32px;
    margin-top: 8px;
}

.section-card {
    background: white;
    padding: 28px;
    border-radius: 20px;
    border: 1px solid #e5eeee;
    box-shadow: 0 8px 25px rgba(15,55,60,.04);
}

.section-title {
    font-family: Georgia, serif;
    font-size: 25px;
    margin-bottom: 22px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th {
    background: #eaf5f4;
    color: #12333d;
    text-align: left;
    padding: 17px 14px;
    font-size: 14px;
}

td {
    padding: 17px 14px;
    border-bottom: 1px solid #edf1f1;
    font-size: 14px;
}

tr:hover td {
    background: #fbfdfd;
}

.status {
    display: inline-block;
    padding: 8px 13px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: bold;
}

.Pending {
    background: #fff1ce;
    color: #a66b00;
}

.Confirmed {
    background: #dcf5e6;
    color: #16834b;
}

.Cancelled {
    background: #ffe1e5;
    color: #d33b50;
}

.view-link {
    color: #078f93;
    font-weight: bold;
    text-decoration: none;
}

.empty {
    text-align: center;
    padding: 35px;
    color: #718990;
}

@media(max-width: 1050px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 700px) {
    .admin-layout {
        display: block;
    }

    .sidebar {
        width: 100%;
    }

    .main-content {
        padding: 20px;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
</head>

<body>

<div class="admin-layout">

    <aside class="sidebar">

        <div class="brand">
            Azure Coast <span>Villa</span>
        </div>

        <h4>MAIN MENU</h4>

        <a href="dashboard.php" class="active">▦ Dashboard</a>
        <a href="bookings.php">▤ Manage Bookings</a>
        <a href="rooms.php">▣ Manage Rooms</a>
        <a href="reports.php">▤ Reports</a>

        <h4>WEBSITE</h4>

        <a href="../index.php">⌂ Visit Website</a>
        <a href="../logout.php">↪ Logout</a>

    </aside>

    <main class="main-content">

        <div class="topbar">
            <h1>Dashboard</h1>

            <div class="admin-label">
                ✦ Administrator
            </div>
        </div>

        <section class="welcome">
            <h2>Welcome, <?= htmlspecialchars($adminName) ?>!</h2>
            <p>
                Manage your villa reservations, rooms and guests
                from one place.
            </p>
        </section>

        <section class="stats-grid">

            <div class="stat-card">
                <div class="icon">📅</div>
                <p>Total Bookings</p>
                <h3><?= $totalBookings ?></h3>
            </div>

            <div class="stat-card">
                <div class="icon">⏳</div>
                <p>Pending Bookings</p>
                <h3><?= $pendingBookings ?></h3>
            </div>

            <div class="stat-card">
                <div class="icon">✓</div>
                <p>Confirmed Bookings</p>
                <h3><?= $confirmedBookings ?></h3>
            </div>

            <div class="stat-card">
                <div class="icon">👥</div>
                <p>Registered Customers</p>
                <h3><?= $totalGuests ?></h3>
            </div>

        </section>

        <section class="section-card">

            <h2 class="section-title">Recent Bookings</h2>

            <div class="table-wrap">

                <table>
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Guest</th>
                            <th>Room</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($recentBookings && $recentBookings->num_rows > 0): ?>

                        <?php while ($booking = $recentBookings->fetch_assoc()): ?>

                            <tr>
                                <td>#<?= (int)$booking['booking_id'] ?></td>

                                <td>
                                    <?= htmlspecialchars($booking['name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($booking['room_name']) ?>
                                </td>

                                <td><?= htmlspecialchars($booking['check_in']) ?></td>

                                <td><?= htmlspecialchars($booking['check_out']) ?></td>

                                <td>
                                    Rs. <?= number_format((float)$booking['total_amount'], 2) ?>
                                </td>

                                <td>
                                    <span class="status <?= htmlspecialchars($booking['booking_status']) ?>">
                                        <?= htmlspecialchars($booking['booking_status']) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty">
                                No bookings available yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>
